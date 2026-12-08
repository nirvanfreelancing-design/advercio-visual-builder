<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Style\Parity;

/**
 * The committed fixture must match what the PHP compiler produces now.
 * tests/js/style-parity.test.ts checks the TS compiler against the same file.
 */
final class StyleParityTest extends WpTestCase {

	public function test_php_compiler_matches_committed_fixture(): void {
		$root    = dirname( __DIR__, 3 );
		$spec    = json_decode( (string) file_get_contents( $root . '/tests/fixtures/style-parity.cases.json' ), true );
		$fixture = json_decode( (string) file_get_contents( $root . '/tests/fixtures/style-parity.json' ), true );
		$built   = json_decode( (string) wp_json_encode( Parity::build( $spec ) ), true );
		$this->assertSame( $fixture['config'], $built['config'], 'Compiler config drifted: regenerate the fixture after review.' );
		foreach ( $built['cases'] as $i => $case ) {
			$this->assertSame( $fixture['cases'][ $i ]['expected'], $case['expected'], $case['name'] );
		}
	}
}
