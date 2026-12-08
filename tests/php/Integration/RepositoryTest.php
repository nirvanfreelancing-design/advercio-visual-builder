<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Document\Repository;

final class RepositoryTest extends WpTestCase {

	public function test_save_load_and_version_conflict(): void {
		$this->as_admin();
		$id  = $this->page();
		$doc = self::doc( array( self::el( 'heading', array( 'text' => 'नमस्ते "one"' ) ) ) );
		$v1  = Repository::save( $id, $doc, 0 );
		$this->assertSame( 1, $v1 );
		$this->assertSame( 'नमस्ते "one"', Repository::load( $id )['elements'][0]['props']['text'], 'unicode + quotes survive slashing' );

		$stale = Repository::save( $id, $doc, 0 );
		$this->assertWPError( $stale );
		$this->assertSame( 'avb_conflict', $stale->get_error_code() );
		$this->assertSame( 409, $stale->get_error_data()['status'] );

		$this->assertSame( 2, Repository::save( $id, $doc, 1 ) );
		$this->assertSame( 3, Repository::save( $id, $doc, null ), 'force save (no base) is allowed' );
	}

	public function test_fallback_html_is_stored_in_post_content(): void {
		$this->as_admin();
		$id = $this->page();
		Repository::save( $id, self::doc( array( self::el( 'heading', array( 'text' => 'Fallback title' ) ) ) ) );
		$content = get_post_field( 'post_content', $id );
		$this->assertStringStartsWith( '<!-- avb:fallback -->', $content );
		$this->assertStringContainsString( 'Fallback title', $content );
	}

	public function test_each_save_creates_a_revision_with_its_document(): void {
		$this->as_admin();
		$id = $this->page();
		Repository::save( $id, self::doc( array( self::el( 'heading', array( 'text' => 'First' ) ) ) ) );
		Repository::save( $id, self::doc( array( self::el( 'heading', array( 'text' => 'Second' ) ) ) ) );
		$revs = Repository::revisions( $id );
		$this->assertGreaterThanOrEqual( 2, count( $revs ) );
		$titles = array_map(
			static function ( $r ) {
				return Repository::load_revision( $r['id'] )['elements'][0]['props']['text'] ?? null;
			},
			$revs
		);
		$this->assertContains( 'First', $titles );
		$this->assertContains( 'Second', $titles );
	}

	public function test_autosave_is_per_user_and_does_not_touch_published_doc(): void {
		$a  = $this->as_admin();
		$id = $this->page();
		Repository::save( $id, self::doc( array( self::el( 'heading', array( 'text' => 'Live' ) ) ) ) );
		Repository::autosave( $id, $a, self::doc( array( self::el( 'heading', array( 'text' => 'Draft A' ) ) ) ), 1 );
		$b = $this->user( 'editor' );
		$this->assertNull( Repository::get_autosave( $id, $b ) );
		$this->assertSame( 'Draft A', Repository::get_autosave( $id, $a )['doc']['elements'][0]['props']['text'] );
		$this->assertSame( 'Live', Repository::load( $id )['elements'][0]['props']['text'] );
	}

	private function assertWPError( $thing ): void {
		$this->assertInstanceOf( \WP_Error::class, $thing );
	}
}
