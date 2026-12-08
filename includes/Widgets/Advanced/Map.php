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
 * Map (OpenStreetMap or Google Maps embed, loaded lazily).
 */
final class Map extends Widget {
	public function type(): string {
		return 'map';
	}
	public function title(): string {
		return __( 'Map', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'map-pin';
	}
	public function category(): string {
		return 'advanced';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'address', 'type' => 'text', 'label' => __( 'Location', 'advercio-visual-builder' ), 'default' => 'New Delhi, India' ),
			array( 'key' => 'zoom', 'type' => 'number', 'label' => __( 'Zoom', 'advercio-visual-builder' ), 'default' => 13, 'min' => 1, 'max' => 20 ),
			self::css_control( 'mapHeight', __( 'Height', 'advercio-visual-builder' ), 'length', 'iframe', 'height', 'length', 'map' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$address = (string) ( $props['address'] ?? '' );
		if ( '' === $address ) {
			return '';
		}
		$src = 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&t=m&z=' . (int) ( $props['zoom'] ?? 13 ) . '&output=embed&iwloc=near';
		/* translators: %s: location */
		$title = sprintf( __( 'Map of %s', 'advercio-visual-builder' ), $address );
		return '<iframe class="avb-map-frame" src="' . esc_url( $src ) . '" title="' . esc_attr( $title ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
	}
}
