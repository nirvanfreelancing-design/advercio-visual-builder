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
 * Countdown timer.
 */
final class Countdown extends Widget {
	public function type(): string {
		return 'countdown';
	}
	public function title(): string {
		return __( 'Countdown', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'clock';
	}
	public function category(): string {
		return 'advanced';
	}
	public function scripts(): array {
		return array( 'countdown' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'date', 'type' => 'date', 'label' => __( 'Due date', 'advercio-visual-builder' ), 'default' => gmdate( 'Y-m-d\TH:i', time() + 7 * DAY_IN_SECONDS ) ),
			array( 'key' => 'expiredText', 'type' => 'text', 'label' => __( 'Message after expiry', 'advercio-visual-builder' ), 'default' => __( 'The event has started!', 'advercio-visual-builder' ) ),
			self::css_control( 'boxBg', __( 'Box background', 'advercio-visual-builder' ), 'color', '.avb-countdown-unit', 'background-color', 'color', 'boxes' ),
			self::css_control( 'numberColor', __( 'Number color', 'advercio-visual-builder' ), 'color', '.avb-countdown-unit strong', 'color', 'color', 'boxes' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$date = (string) ( $props['date'] ?? '' );
		$ts   = '' !== $date ? (int) get_gmt_from_date( str_replace( 'T', ' ', $date ), 'U' ) : 0;
		$units = array(
			'days'    => __( 'Days', 'advercio-visual-builder' ),
			'hours'   => __( 'Hours', 'advercio-visual-builder' ),
			'minutes' => __( 'Minutes', 'advercio-visual-builder' ),
			'seconds' => __( 'Seconds', 'advercio-visual-builder' ),
		);
		$left  = max( 0, $ts - time() );
		$vals  = array( 'days' => intdiv( $left, 86400 ), 'hours' => intdiv( $left % 86400, 3600 ), 'minutes' => intdiv( $left % 3600, 60 ), 'seconds' => $left % 60 );
		$out   = '<div class="avb-countdown" data-due="' . esc_attr( (string) $ts ) . '" data-expired="' . esc_attr( (string) ( $props['expiredText'] ?? '' ) ) . '" role="timer">';
		foreach ( $units as $key => $label ) {
			$out .= '<div class="avb-countdown-unit"><strong data-unit="' . esc_attr( $key ) . '">' . (int) $vals[ $key ] . '</strong><span>' . esc_html( $label ) . '</span></div>';
		}
		return $out . '</div>';
	}
}
