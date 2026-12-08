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
 * Accessible tabs (WAI-ARIA tabs pattern).
 */
class Tabs extends Widget {
	public function type(): string {
		return 'tabs';
	}
	public function title(): string {
		return __( 'Tabs', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'menu';
	}
	public function category(): string {
		return 'advanced';
	}
	public function scripts(): array {
		return array( 'tabs' );
	}
	public function controls(): array {
		return array(
			array(
				'key'        => 'items',
				'type'       => 'repeater',
				'label'      => __( 'Tabs', 'advercio-visual-builder' ),
				'titleField' => 'title',
				'fields'     => array(
					array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => __( 'Tab', 'advercio-visual-builder' ) ),
					array( 'key' => 'content', 'type' => 'richtext', 'label' => __( 'Content', 'advercio-visual-builder' ), 'default' => '' ),
				),
				'default'    => array(
					array( '_id' => 't1', 'title' => __( 'Overview', 'advercio-visual-builder' ), 'content' => '<p>' . __( 'Tab one content.', 'advercio-visual-builder' ) . '</p>' ),
					array( '_id' => 't2', 'title' => __( 'Details', 'advercio-visual-builder' ), 'content' => '<p>' . __( 'Tab two content.', 'advercio-visual-builder' ) . '</p>' ),
				),
			),
			array( 'key' => 'orientation', 'type' => 'select', 'label' => __( 'Orientation', 'advercio-visual-builder' ), 'default' => 'horizontal', 'options' => array( 'horizontal' => __( 'Horizontal', 'advercio-visual-builder' ), 'vertical' => __( 'Vertical', 'advercio-visual-builder' ) ) ),
			self::css_control( 'activeColor', __( 'Active color', 'advercio-visual-builder' ), 'color', '[role=tab][aria-selected=true]', 'color', 'color', 'tabs' ),
			self::css_control( 'activeBorder', __( 'Active indicator', 'advercio-visual-builder' ), 'color', '[role=tab][aria-selected=true]', 'border-color', 'color', 'tabs' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$base  = 'avb-tabs-' . $element['id'];
		$list  = '';
		$panes = '';
		foreach ( array_values( (array) ( $props['items'] ?? array() ) ) as $i => $item ) {
			$tid    = $base . '-t' . $i;
			$pid    = $base . '-p' . $i;
			$sel    = 0 === $i;
			$list  .= '<button type="button" role="tab" id="' . esc_attr( $tid ) . '" aria-controls="' . esc_attr( $pid ) . '" aria-selected="' . ( $sel ? 'true' : 'false' ) . '" tabindex="' . ( $sel ? '0' : '-1' ) . '">' . esc_html( (string) ( $item['title'] ?? '' ) ) . '</button>';
			$panes .= '<div role="tabpanel" id="' . esc_attr( $pid ) . '" aria-labelledby="' . esc_attr( $tid ) . '" tabindex="0"' . ( $sel ? '' : ' hidden' ) . '>' . wp_kses_post( (string) ( $item['content'] ?? '' ) ) . '</div>';
		}
		$vertical = 'vertical' === ( $props['orientation'] ?? '' );
		return '<div class="avb-tabs' . ( $vertical ? ' avb-tabs--vertical' : '' ) . '"><div role="tablist" aria-orientation="' . ( $vertical ? 'vertical' : 'horizontal' ) . '">' . $list . '</div>' . $panes . '</div>';
	}
}
