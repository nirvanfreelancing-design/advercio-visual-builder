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
 * Divider widget.
 */
final class Divider extends Widget {
	public function type(): string {
		return 'divider';
	}
	public function title(): string {
		return __( 'Divider', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'minus';
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			self::css_control( 'lineStyle', __( 'Style', 'advercio-visual-builder' ), 'select', 'hr', 'border-top-style', 'enum', 'divider', array( 'solid', 'dashed', 'dotted', 'double' ) ),
			self::css_control( 'lineWeight', __( 'Weight', 'advercio-visual-builder' ), 'length', 'hr', 'border-top-width', 'length', 'divider' ),
			self::css_control( 'lineColor', __( 'Color', 'advercio-visual-builder' ), 'color', 'hr', 'border-top-color', 'color', 'divider' ),
			self::css_control( 'lineWidth', __( 'Width', 'advercio-visual-builder' ), 'length', 'hr', 'width', 'length', 'divider' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		return '<hr class="avb-divider-line">';
	}
}
