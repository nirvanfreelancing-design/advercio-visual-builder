<?php
/**
 * Basic widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Basic;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
 * Custom HTML. Users without `unfiltered_html` are limited to post-safe HTML.
 */
final class Html extends Widget {
	public function type(): string {
		return 'html';
	}
	public function title(): string {
		return __( 'HTML', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'bolt';
	}
	public function category(): string {
		return 'advanced';
	}
	public function keywords(): array {
		return array( 'code', 'embed', 'custom' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'html', 'type' => 'html', 'label' => __( 'HTML code', 'advercio-visual-builder' ), 'default' => '', 'help' => __( 'Scripts are only kept for users allowed to post unfiltered HTML.', 'advercio-visual-builder' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$html = (string) ( $props['html'] ?? '' );
		if ( $ctx->is_preview() ) {
			return '' === $html ? '<div class="avb-placeholder">' . esc_html__( 'Custom HTML', 'advercio-visual-builder' ) . '</div>' : wp_kses_post( $html );
		}
		// Already filtered at save time according to the author capabilities.
		return $html;
	}
}
