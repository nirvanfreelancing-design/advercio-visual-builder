<?php
/**
 * Responsive breakpoints (desktop-first).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Style;

use Advercio\VisualBuilder\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Breakpoint definitions. Desktop is the base; every other device is a max-width range.
 */
final class Breakpoints {

	public const DEVICES = array( 'desktop', 'laptop', 'tablet', 'mobile' );

	public const DEFAULTS = array(
		'laptop' => 1366,
		'tablet' => 1024,
		'mobile' => 767,
	);

	/**
	 * Configured max-widths, sanitised and strictly descending.
	 *
	 * @param array<string, mixed>|null $raw Optional raw values (defaults to saved settings).
	 * @return array{laptop:int,tablet:int,mobile:int}
	 */
	public static function get( ?array $raw = null ): array {
		if ( null === $raw ) {
			$raw = Settings::get()['breakpoints'] ?? array();
		}
		$out  = self::DEFAULTS;
		$prev = PHP_INT_MAX;
		foreach ( array( 'laptop', 'tablet', 'mobile' ) as $device ) {
			$value = isset( $raw[ $device ] ) ? (int) $raw[ $device ] : self::DEFAULTS[ $device ];
			if ( $value < 240 || $value > 3000 || $value >= $prev ) {
				$value = min( self::DEFAULTS[ $device ], $prev - 1 );
			}
			$out[ $device ] = $value;
			$prev           = $value;
		}
		return $out;
	}

	/**
	 * Media/container query condition for "this device and narrower" (cascade).
	 *
	 * @param string             $device Device key.
	 * @param array<string, int> $bps    Breakpoints.
	 */
	public static function max_query( string $device, array $bps ): string {
		return '(max-width: ' . (int) $bps[ $device ] . 'px)';
	}

	/**
	 * Exact range for a device (used for visibility).
	 *
	 * @param string             $device Device key.
	 * @param array<string, int> $bps    Breakpoints.
	 */
	public static function range_query( string $device, array $bps ): string {
		switch ( $device ) {
			case 'desktop':
				return '(min-width: ' . ( $bps['laptop'] + 1 ) . 'px)';
			case 'laptop':
				return '(min-width: ' . ( $bps['tablet'] + 1 ) . 'px) and (max-width: ' . $bps['laptop'] . 'px)';
			case 'tablet':
				return '(min-width: ' . ( $bps['mobile'] + 1 ) . 'px) and (max-width: ' . $bps['tablet'] . 'px)';
			default:
				return '(max-width: ' . $bps['mobile'] . 'px)';
		}
	}
}
