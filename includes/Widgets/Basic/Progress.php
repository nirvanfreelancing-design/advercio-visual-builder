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
 * Progress bar.
 */
final class Progress extends Widget {
	public function type(): string {
		return 'progress';
	}
	public function title(): string {
		return __( 'Progress Bar', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'minus';
	}
	public function keywords(): array {
		return array( 'skill', 'bar', 'percent' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Label', 'advercio-visual-builder' ), 'default' => __( 'Progress', 'advercio-visual-builder' ) ),
			array( 'key' => 'value', 'type' => 'number', 'label' => __( 'Percentage', 'advercio-visual-builder' ), 'default' => 70, 'min' => 0, 'max' => 100 ),
			array( 'key' => 'showValue', 'type' => 'toggle', 'label' => __( 'Show percentage', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'barColor', __( 'Bar color', 'advercio-visual-builder' ), 'color', '.avb-progress-fill', 'background-color', 'color', 'bar' ),
			self::css_control( 'trackColor', __( 'Track color', 'advercio-visual-builder' ), 'color', '.avb-progress-track', 'background-color', 'color', 'bar' ),
			self::css_control( 'barHeight', __( 'Height', 'advercio-visual-builder' ), 'length', '.avb-progress-track', 'height', 'length', 'bar' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$value = max( 0, min( 100, (int) ( $props['value'] ?? 0 ) ) );
		$label = (string) ( $props['label'] ?? '' );
		return '<div class="avb-progress-head"><span>' . esc_html( $label ) . '</span>' . ( ! empty( $props['showValue'] ) ? '<span>' . $value . '%</span>' : '' ) . '</div><div class="avb-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $value . '" aria-label="' . esc_attr( $label ) . '"><div class="avb-progress-fill" style="width:' . $value . '%"></div></div>';
	}
}
