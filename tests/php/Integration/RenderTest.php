<?php
namespace Advercio\VisualBuilder\Tests\Integration;

use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Render\Renderer;

final class RenderTest extends WpTestCase {

	private function render( array $elements, int $post = 0 ): string {
		$r = new Renderer();
		return $r->render_document( self::doc( $elements ), $r->context( $post, $post ) );
	}

	public function test_wrapper_classes_and_escaping(): void {
		$html = $this->render( array( self::el( 'heading', array( 'text' => 'A & B <i>x</i>' ), null, array( 'id' => 'head1234' ) ) ) );
		$this->assertStringContainsString( 'avb-el avb-el-head1234 avb-w-heading', $html );
		$this->assertStringContainsString( 'A &amp; B', $html );
		$this->assertStringNotContainsString( '<i>x</i>', $html );
	}

	public function test_hidden_elements_are_not_rendered(): void {
		$html = $this->render( array( self::el( 'heading', array( 'text' => 'Secret' ), null, array( 'hidden' => true ) ) ) );
		$this->assertStringNotContainsString( 'Secret', $html );
	}

	public function test_visibility_conditions(): void {
		$el   = self::el( 'heading', array( 'text' => 'Members only' ), null, array( 'advanced' => array( 'conditions' => array( 'login' => 'in' ) ) ) );
		$this->assertStringNotContainsString( 'Members only', $this->render( array( $el ) ) );
		$this->as_admin();
		$this->assertStringContainsString( 'Members only', $this->render( array( $el ) ) );
	}

	public function test_responsive_css_uses_breakpoints_and_hide_on(): void {
		$el = self::el( 'heading', array(), null, array( 'id' => 'resp1234', 'advanced' => array( 'hideOn' => array( 'mobile' ) ) ) );
		$el['style'] = array( 'desktop' => array( 'fontSize' => '40px' ), 'mobile' => array( 'fontSize' => '24px' ) );
		$html = $this->render( array( $el ) );
		$this->assertMatchesRegularExpression( '/\.avb-el-resp1234\{[^}]*font-size:40px/', $html );
		$this->assertMatchesRegularExpression( '/@media \(max-width:\s*767px\)\{[^@]*\.avb-el-resp1234\{[^}]*font-size:24px/', $html );
		$this->assertStringContainsString( 'display:none!important', $html );
	}

	public function test_boxed_container_routes_layout_to_inner(): void {
		$c          = self::el( 'container', array( 'contentWidth' => 'boxed' ), array( self::el( 'text' ) ), array( 'id' => 'box12345' ) );
		$c['style'] = array( 'desktop' => array( 'display' => 'grid', 'gap' => '20px', 'padding' => '10px' ) );
		$html       = $this->render( array( $c ) );
		$this->assertStringContainsString( 'avb-container-inner', $html );
		$this->assertMatchesRegularExpression( '/\.avb-el-box12345>\.avb-container-inner\{[^}]*display:grid/', $html );
		$this->assertMatchesRegularExpression( '/\.avb-el-box12345\{[^}]*padding:10px/', $html );
	}

	public function test_template_widget_recursion_is_guarded(): void {
		$this->as_admin();
		$tpl = $this->track( (int) wp_insert_post( array( 'post_type' => 'avb_template', 'post_status' => 'publish', 'post_title' => 'Loop' ) ) );
		update_post_meta( $tpl, '_avb_template_type', 'component' );
		Repository::save( $tpl, self::doc( array( self::el( 'template', array( 'templateId' => $tpl ) ), self::el( 'heading', array( 'text' => 'Inside' ) ) ), 'component' ) );
		$html = $this->render( array( self::el( 'template', array( 'templateId' => $tpl ) ) ) );
		$this->assertSame( 1, substr_count( $html, 'Inside' ), 'self-inclusion renders once, no infinite loop' );
	}

	public function test_frontend_the_content_is_replaced_for_builder_pages(): void {
		$this->as_admin();
		$id = $this->page();
		Repository::save( $id, self::doc( array( self::el( 'heading', array( 'text' => 'Frontend body' ) ) ) ) );
		$this->go_to_page( $id );
		$out = apply_filters( 'the_content', get_post_field( 'post_content', $id ) );
		$this->assertStringContainsString( 'Frontend body', $out );
		$this->assertStringNotContainsString( 'avb:fallback', $out );
	}

	public function test_widget_css_follows_custom_breakpoints(): void {
		$before = get_option( \Advercio\VisualBuilder\Core\Settings::OPTION );
		try {
			$this->assertStringContainsString( '@media (max-width:767px){.avb-form .avb-field', \Advercio\VisualBuilder\Style\WidgetCss::responsive() );
			\Advercio\VisualBuilder\Core\Settings::update( array_merge( \Advercio\VisualBuilder\Core\Settings::get(), array( 'breakpoints' => array( 'laptop' => 1280, 'tablet' => 900, 'mobile' => 600 ) ) ) );
			$css = \Advercio\VisualBuilder\Style\WidgetCss::responsive();
			$this->assertStringContainsString( '@media (max-width:600px){.avb-form .avb-field', $css );
			$this->assertStringContainsString( '@media (max-width:900px){.avb-posts--grid', $css );
			$this->assertStringNotContainsString( '767px', $css );
			$this->assertStringNotContainsString( '1024px', $css );
		} finally {
			false === $before ? delete_option( \Advercio\VisualBuilder\Core\Settings::OPTION ) : update_option( \Advercio\VisualBuilder\Core\Settings::OPTION, $before );
		}
	}

	public function test_built_frontend_css_has_no_fixed_widget_breakpoints(): void {
		$base = (string) file_get_contents( AVB_DIR . 'assets/frontend.css' );
		$this->assertDoesNotMatchRegularExpression( '/max-width:\s*(1024|767|480)px/', $base, 'widget breakpoints are served by WidgetCss, not the static file' );
	}

	public function test_preview_endpoint_returns_component_trees_for_device_compilation(): void {
		$this->as_admin();
		$tpl = $this->track( (int) wp_insert_post( array( 'post_type' => 'avb_template', 'post_status' => 'publish', 'post_title' => 'Comp' ) ) );
		update_post_meta( $tpl, '_avb_template_type', 'component' );
		$inner          = self::el( 'heading', array( 'text' => 'In component' ), null, array( 'id' => 'comp1234' ) );
		$inner['style'] = array( 'mobile' => array( 'fontSize' => '18px' ) );
		Repository::save( $tpl, self::doc( array( $inner ), 'component' ) );
		$res  = $this->rest( 'POST', '/avb/v1/render', array( 'elements' => array( self::el( 'template', array( 'templateId' => $tpl ), null, array( 'id' => 'tw123456' ) ) ) ) );
		$data = json_decode( (string) wp_json_encode( $res->get_data() ), true );
		$this->assertSame( 200, $res->get_status() );
		$this->assertStringContainsString( 'In component', $data['html']['tw123456'] );
		$this->assertArrayNotHasKey( 'css', $data, 'no viewport-media CSS is sent to the editor' );
		$this->assertSame( 'comp1234', $data['components'][ (string) $tpl ][0]['id'] );
		$this->assertSame( '18px', $data['components'][ (string) $tpl ][0]['style']['mobile']['fontSize'] );
	}

	public function test_map_waits_for_consent_by_default(): void {
		$html = $this->render( array( self::el( 'map', array( 'address' => 'Paris' ) ) ) );
		$this->assertStringContainsString( 'avb-map-consent', $html );
		$this->assertStringNotContainsString( '<iframe', $html, 'nothing is loaded from Google before consent' );
		$this->assertStringContainsString( 'data-embed="https://maps.google.com/maps?q=Paris', $html );

		$off = $this->render( array( self::el( 'map', array( 'address' => 'Paris', 'consent' => false ) ) ) );
		$this->assertStringContainsString( '<iframe class="avb-map-frame"', $off );

		$granted = static fn() => false;
		add_filter( 'avb/map/require_consent', $granted );
		try {
			$this->assertStringContainsString( '<iframe', $this->render( array( self::el( 'map', array( 'address' => 'Paris' ) ) ) ) );
		} finally {
			remove_filter( 'avb/map/require_consent', $granted );
		}
	}

	private function go_to_page( int $id ): void {
		global $wp_query, $post;
		$wp_query = new \WP_Query( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_query->the_post();
		$GLOBALS['wp_the_query'] = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );
	}
}
