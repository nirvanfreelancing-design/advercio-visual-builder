<?php
/**
 * Element visibility conditions evaluated at render time.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Evaluates element-level display conditions.
 */
final class Conditions {

	/**
	 * Whether an element with these conditions is visible for the current request.
	 *
	 * @param array<string, mixed> $c Conditions.
	 */
	public static function visible( array $c ): bool {
		if ( ! $c ) {
			return true;
		}
		$logged_in = is_user_logged_in();
		if ( 'in' === ( $c['login'] ?? '' ) && ! $logged_in ) {
			return false;
		}
		if ( 'out' === ( $c['login'] ?? '' ) && $logged_in ) {
			return false;
		}
		if ( ! empty( $c['roles'] ) ) {
			$user = wp_get_current_user();
			if ( ! $user->exists() || ! array_intersect( (array) $c['roles'], (array) $user->roles ) ) {
				return false;
			}
		}
		$now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- compared with local site dates.
		if ( ! empty( $c['from'] ) && $now < strtotime( (string) $c['from'] ) ) {
			return false;
		}
		if ( ! empty( $c['to'] ) && $now > strtotime( (string) $c['to'] ) ) {
			return false;
		}
		return true;
	}
}
