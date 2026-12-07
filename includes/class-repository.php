<?php
/**
 * Wishlist data access.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function absint;
use function current_time;
use function get_post;
use function in_array;
use function is_wp_error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All persistence for pinned items. Every query is prepared; every write
 * requires a server-derived Owner; reads through a share owner are capped
 * to list reads.
 */
final class Repository {

	public const MAX_PER_PAGE = 100;

	/**
	 * Pin an item for an owner.
	 *
	 * @param Owner $owner   Server-derived owner.
	 * @param int   $item_id Post ID.
	 * @return array{status: string, item_id: int}|\WP_Error
	 */
	public static function add_item( Owner $owner, int $item_id ) {
		if ( $owner->is_read_only() ) {
			return self::error( 'pinnit_forbidden', __( 'Shared wishlists are read-only.', 'pinnit' ), 403 );
		}

		$check = self::validate_item( $item_id );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		if ( self::has_item( $owner, $item_id ) ) {
			return array(
				'status'  => 'exists',
				'item_id' => $item_id,
			);
		}

		global $wpdb;
		$inserted = $wpdb->insert(
			Schema::items_table(),
			array_merge(
				$owner->columns(),
				array(
					'item_id'    => $item_id,
					'created_at' => current_time( 'mysql', true ),
				)
			),
			array( '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			// The unique key may have lost a race; treat as already pinned.
			if ( self::has_item( $owner, $item_id ) ) {
				return array(
					'status'  => 'exists',
					'item_id' => $item_id,
				);
			}

			return self::error( 'pinnit_save_failed', __( 'The item could not be pinned.', 'pinnit' ), 500 );
		}

		return array(
			'status'  => 'added',
			'item_id' => $item_id,
		);
	}

	/**
	 * Remove an item from an owner's list.
	 *
	 * @param Owner $owner   Server-derived owner.
	 * @param int   $item_id Post ID.
	 * @return array{status: string, item_id: int}|\WP_Error
	 */
	public static function remove_item( Owner $owner, int $item_id ) {
		if ( $owner->is_read_only() ) {
			return self::error( 'pinnit_forbidden', __( 'Shared wishlists are read-only.', 'pinnit' ), 403 );
		}

		if ( $item_id <= 0 ) {
			return self::error( 'pinnit_invalid_item', __( 'That item is not valid.', 'pinnit' ), 400 );
		}

		global $wpdb;
		$table   = Schema::items_table();
		$columns = $owner->columns();
		$deleted = $wpdb->delete(
			$table,
			array(
				'owner_type' => $columns['owner_type'],
				'owner_ref'  => $columns['owner_ref'],
				'item_id'    => $item_id,
			),
			array( '%s', '%s', '%d' )
		);

		if ( false === $deleted ) {
			return self::error( 'pinnit_delete_failed', __( 'The item could not be removed.', 'pinnit' ), 500 );
		}

		return array(
			'status'  => 0 === $deleted ? 'not_found' : 'removed',
			'item_id' => $item_id,
		);
	}

	/**
	 * Remove every item from an owner's list.
	 *
	 * Guest erase path: guests have no WordPress account, so their only
	 * erasure route is clearing the browser-bound list themselves.
	 *
	 * @param Owner $owner Server-derived owner.
	 * @return array{status: string, removed: int}|\WP_Error
	 */
	public static function clear_items( Owner $owner ) {
		if ( $owner->is_read_only() ) {
			return self::error( 'pinnit_forbidden', __( 'Shared wishlists are read-only.', 'pinnit' ), 403 );
		}

		global $wpdb;
		$table   = Schema::items_table();
		$columns = $owner->columns();
		$deleted = $wpdb->delete(
			$table,
			array(
				'owner_type' => $columns['owner_type'],
				'owner_ref'  => $columns['owner_ref'],
			),
			array( '%s', '%s' )
		);

		if ( false === $deleted ) {
			return self::error( 'pinnit_delete_failed', __( 'The wishlist could not be cleared.', 'pinnit' ), 500 );
		}

		return array(
			'status'  => 'cleared',
			'removed' => (int) $deleted,
		);
	}

	/**
	 * List an owner's items, newest first, paginated.
	 *
	 * @param Owner                             $owner Owner (share-resolved owners are allowed here).
	 * @param array{page?: int, per_page?: int} $args Pagination.
	 * @return array{items: array<int, int>, total: int, page: int, per_page: int}|\WP_Error
	 */
	public static function get_items( Owner $owner, array $args = array() ) {
		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, absint( $args['per_page'] ?? 20 ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		global $wpdb;
		$table   = Schema::items_table();
		$columns = $owner->columns();

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT item_id FROM %i
				 WHERE owner_type = %s AND owner_ref = %s
				 ORDER BY created_at DESC, id DESC
				 LIMIT %d OFFSET %d',
				$table,
				$columns['owner_type'],
				$columns['owner_ref'],
				$per_page,
				$offset
			)
		);
		if ( null === $ids && '' !== (string) $wpdb->last_error ) {
			return self::error( 'pinnit_read_failed', __( 'The wishlist could not be read.', 'pinnit' ), 500 );
		}

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE owner_type = %s AND owner_ref = %s',
				$table,
				$columns['owner_type'],
				$columns['owner_ref']
			)
		);

		return array(
			'items'    => array_map( 'absint', $ids ),
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Whether an owner has pinned an item.
	 *
	 * @param Owner $owner   Owner.
	 * @param int   $item_id Post ID.
	 * @return bool
	 */
	public static function has_item( Owner $owner, int $item_id ): bool {
		if ( $item_id <= 0 ) {
			return false;
		}

		global $wpdb;
		$table   = Schema::items_table();
		$columns = $owner->columns();

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE owner_type = %s AND owner_ref = %s AND item_id = %d LIMIT 1',
				$table,
				$columns['owner_type'],
				$columns['owner_ref'],
				$item_id
			)
		);
	}

	/**
	 * Count an owner's items.
	 *
	 * @param Owner $owner Owner.
	 * @return int
	 */
	public static function count_items( Owner $owner ): int {
		global $wpdb;
		$table   = Schema::items_table();
		$columns = $owner->columns();

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE owner_type = %s AND owner_ref = %s',
				$table,
				$columns['owner_type'],
				$columns['owner_ref']
			)
		);
	}

	/**
	 * Validate that a post is pinnable.
	 *
	 * @param int $item_id Post ID.
	 * @return true|\WP_Error
	 */
	public static function validate_item( int $item_id ) {
		if ( $item_id <= 0 ) {
			return self::error( 'pinnit_invalid_item', __( 'That item is not valid.', 'pinnit' ), 400 );
		}

		$post = get_post( $item_id );
		if ( ! $post ) {
			return self::error( 'pinnit_item_not_found', __( 'That item no longer exists.', 'pinnit' ), 404 );
		}

		if ( ! in_array( $post->post_type, Settings::get( 'allowed_post_types' ), true ) ) {
			return self::error( 'pinnit_item_not_allowed', __( 'That item type cannot be pinned.', 'pinnit' ), 422 );
		}

		return true;
	}

	/**
	 * Structured error factory.
	 *
	 * @param string $code    Machine-readable code.
	 * @param string $message Human-readable message.
	 * @param int    $status  HTTP-ish status hint.
	 * @return \WP_Error
	 */
	private static function error( string $code, string $message, int $status ): \WP_Error {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
