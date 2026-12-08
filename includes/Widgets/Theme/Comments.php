<?php
/**
 * Theme Builder widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Theme;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
/**
 * Comments area (uses the active theme's comments template).
 */
final class Comments extends Widget {
	public function type(): string {
		return 'comments';
	}
	public function title(): string {
		return __( 'Comments', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'quote';
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		if ( $ctx->is_preview() ) {
			return '<div class="avb-placeholder">' . esc_html__( 'Comments appear here on the live site.', 'advercio-visual-builder' ) . '</div>';
		}
		if ( ! is_singular() || ( ! comments_open() && ! get_comments_number() ) ) {
			return '';
		}
		ob_start();
		comments_template();
		return (string) ob_get_clean();
	}
}
