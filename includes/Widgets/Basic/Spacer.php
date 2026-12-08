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
 * Spacer widget.
 */
final class Spacer extends Widget {
	public function type(): string {
		return 'spacer';
	}
	public function title(): string {
		return __( 'Spacer', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'arrow-down';
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			self::css_control( 'space', __( 'Space', 'advercio-visual-builder' ), 'length', '', 'height', 'length', 'spacer' ),
		);
	}
	public function default_style(): array {
		return array( 'desktop' => array( 'space' => '40px' ) );
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		return '<span class="avb-spacer-inner" aria-hidden="true"></span>';
	}
}
