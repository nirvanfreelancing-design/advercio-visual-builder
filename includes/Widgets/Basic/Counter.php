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
 * Animated counter.
 */
final class Counter extends Widget {
	public function type(): string {
		return 'counter';
	}
	public function title(): string {
		return __( 'Counter', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'trending';
	}
	public function keywords(): array {
		return array( 'number', 'stat', 'statistic' );
	}
	public function scripts(): array {
		return array( 'counter' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'start', 'type' => 'number', 'label' => __( 'Start', 'advercio-visual-builder' ), 'default' => 0 ),
			array( 'key' => 'end', 'type' => 'number', 'label' => __( 'End', 'advercio-visual-builder' ), 'default' => 100 ),
			array( 'key' => 'prefix', 'type' => 'text', 'label' => __( 'Prefix', 'advercio-visual-builder' ), 'default' => '' ),
			array( 'key' => 'suffix', 'type' => 'text', 'label' => __( 'Suffix', 'advercio-visual-builder' ), 'default' => '+' ),
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Label', 'advercio-visual-builder' ), 'default' => __( 'Happy readers', 'advercio-visual-builder' ) ),
			array( 'key' => 'duration', 'type' => 'number', 'label' => __( 'Duration (ms)', 'advercio-visual-builder' ), 'default' => 1500, 'min' => 0, 'max' => 10000 ),
			self::align_control(),
			self::css_control( 'numberSize', __( 'Number size', 'advercio-visual-builder' ), 'length', '.avb-counter-number', 'font-size', 'length', 'counter' ),
			self::css_control( 'numberColor', __( 'Number color', 'advercio-visual-builder' ), 'color', '.avb-counter-number', 'color', 'color', 'counter' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$end = (float) ( $props['end'] ?? 0 );
		return '<div class="avb-counter-number"><span>' . esc_html( (string) ( $props['prefix'] ?? '' ) ) . '</span><span class="avb-counter-value" data-start="' . esc_attr( (string) (float) ( $props['start'] ?? 0 ) ) . '" data-end="' . esc_attr( (string) $end ) . '" data-duration="' . (int) ( $props['duration'] ?? 1500 ) . '">' . esc_html( number_format_i18n( $end ) ) . '</span><span>' . esc_html( (string) ( $props['suffix'] ?? '' ) ) . '</span></div><div class="avb-counter-label">' . esc_html( (string) ( $props['label'] ?? '' ) ) . '</div>';
	}
}
