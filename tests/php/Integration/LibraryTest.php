<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Templates\Library;

final class LibraryTest extends WpTestCase {

	private function package( array $templates ): array {
		return array( 'format' => Library::FORMAT, 'formatVersion' => 1, 'templates' => $templates );
	}

	public function test_export_import_round_trip_creates_new_drafts(): void {
		$this->as_admin();
		$src = $this->track( (int) Library::create( 'Exported header', 'header', self::doc( array( self::el( 'heading', array( 'text' => 'Round trip' ), null, array( 'id' => 'keepme12' ) ) ), 'header' ), 'publish' ) );
		Library::update_meta( $src, array( 'conditions' => array( array( 'type' => 'include', 'rule' => 'entire_site' ) ), 'priority' => 3 ) );
		$pkg = Library::export( array( $src ) );
		$this->assertSame( Library::FORMAT, $pkg['format'] );

		$res = Library::import( json_decode( (string) wp_json_encode( $pkg ), true ) );
		$this->assertIsArray( $res );
		$this->assertCount( 1, $res['created'] );
		$new = $this->track( $res['created'][0] );
		$this->assertNotSame( $src, $new, 'never overwrites the source' );
		$this->assertSame( 'draft', get_post_status( $new ), 'imports are drafts until reviewed' );
		$doc = Repository::load( $new );
		$this->assertSame( 'Round trip', $doc['elements'][0]['props']['text'] );
		$this->assertNotSame( 'keepme12', $doc['elements'][0]['id'], 'IDs are regenerated' );
		$this->assertSame( 'Round trip', Repository::load( $src )['elements'][0]['props']['text'], 'source untouched' );
	}

	public function test_import_never_executes_or_keeps_scripts(): void {
		$this->as_admin();
		$res = Library::import(
			$this->package(
				array(
					array(
						'title'    => '<script>alert(1)</script>Evil',
						'type'     => 'section',
						'document' => self::doc(
							array(
								self::el( 'html', array( 'html' => '<script>document.cookie</script><p>x</p>' ) ),
								self::el( 'text', array( 'content' => '<p onmouseover="x()">t</p><?php echo 1; ?>' ) ),
							),
							'section'
						),
					),
				)
			)
		);
		$this->assertIsArray( $res );
		$id   = $this->track( $res['created'][0] );
		$json = (string) get_post_meta( $id, Repository::META_DOC, true );
		$this->assertStringNotContainsString( '<script', $json );
		$this->assertStringNotContainsString( 'onmouseover', $json );
		$this->assertStringNotContainsString( '<?php', $json );
		$this->assertStringNotContainsString( '<script', get_the_title( $id ) );
	}

	public function test_rejects_foreign_or_future_packages(): void {
		$this->as_admin();
		$this->assertInstanceOf( \WP_Error::class, Library::import( array( 'format' => 'other', 'templates' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, Library::import( array( 'format' => Library::FORMAT, 'formatVersion' => 99, 'templates' => array( array() ) ) ) );
		$this->assertInstanceOf( \WP_Error::class, Library::import( $this->package( array_fill( 0, Library::MAX_TEMPLATES + 1, array() ) ) ) );
		$this->assertInstanceOf( \WP_Error::class, Library::import( 'not an array' ) );
	}

	public function test_unknown_template_type_is_reported_not_created(): void {
		$this->as_admin();
		$res = Library::import( $this->package( array( array( 'title' => 'x', 'type' => 'not-a-type', 'document' => self::doc( array() ) ) ) ) );
		if ( is_array( $res ) ) {
			foreach ( $res['created'] as $id ) {
				$this->track( $id );
			}
			$this->assertSame( array(), $res['created'] );
			$this->assertNotEmpty( $res['errors'] );
		} else {
			$this->assertInstanceOf( \WP_Error::class, $res );
		}
	}

	public function test_duplicate_is_a_draft_copy(): void {
		$this->as_admin();
		$src = $this->track( (int) Library::create( 'Orig', 'section', self::doc( array( self::el( 'text' ) ), 'section' ), 'publish' ) );
		$dup = Library::duplicate( $src );
		$this->assertIsInt( $dup );
		$this->track( $dup );
		$this->assertSame( 'draft', get_post_status( $dup ) );
	}
}
