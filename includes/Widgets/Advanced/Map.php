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
 * Map (Google Maps embed). By default nothing is requested from Google until the
 * visitor clicks "Load map" (click-to-load consent); without JavaScript the
 * placeholder links to the map instead.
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
	public function scripts(): array {
		return array( 'map' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'consent', 'type' => 'toggle', 'label' => __( 'Ask before loading Google Maps', 'advercio-visual-builder' ), 'default' => true ),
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
		/**
		 * Whether the map waits for a click before contacting Google. A consent
		 * manager can return false once the visitor has agreed to Google Maps.
		 *
		 * @param bool                 $require Widget setting.
		 * @param array<string, mixed> $props   Widget props.
		 */
		$require = (bool) apply_filters( 'avb/map/require_consent', ! empty( $props['consent'] ), $props );
		if ( ! $require ) {
			return '<iframe class="avb-map-frame" src="' . esc_url( $src ) . '" title="' . esc_attr( $title ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
		}
		$link = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address );
		return '<div class="avb-map-consent" data-embed="' . esc_url( $src ) . '" data-title="' . esc_attr( $title ) . '">'
			. '<p class="avb-map-note">' . esc_html__( 'This map is provided by Google. Loading it sends your IP address and other data to Google, which may set cookies.', 'advercio-visual-builder' ) . '</p>'
			. '<button type="button" class="avb-map-load avb-button">' . esc_html__( 'Load map', 'advercio-visual-builder' ) . '</button> '
			. '<a class="avb-map-link" href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $address ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens Google Maps in a new tab)', 'advercio-visual-builder' ) . '</span></a>'
			. '</div>';
	}
}
