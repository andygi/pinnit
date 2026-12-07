<?php
/**
 * Opt-in migration from the legacy GD Mylist table.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function ctype_digit;
use function current_time;
use function get_option;
use function get_userdata;
use function update_option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `{prefix}gd_mylist` and re-keys eligible rows into Pinnit's tables.
 *
 * Contract (docs/data-model.md): user-initiated only, source validation
 * first, strictly read-only against the source, retry-safe, source data
 * preserved on every failure path, completion recorded in an option.
 */
final class Migration {

	public const STATUS_OPTION = 'pinnit_legacy_migration';
	public const LEGACY_TABLE  = 'gd_mylist';

	/**
	 * Expected legacy columns.
	 *
	 * @var string[]
	 */
	private const REQUIRED_COLUMNS = array( 'id', 'item_id', 'user_id', 'insert_date' );

	/**
	 * Validate the legacy source table before any migration runs.
	 *
	 * @param string|null $table  Override table name (tests only).
	 * @return true|\WP_Error
	 */
	public static function validate_source( ?string $table = null ) {
		global $wpdb;

		$table  = $table ?? $wpdb->prefix . self::LEGACY_TABLE;
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

		if ( $table !== $exists ) {
			return new \WP_Error(
				'pinnit_migration_source_missing',
				__( 'No legacy wishlist table was found to import.', 'pinnit' ),
				array( 'status' => 404 )
			);
		}

		$columns = $wpdb->get_col( $wpdb->prepare( 'DESCRIBE %i', $table ), 0 );
		$missing = array_diff( self::REQUIRED_COLUMNS, $columns );

		if ( ! empty( $missing ) ) {
			return new \WP_Error(
				'pinnit_migration_source_invalid',
				__( 'The legacy wishlist table does not have the expected structure.', 'pinnit' ),
				array(
					'status'  => 422,
					'missing' => $missing,
					'found'   => $columns,
				)
			);
		}

		return true;
	}

	/**
	 * Current migration record.
	 *
	 * @return array<string, mixed>
	 */
	public static function status(): array {
		$stored = get_option( self::STATUS_OPTION, array() );

		return array_merge(
			array(
				'status'               => 'idle',
				'imported'             => 0,
				'skipped_dupe'         => 0,
				'skipped_malformed'    => 0,
				'skipped_missing_post' => 0,
				'skipped_guest'        => 0,
				'last_id'              => 0,
				'source_table'         => '',
				'started_at'           => '',
				'completed_at'         => '',
			),
			is_array( $stored ) ? $stored : array()
		);
	}

	/**
	 * Run (or resume) the migration.
	 *
	 * @param array{guest_legacy_id?: string, batch_size?: int, table?: string} $args Options.
	 * @return array<string, mixed>|\WP_Error Final status record, or error.
	 */
	public static function run( array $args = array() ) {
		$batch_size = min( 1000, max( 1, absint( $args['batch_size'] ?? 100 ) ) );
		$guest_id   = isset( $args['guest_legacy_id'] )
			? preg_replace( '/[^0-9]/', '', (string) $args['guest_legacy_id'] )
			: '';
		$guest_id   = '' !== $guest_id && ctype_digit( $guest_id ) ? $guest_id : '';

		$source = $args['table'] ?? null;
		$source = $source ?? $GLOBALS['wpdb']->prefix . self::LEGACY_TABLE;

		$validated = self::validate_source( $source );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$state                 = self::status();
		$state['status']       = 'running';
		$state['source_table'] = $source;
		unset( $state['error'] );
		// Counters report the current run; last_id keeps the resume point.
		foreach ( array( 'imported', 'skipped_dupe', 'skipped_malformed', 'skipped_missing_post', 'skipped_guest' ) as $counter ) {
			$state[ $counter ] = 0;
		}
		if ( '' === $state['started_at'] ) {
			$state['started_at'] = current_time( 'mysql', true );
		}
		self::persist( $state );

		$state = self::import_batches( $source, $guest_id, $batch_size, $state );

		if ( 'failed' === $state['status'] ) {
			return $state;
		}

		$state['status']       = 'complete';
		$state['completed_at'] = current_time( 'mysql', true );
		self::persist( $state );

		return $state;
	}

	/**
	 * Process the legacy table in id-ordered batches starting at the resume point.
	 *
	 * @param string               $source     Source table name.
	 * @param string               $guest_id   Legacy guest ID matching the current browser, '' when none.
	 * @param int                  $batch_size Rows per batch.
	 * @param array<string, mixed> $state      Mutable status record.
	 * @return array<string, mixed> Updated state.
	 */
	private static function import_batches( string $source, string $guest_id, int $batch_size, array $state ): array {
		global $wpdb;

		while ( true ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, item_id, user_id, insert_date FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d',
					$source,
					(int) $state['last_id'],
					$batch_size
				)
			);

			if ( ! is_array( $rows ) || empty( $rows ) ) {
				break;
			}

			foreach ( $rows as $row ) {
				$previous_id      = (int) $state['last_id'];
				$row_id           = (int) $row->id;
				$state['last_id'] = max( $previous_id, $row_id );

				$owner = self::resolve_owner( (string) $row->user_id, $guest_id );
				if ( is_wp_error( $owner ) ) {
					$state = self::count_skip( $state, 'skipped_guest' === $owner->get_error_code() ? 'skipped_guest' : 'skipped_malformed' );
					continue;
				}

				$item_id = absint( $row->item_id );
				if ( $item_id <= 0 || (string) $item_id !== (string) $row->item_id ) {
					++$state['skipped_malformed'];
					continue;
				}

				$post = get_post( $item_id );
				if ( ! $post ) {
					++$state['skipped_missing_post'];
					continue;
				}

				if ( Repository::has_item( $owner, $item_id ) ) {
					++$state['skipped_dupe'];
					continue;
				}

				$result = Repository::add_item( $owner, $item_id );
				if ( is_wp_error( $result ) ) {
					$state['status'] = 'failed';
					$state['error']  = $result->get_error_message();
					// Leave the failed row as the next resume candidate.
					$state['last_id'] = $previous_id;
					self::persist( $state );

					return $state;
				}

				if ( 'exists' === $result['status'] ) {
					++$state['skipped_dupe'];
					continue;
				}

				++$state['imported'];
				self::persist( $state );
			}

			self::persist( $state );

			if ( count( $rows ) < $batch_size ) {
				break;
			}
		}

		return $state;
	}

	/**
	 * Map a legacy user_id value to a Pinnit owner.
	 *
	 * @param string $legacy_user_id Raw legacy value.
	 * @param string $guest_id       Legacy guest ID allowed for import, '' when none.
	 * @return Owner|\WP_Error Owner, or WP_Error with 'skipped_guest'/'skipped_malformed'.
	 */
	private static function resolve_owner( string $legacy_user_id, string $guest_id ) {
		$legacy_user_id = trim( $legacy_user_id );

		if ( '' === $legacy_user_id ) {
			return new \WP_Error( 'skipped_malformed', 'Missing owner value.' );
		}

		if ( ctype_digit( $legacy_user_id ) ) {
			$user_id = (int) $legacy_user_id;

			if ( 0 === $user_id ) {
				return new \WP_Error( 'skipped_malformed', 'Invalid owner value.' );
			}

			if ( get_userdata( $user_id ) ) {
				return Owner::from_user( $user_id );
			}

			// Numeric legacy guest IDs that do not match a real user are guests.
			if ( '' !== $guest_id && hash_equals( $legacy_user_id, $guest_id ) ) {
				$hash = Identity::guest_hash_from_cookie();
				if ( null !== $hash ) {
					return Owner::from_guest_hash( $hash );
				}
			}

			return new \WP_Error( 'skipped_guest', 'Guest rows require the matching legacy cookie.' );
		}

		return new \WP_Error( 'skipped_malformed', 'Non-numeric owner value.' );
	}

	/**
	 * Increment a skip counter.
	 *
	 * @param array<string, mixed> $state State record.
	 * @param string               $key   Counter key.
	 * @return array<string, mixed>
	 */
	private static function count_skip( array $state, string $key ): array {
		if ( isset( $state[ $key ] ) ) {
			++$state[ $key ];
		}

		return $state;
	}

	/**
	 * Persist the status record.
	 *
	 * @param array<string, mixed> $state State record.
	 * @return void
	 */
	private static function persist( array $state ): void {
		update_option( self::STATUS_OPTION, $state, false );
	}
}
