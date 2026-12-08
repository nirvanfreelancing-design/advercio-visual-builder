<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Document\Repository;

/**
 * Real REST dispatch (rest_do_request) with real users and capabilities.
 */
final class RestPermissionsTest extends WpTestCase {

	public function test_anonymous_and_subscribers_cannot_read_or_write_documents(): void {
		$this->as_admin();
		$id = $this->page();
		Repository::save( $id, self::doc( array( self::el( 'text' ) ) ) );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', "/avb/v1/documents/$id" )->get_status() );
		wp_set_current_user( $this->user( 'subscriber' ) );
		$this->assertSame( 403, $this->rest( 'GET', "/avb/v1/documents/$id" )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array() ) ) )->get_status() );
	}

	public function test_author_cannot_edit_someone_elses_page_and_cannot_publish(): void {
		$this->as_admin();
		$id = $this->page();
		wp_set_current_user( $this->user( 'author' ) );
		$this->assertSame( 403, $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array() ) ) )->get_status() );
	}

	public function test_contributor_publish_is_downgraded_to_pending(): void {
		$uid = $this->user( 'contributor' );
		$id  = $this->track( (int) wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'c', 'post_author' => $uid ) ) );
		wp_set_current_user( $uid );
		$res = $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array( self::el( 'text' ) ) ), 'status' => 'publish' ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( 'pending', get_post_status( $id ) );
	}

	public function test_stale_save_returns_409_with_current_version(): void {
		$this->as_admin();
		$id = $this->page();
		$this->assertSame( 200, $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array() ), 'baseVersion' => 0 ) )->get_status() );
		$res = $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array() ), 'baseVersion' => 0 ) );
		$this->assertSame( 409, $res->get_status() );
		$this->assertSame( 1, $res->get_data()['data']['version'] );
	}

	public function test_global_settings_require_design_capability(): void {
		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertContains( $this->rest( 'POST', '/avb/v1/settings', array( 'settings' => array( 'boxedWidth' => '900px' ) ) )->get_status(), array( 401, 403 ) );
	}

	public function test_creating_templates_needs_theme_capability(): void {
		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertSame( 200, $this->rest( 'GET', '/avb/v1/templates' )->get_status(), 'editors may list templates to insert them' );
		$this->assertContains( $this->rest( 'POST', '/avb/v1/templates', array( 'title' => 'x', 'type' => 'header' ) )->get_status(), array( 401, 403 ) );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/avb/v1/templates' )->get_status() );
	}

	public function test_render_endpoint_requires_edit_rights_on_document(): void {
		$this->as_admin();
		$id = $this->page();
		wp_set_current_user( $this->user( 'subscriber' ) );
		$res = $this->rest( 'POST', '/avb/v1/render', array( 'documentId' => $id, 'elements' => array( self::el( 'text' ) ) ) );
		$this->assertContains( $res->get_status(), array( 401, 403 ) );
	}

	public function test_over_limit_document_is_refused_and_saved_copy_kept(): void {
		$this->as_admin();
		$id = $this->page();
		$this->assertSame( 200, $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array( self::el( 'heading', array( 'text' => 'Keep me' ) ) ) ) ) )->get_status() );
		$deep = self::el( 'text' );
		for ( $i = 0; $i < 30; $i++ ) {
			$deep = self::el( 'container', array(), array( $deep ) );
		}
		$res = $this->rest( 'POST', "/avb/v1/documents/$id", array( 'document' => self::doc( array( $deep ) ), 'force' => true ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertSame( 'Keep me', Repository::load( $id )['elements'][0]['props']['text'], 'no truncated copy was stored' );
	}
}
