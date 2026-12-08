<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Sanitizer;
use Advercio\VisualBuilder\Widgets\Controls;

final class SanitizerTest extends WpTestCase {

	protected function tearDown(): void {
		Controls::$allow_unfiltered_html = false;
		parent::tearDown();
	}

	private function clean( array $elements ): array {
		// Round-trip through JSON: empty maps are objects so they encode as {}.
		return json_decode( (string) wp_json_encode( ( new Sanitizer() )->document( self::doc( $elements ) ) ), true );
	}

	public function test_strips_script_from_text_and_heading(): void {
		$out = $this->clean(
			array(
				self::el( 'heading', array( 'text' => '<img src=x onerror=alert(1)>Title' ) ),
				self::el( 'text', array( 'content' => '<p onclick="x()">Hi<script>alert(1)</script></p>' ) ),
			)
		);
		$json = wp_json_encode( $out );
		$this->assertStringNotContainsString( 'onerror', $json );
		$this->assertStringNotContainsString( '<script', $json );
		$this->assertStringNotContainsString( 'onclick', $json );
		$this->assertStringContainsString( 'Hi', $json );
	}

	public function test_html_widget_requires_unfiltered_html(): void {
		Controls::$allow_unfiltered_html = false;
		$out = $this->clean( array( self::el( 'html', array( 'html' => '<div>ok</div><script>steal()</script>' ) ) ) );
		$this->assertStringNotContainsString( '<script', (string) wp_json_encode( $out ) );
	}

	public function test_rejects_javascript_links(): void {
		$out  = $this->clean( array( self::el( 'button', array( 'link' => array( 'url' => 'javascript:alert(1)' ) ) ) ) );
		$link = $out['elements'][0]['props']['link']['url'] ?? '';
		$this->assertStringNotContainsStringIgnoringCase( 'javascript', (string) $link );
		$out = $this->clean( array( self::el( 'button', array( 'link' => array( 'url' => '#pricing' ) ) ) ) );
		$this->assertSame( '#pricing', $out['elements'][0]['props']['link']['url'] );
	}

	public function test_style_values_are_validated_per_device(): void {
		$el          = self::el( 'heading' );
		$el['style'] = array(
			'desktop' => array( 'color' => 'red;}</style><script>', 'fontSize' => '24px', 'notAProp' => '1px' ),
			'mobile'  => array( 'fontSize' => '18px' ),
			'evil'    => array( 'color' => 'blue' ),
		);
		$out = $this->clean( array( $el ) )['elements'][0]['style'];
		$this->assertSame( array( 'fontSize' => '24px' ), $out['desktop'] );
		$this->assertSame( array( 'fontSize' => '18px' ), $out['mobile'] );
		$this->assertArrayNotHasKey( 'evil', $out );
	}

	public function test_duplicate_and_invalid_ids_are_regenerated(): void {
		$a   = self::el( 'text', array(), null, array( 'id' => 'dupe1234' ) );
		$b   = self::el( 'text', array(), null, array( 'id' => 'dupe1234' ) );
		$c   = self::el( 'text', array(), null, array( 'id' => '<bad>' ) );
		$out = $this->clean( array( $a, $b, $c ) )['elements'];
		$ids = array_column( $out, 'id' );
		$this->assertCount( 3, array_unique( $ids ) );
		foreach ( $ids as $id ) {
			$this->assertMatchesRegularExpression( Document::ID_PATTERN, $id );
		}
	}

	public function test_unknown_widgets_are_preserved_not_dropped(): void {
		$out = $this->clean( array( self::el( 'third-party-widget', array( 'label' => '<b>Keep</b><script>x</script>' ) ) ) );
		$this->assertSame( 'third-party-widget', $out['elements'][0]['type'] );
		$this->assertStringNotContainsString( '<script', (string) wp_json_encode( $out ) );
	}

	public function test_depth_limit_is_enforced(): void {
		$node = self::el( 'text' );
		for ( $i = 0; $i < Document::MAX_DEPTH + 5; $i++ ) {
			$node = self::el( 'container', array(), array( $node ) );
		}
		$out   = $this->clean( array( $node ) );
		$depth = 0;
		$cur   = $out['elements'][0] ?? null;
		while ( $cur ) {
			++$depth;
			$cur = $cur['children'][0] ?? null;
		}
		$this->assertLessThanOrEqual( Document::MAX_DEPTH, $depth );
	}

	public function test_dynamic_bindings_must_be_known_tags_on_dynamic_controls(): void {
		$el            = self::el( 'heading', array( 'text' => 'x' ) );
		$el['dynamic'] = array(
			'text'  => array( 'tag' => 'post_title' ),
			'tag'   => array( 'tag' => 'post_title' ),
			'link'  => array( 'tag' => 'evil_tag' ),
		);
		$out = $this->clean( array( $el ) )['elements'][0];
		$this->assertSame( array( 'text' ), array_keys( $out['dynamic'] ?? array() ) );
	}

	public function test_protected_meta_is_not_exposed_by_custom_field_tag(): void {
		$post = $this->page();
		update_post_meta( $post, '_secret', 'hidden-value' );
		$el            = self::el( 'heading', array( 'text' => 'fallback' ) );
		$el['dynamic'] = array( 'text' => array( 'tag' => 'custom_field', 'settings' => array( 'key' => '_secret' ), 'fallback' => 'fb' ) );
		$doc           = ( new Sanitizer() )->document( self::doc( array( $el ) ) );
		$r             = new \Advercio\VisualBuilder\Render\Renderer();
		$html          = $r->render_document( $doc, $r->context( $post, $post ) );
		$this->assertStringNotContainsString( 'hidden-value', $html );
	}
}
