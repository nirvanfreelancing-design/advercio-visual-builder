<?php
/**
 * Renders documents to HTML.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Render;

use Advercio\VisualBuilder\Dynamic\DynamicContent;
use Advercio\VisualBuilder\Style\StyleCompiler;
use Advercio\VisualBuilder\Widgets\Controls;
use Advercio\VisualBuilder\Widgets\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Server-side renderer for sanitised documents.
 */
final class Renderer {

	/**
	 * Widget registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param Registry|null $registry Registry.
	 */
	public function __construct( ?Registry $registry = null ) {
		$this->registry = $registry ?? Registry::instance();
	}

	/**
	 * New render context.
	 *
	 * @param int    $document_id Owning post ID.
	 * @param int    $post_id     Dynamic content post ID.
	 * @param string $mode        frontend|preview.
	 */
	public function context( int $document_id = 0, int $post_id = 0, string $mode = 'frontend' ): RenderContext {
		$ctx              = new RenderContext( $this );
		$ctx->document_id = $document_id;
		$ctx->post_id     = $post_id;
		$ctx->mode        = $mode;
		if ( $document_id ) {
			$ctx->stack[] = $document_id;
		}
		return $ctx;
	}

	/**
	 * Render a full document into a wrapper with its CSS.
	 *
	 * @param array<string, mixed> $doc         Sanitised document.
	 * @param RenderContext        $ctx         Context.
	 * @param bool                 $include_css Whether to print a <style> block.
	 * @return string
	 */
	public function render_document( array $doc, RenderContext $ctx, bool $include_css = true ): string {
		$elements = is_array( $doc['elements'] ?? null ) ? $doc['elements'] : array();
		$settings = (array) ( $doc['settings'] ?? array() );
		$doc_id   = (int) $ctx->document_id;
		$selector = '.avb-doc-' . $doc_id;
		$html     = $this->render_elements( $elements, $ctx );
		$css      = '';
		if ( $include_css ) {
			$css = ( new StyleCompiler( $this->registry ) )->compile( $elements, (array) ( $settings['pageStyle'] ?? array() ), $selector );
		}
		$out = '';
		if ( '' !== $css ) {
			// CSS is built only from whitelisted, validated values.
			$out .= '<style class="avb-css" data-avb-doc="' . esc_attr( (string) $doc_id ) . '">' . wp_strip_all_tags( $css ) . '</style>';
		}
		$type = is_string( $doc['type'] ?? null ) ? $doc['type'] : 'page';
		return $out . '<div class="avb-root avb-doc avb-doc-' . esc_attr( (string) $doc_id ) . ' avb-type-' . esc_attr( $type ) . '">' . $html . '</div>';
	}

	/**
	 * Render a list of elements.
	 *
	 * @param array<int, mixed> $elements Elements.
	 * @param RenderContext     $ctx      Context.
	 */
	public function render_elements( array $elements, RenderContext $ctx ): string {
		$html = '';
		foreach ( $elements as $el ) {
			if ( is_array( $el ) ) {
				$html .= $this->render_element( $el, $ctx );
			}
		}
		return $html;
	}

	/**
	 * Render one element (wrapper + widget output).
	 *
	 * @param array<string, mixed> $el  Element.
	 * @param RenderContext        $ctx Context.
	 */
	public function render_element( array $el, RenderContext $ctx ): string {
		if ( ! empty( $el['hidden'] ) ) {
			return '';
		}
		$widget = $this->registry->get( (string) ( $el['type'] ?? '' ) );
		if ( ! $widget ) {
			return $ctx->is_preview() ? '<div class="avb-el avb-unknown">' . esc_html__( 'Unavailable element', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$advanced = (array) ( $el['advanced'] ?? array() );
		if ( ! $ctx->is_preview() && ! Conditions::visible( (array) ( $advanced['conditions'] ?? array() ) ) ) {
			return '';
		}
		$props = array_merge( Controls::defaults( $widget->controls() ), (array) ( $el['props'] ?? array() ) );
		if ( ! empty( $el['dynamic'] ) && is_array( $el['dynamic'] ) ) {
			$props = DynamicContent::apply( $props, $el['dynamic'], $ctx );
		}
		foreach ( $widget->scripts() as $feature ) {
			$ctx->need( $feature );
		}
		$inner = $widget->render( $props, $el, $ctx );
		/**
		 * Filter a widget's rendered inner HTML.
		 *
		 * @param string               $inner   HTML.
		 * @param array<string, mixed> $el      Element.
		 * @param RenderContext        $ctx     Context.
		 */
		$inner = (string) apply_filters( 'avb/render/element', $inner, $el, $ctx );
		if ( '' === $inner && ! $widget->is_container() && ! $ctx->is_preview() ) {
			return '';
		}

		$id      = (string) $el['id'];
		$classes = array( 'avb-el', 'avb-el-' . $id, 'avb-w-' . $widget->type() );
		if ( ! empty( $advanced['cssClasses'] ) ) {
			$classes[] = (string) $advanced['cssClasses'];
		}
		if ( ! empty( $advanced['hoverEffect'] ) ) {
			$classes[] = 'avb-hover-' . $advanced['hoverEffect'];
		}
		$attrs = ' class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		if ( ! empty( $advanced['cssId'] ) ) {
			$attrs .= ' id="' . esc_attr( (string) $advanced['cssId'] ) . '"';
		}
		if ( ! empty( $advanced['ariaLabel'] ) ) {
			$attrs .= ' aria-label="' . esc_attr( (string) $advanced['ariaLabel'] ) . '"';
		}
		if ( ! empty( $advanced['animation']['type'] ) ) {
			$ctx->need( 'animations' );
			$anim   = $advanced['animation'];
			$attrs .= ' data-avb-animation="' . esc_attr( (string) $anim['type'] ) . '" style="--avb-anim-duration:' . (int) $anim['duration'] . 'ms;--avb-anim-delay:' . (int) $anim['delay'] . 'ms"';
		}
		if ( ! empty( $advanced['click']['action'] ) ) {
			$ctx->need( 'interactions' );
			$attrs .= ' data-avb-click="' . esc_attr( (string) $advanced['click']['action'] ) . '" data-avb-target="' . esc_attr( (string) $advanced['click']['target'] ) . '"';
		}
		$attrs .= $widget->wrapper_attrs( $props );
		$tag    = $widget->wrapper_tag( $props );
		return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
	}
}
