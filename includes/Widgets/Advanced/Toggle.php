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
 * Toggle: accordion whose items open independently.
 */
final class Toggle extends Accordion {
	public function type(): string {
		return 'toggle';
	}
	public function title(): string {
		return __( 'Toggle', 'advercio-visual-builder' );
	}
	protected function multiple_default(): bool {
		return true;
	}
}
