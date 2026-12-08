<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Base class for tests that run inside a real WordPress (never mocked).
 * Everything created is tracked and deleted in tearDown.
 */
abstract class WpTestCase extends TestCase {

	/** @var int[] */
	private array $posts = array();
	/** @var int[] */
	private array $users = array();

	protected function setUp(): void {
		if ( ! AVB_TESTS_REAL_WP ) {
			$this->markTestSkipped( 'Integration test: set AVB_WP_LOAD to a real WordPress wp-load.php.' );
		}
		wp_set_current_user( 0 );
	}

	protected function tearDown(): void {
		if ( ! AVB_TESTS_REAL_WP ) {
			return;
		}
		foreach ( $this->posts as $id ) {
			foreach ( wp_get_post_revisions( $id ) as $rev ) {
				wp_delete_post_revision( $rev );
			}
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		if ( is_multisite() ) {
			// wp_delete_user() only removes a user from the current site on a network.
			require_once ABSPATH . 'wp-admin/includes/ms.php';
		}
		foreach ( $this->users as $id ) {
			if ( is_multisite() ) {
				revoke_super_admin( $id );
				wpmu_delete_user( $id );
			} else {
				wp_delete_user( $id );
			}
		}
		wp_set_current_user( 0 );
	}

	protected function track( int $post_id ): int {
		$this->posts[] = $post_id;
		return $post_id;
	}

	protected function page( array $args = array() ): int {
		return $this->track( (int) wp_insert_post( array_merge( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'AVB test page' ), $args ) ) );
	}

	protected function user( string $role ): int {
		$id            = (int) wp_insert_user( array( 'user_login' => 'avbtest_' . $role . '_' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'role' => $role ) );
		$this->users[] = $id;
		return $id;
	}

	protected function as_admin(): int {
		$id = $this->user( 'administrator' );
		if ( is_multisite() ) {
			grant_super_admin( $id );
		}
		wp_set_current_user( $id );
		return $id;
	}

	/** Build an element. */
	protected static function el( string $type, array $props = array(), array $children = null, array $extra = array() ): array {
		$el = array_merge( array( 'id' => substr( md5( uniqid( '', true ) ), 0, 8 ), 'type' => $type, 'props' => $props, 'style' => array() ), $extra );
		if ( null !== $children ) {
			$el['children'] = $children;
		}
		return $el;
	}

	protected static function doc( array $elements, string $type = 'page' ): array {
		return array( 'schemaVersion' => 1, 'type' => $type, 'settings' => array(), 'elements' => $elements );
	}

	/** Perform an internal REST request. */
	protected function rest( string $method, string $route, array $body = array() ): \WP_REST_Response {
		$req = new \WP_REST_Request( $method, $route );
		if ( $body ) {
			$req->set_header( 'Content-Type', 'application/json' );
			$req->set_body( (string) wp_json_encode( $body ) );
		}
		return rest_do_request( $req );
	}
}
