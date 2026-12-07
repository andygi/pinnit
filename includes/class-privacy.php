<?php
/**
 * WordPress personal-data export and erase integration.
 *
 * @package Pinnit
 */

namespace Pinnit;

use function add_filter;
use function get_post;
use function get_the_title;
use function get_userdata;
use function get_user_by;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Implements the accepted Phase 0 privacy behavior for authenticated list
 * records. Guest rows are keyed by a browser cookie with no email address,
 * so they cannot be attributed through this API; guests erase their list
 * through the clear-list control, which deletes the browser-bound rows.
 */
final class Privacy {

	/**
	 * Register WordPress integration.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array<string, mixed> $exporters Exporters.
	 * @return array<string, mixed>
	 */
	public function register_exporter( array $exporters ): array {
		$exporters['pinnit'] = array(
			'exporter_friendly_name' => __( 'Pinnit Wishlist', 'pinnit' ),
			'callback'               => array( $this, 'export_user_data' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array<string, mixed> $erasers Erasers.
	 * @return array<string, mixed>
	 */
	public function register_eraser( array $erasers ): array {
		$erasers['pinnit'] = array(
			'eraser_friendly_name' => __( 'Pinnit Wishlist', 'pinnit' ),
			'callback'             => array( $this, 'erase_user_data' ),
		);

		return $erasers;
	}

	/**
	 * Export one page of a user's pinned items.
	 *
	 * @param string $email_address Email address of the data subject.
	 * @param int    $page          Exporter page (1-based).
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public function export_user_data( string $email_address, int $page = 1 ): array {
		$user = get_user_by( 'email', $email_address );

		if ( ! $user ) {
			// Unknown email: no wishlist can be attributed to it.
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$result = Repository::get_items(
			Owner::from_user( $user->ID ),
			array(
				'page'     => max( 1, $page ),
				'per_page' => Repository::MAX_PER_PAGE,
			)
		);

		if ( is_wp_error( $result ) || empty( $result['items'] ) ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$items = array();
		foreach ( $result['items'] as $item_id ) {
			$post = get_post( $item_id );

			$items[] = array(
				array(
					'name'  => __( 'Item ID', 'pinnit' ),
					'value' => $item_id,
				),
				array(
					'name'  => __( 'Title', 'pinnit' ),
					'value' => $post ? (string) get_the_title( $post ) : '',
				),
				array(
					'name'  => __( 'URL', 'pinnit' ),
					'value' => $post ? (string) get_permalink( $post ) : '',
				),
			);
		}

		$export_items = array(
			array(
				'group_id'    => 'pinnit',
				'group_label' => __( 'Pinnit Wishlist', 'pinnit' ),
				'item_id'     => 'pinnit-wishlist-' . $user->ID,
				'data'        => $items,
			),
		);

		return array(
			'data' => $export_items,
			'done' => count( $result['items'] ) < Repository::MAX_PER_PAGE,
		);
	}

	/**
	 * Erase a user's pinned items.
	 *
	 * @param string $email_address Email address of the data subject.
	 * @param int    $page          Eraser page (ignored: all rows are removed).
	 * @return array{items_removed: int, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase_user_data( string $email_address, int $page = 1 ): array {
		unset( $page );

		$user = get_user_by( 'email', $email_address );

		if ( ! $user || ! get_userdata( $user->ID ) ) {
			return array(
				'items_removed'  => 0,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$result = Repository::clear_items( Owner::from_user( $user->ID ) );

		if ( is_wp_error( $result ) ) {
			return array(
				'items_removed'  => 0,
				'items_retained' => true,
				'messages'       => array( $result->get_error_message() ),
				'done'           => true,
			);
		}

		return array(
			'items_removed'  => (int) $result['removed'],
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
