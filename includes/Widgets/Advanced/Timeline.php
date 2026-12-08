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
 * Vertical timeline.
 */
final class Timeline extends Widget {
	public function type(): string {
		return 'timeline';
	}
	public function title(): string {
		return __( 'Timeline', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'clock';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array(
				'key'        => 'items',
				'type'       => 'repeater',
				'label'      => __( 'Events', 'advercio-visual-builder' ),
				'titleField' => 'title',
				'fields'     => array(
					array( 'key' => 'date', 'type' => 'text', 'label' => __( 'Date', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => '' ),
					array( 'key' => 'text', 'type' => 'textarea', 'label' => __( 'Description', 'advercio-visual-builder' ), 'default' => '' ),
				),
				'default'    => array(
					array( '_id' => 'e1', 'date' => '2024', 'title' => __( 'Founded', 'advercio-visual-builder' ), 'text' => __( 'Where it all began.', 'advercio-visual-builder' ) ),
					array( '_id' => 'e2', 'date' => '2025', 'title' => __( 'Expansion', 'advercio-visual-builder' ), 'text' => __( 'New bureaus in five cities.', 'advercio-visual-builder' ) ),
				),
			),
			self::css_control( 'lineColor', __( 'Line color', 'advercio-visual-builder' ), 'color', '.avb-timeline', '--avb-line', 'color', 'timeline' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$out = '<ol class="avb-timeline">';
		foreach ( (array) ( $props['items'] ?? array() ) as $item ) {
			$out .= '<li><span class="avb-timeline-date">' . esc_html( (string) ( $item['date'] ?? '' ) ) . '</span><h3>' . esc_html( (string) ( $item['title'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $item['text'] ?? '' ) ) . '</p></li>';
		}
		return $out . '</ol>';
	}
}
