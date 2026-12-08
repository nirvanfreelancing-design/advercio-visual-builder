<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Migrator;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase {

	public function test_migrates_v0_documents(): void {
		$v0  = array( 'type' => 'page', 'content' => array( array( 'id' => 'abcd1234', 'type' => 'heading', 'settings' => array( 'title' => 'Hi' ) ) ) );
		$doc = Migrator::migrate( $v0 );
		$this->assertSame( 1, $doc['schemaVersion'] );
		$this->assertSame( 'Hi', $doc['elements'][0]['props']['title'] );
		$this->assertArrayNotHasKey( 'content', $doc );
	}

	public function test_refuses_newer_schema(): void {
		$this->assertNull( Migrator::migrate( array( 'schemaVersion' => Document::SCHEMA_VERSION + 1, 'elements' => array() ) ) );
	}

	public function test_regenerate_ids_is_deep_and_unique(): void {
		$els = array( array( 'id' => 'same1234', 'type' => 'container', 'children' => array( array( 'id' => 'same1234', 'type' => 'text' ) ) ) );
		$out = Document::regenerate_ids( $els );
		$ids = array( $out[0]['id'], $out[0]['children'][0]['id'] );
		$this->assertCount( 2, array_unique( $ids ) );
		foreach ( $ids as $id ) {
			$this->assertMatchesRegularExpression( Document::ID_PATTERN, $id );
			$this->assertNotSame( 'same1234', $id );
		}
	}

	public function test_encode_decode_round_trip_with_unicode(): void {
		$doc = Document::empty( 'page' );
		$doc['elements'][] = array( 'id' => 'abcd1234', 'type' => 'heading', 'props' => array( 'title' => 'नमस्ते "quotes" \\ slash' ), 'style' => array() );
		$this->assertSame( $doc['elements'][0]['props']['title'], Document::decode( Document::encode( $doc ) )['elements'][0]['props']['title'] );
	}

	public function test_decode_rejects_garbage(): void {
		$this->assertNull( Document::decode( '{not json' ) );
		$this->assertNull( Document::decode( '"string"' ) );
	}
}
