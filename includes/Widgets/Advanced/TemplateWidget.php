<?php
/**
 * Advanced widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Advanced;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
/**
 * Reusable component / saved section reference. Renders the referenced
 * template document inline (with recursion protection).
 */
final class TemplateWidget extends Widget {
	public function type(): string {
		return 'template';
	}
	public function title(): string {
		return __( 'Component', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'bookmark';
	}
	public function category(): string {
		return 'advanced';
	}
	public function keywords(): array {
		return array( 'global', 'reusable', 'symbol', 'saved', 'section' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'templateId', 'type' => 'template', 'label' => __( 'Component', 'advercio-visual-builder' ), 'default' => 0, 'templateTypes' => array( 'component', 'section' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$id = (int) ( $props['templateId'] ?? 0 );
		if ( ! $id || in_array( $id, $ctx->stack, true ) || count( $ctx->stack ) > 8 ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Select a component', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$post = get_post( $id );
		if ( ! $post || \Advercio\VisualBuilder\Core\PostTypes::TEMPLATE !== $post->post_type || ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) ) {
			return '';
		}
		$doc = \Advercio\VisualBuilder\Document\Repository::load( $id );
		if ( ! $doc ) {
			return '';
		}
		$ctx->stack[]     = $id;
		$owner            = $ctx->document_id;
		$ctx->document_id = $id;
		$html             = $ctx->renderer->render_elements( (array) $doc['elements'], $ctx );
		$ctx->document_id = $owner;
		array_pop( $ctx->stack );
		$ctx->documents[ $id ] = $doc;
		return $html;
	}
}
