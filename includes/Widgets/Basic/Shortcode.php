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
 * Shortcode widget (WordPress compatibility).
 */
final class Shortcode extends Widget {
	public function type(): string {
		return 'shortcode';
	}
	public function title(): string {
		return __( 'Shortcode', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'bolt';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'shortcode', 'type' => 'text', 'label' => __( 'Shortcode', 'advercio-visual-builder' ), 'default' => '', 'placeholder' => '[gallery ids="1,2,3"]' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$code = (string) ( $props['shortcode'] ?? '' );
		if ( '' === $code ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Enter a shortcode', 'advercio-visual-builder' ) . '</div>' : '';
		}
		return do_shortcode( $code );
	}
}
