<?php
namespace Advercio\VisualBuilder\Tests\Unit;

use Advercio\VisualBuilder\Style\Properties;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PropertiesTest extends TestCase {

	public static function valid(): array {
		return array(
			array( '12px', 'length' ),
			array( '-1.5rem', 'length' ),
			array( 'calc(100% - 20px)', 'length' ),
			array( 'clamp(1rem, 2vw, 3rem)', 'length' ),
			array( 'var(--avb-boxed-width)', 'length' ),
			array( '10px 20px', 'spacing' ),
			array( '1px 2px 3px 4px', 'spacing' ),
			array( '#fff', 'color' ),
			array( 'rgba(0, 0, 0, .5)', 'color' ),
			array( 'var(--avb-color-primary)', 'color' ),
			array( 'repeat(3, minmax(0, 1fr))', 'grid' ),
			array( 'span 2', 'placement' ),
			array( '16 / 9', 'ratio' ),
			array( 'linear-gradient(90deg, #fff 0%, #000 100%)', 'gradient' ),
			array( '0 4px 12px rgba(0,0,0,.2)', 'shadow' ),
			array( 'translateY(-4px) scale(1.02)', 'transform' ),
		);
	}

	public static function invalid(): array {
		return array(
			'declaration break'     => array( 'red; background: url(x)', 'color' ),
			'block break'           => array( '10px}body{display:none', 'length' ),
			'tag'                   => array( '</style><script>', 'length' ),
			'comment'               => array( '10px/**/', 'length' ),
			'expression'            => array( 'expression(alert(1))', 'length' ),
			'foreign var'           => array( 'var(--wp-admin-color)', 'color' ),
			'url in color'          => array( 'url(https://evil.test/x)', 'color' ),
			'import'                => array( '@import "x"', 'font' ),
			'five spacing values'   => array( '1px 2px 3px 4px 5px', 'spacing' ),
			'javascript url image'  => array( 'url(javascript:alert(1))', 'image' ),
			'unknown type'          => array( '10px', 'nope' ),
			'backslash escape'      => array( '\\75 rl(x)', 'font' ),
		);
	}

	#[DataProvider( 'valid' )]
	public function test_accepts_valid_values( string $value, string $type ): void {
		$this->assertNotNull( Properties::validate( $value, $type ), "$type should accept $value" );
	}

	#[DataProvider( 'invalid' )]
	public function test_rejects_unsafe_values( string $value, string $type ): void {
		$this->assertNull( Properties::validate( $value, $type ) );
	}

	public function test_enum_is_strict(): void {
		$this->assertSame( 'flex', Properties::validate( 'flex', 'enum', array( 'block', 'flex' ) ) );
		$this->assertNull( Properties::validate( 'flexx', 'enum', array( 'block', 'flex' ) ) );
	}

	public function test_image_urls_are_normalised(): void {
		$this->assertSame( 'url("https://example.com/a.jpg")', Properties::validate( "url('https://example.com/a.jpg')", 'image' ) );
	}

	public function test_every_property_has_a_known_type(): void {
		foreach ( Properties::all() as $key => $def ) {
			$this->assertTrue( in_array( $def[1], array_merge( array_keys( Properties::PATTERNS ), array( 'enum', 'spacing', 'image' ) ), true ), $key );
			if ( 'enum' === $def[1] ) {
				$this->assertNotEmpty( $def[2] ?? array(), $key );
			}
		}
	}
}
