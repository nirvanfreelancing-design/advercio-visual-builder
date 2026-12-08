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
 * Pagination for archive/search templates (main query).
 */
final class Pagination extends Widget {
	public function type(): string {
		return 'pagination';
	}
	public function title(): string {
		return __( 'Pagination', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'chevron-right';
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		if ( $ctx->is_preview() ) {
			return '<nav class="avb-pagination"><span class="page-numbers current">1</span><a class="page-numbers" href="#">2</a><a class="page-numbers" href="#">3</a></nav>';
		}
		$links = paginate_links( array( 'type' => 'plain', 'prev_text' => __( 'Previous', 'advercio-visual-builder' ), 'next_text' => __( 'Next', 'advercio-visual-builder' ) ) );
		return $links ? '<nav class="avb-pagination" aria-label="' . esc_attr__( 'Pagination', 'advercio-visual-builder' ) . '">' . $links . '</nav>' : '';
	}
}
