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

	private function go_to_page( int $id ): void {
		global $wp_query, $post;
		$wp_query = new \WP_Query( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_query->the_post();
		$GLOBALS['wp_the_query'] = $wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );
	}
}
