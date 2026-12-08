<?php
/**
 * Built-in widget CSS that depends on the responsive breakpoints.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Style;

defined( 'ABSPATH' ) || exit;

/**
 * The build moves frontend.css's `@media (max-width: 1024|767|480px)` blocks
 * (news grids, form fields, menu collapse, CTA) into assets/frontend-responsive.css.
 * This class rewrites those widths to the site's configured breakpoints, so the
 * built-in widget rules switch at the same widths as element styles.
 */
final class WidgetCss {

	/**
	 * Cached file contents.
	 *
	 * @var string|null
	 */
	private static $source = null;

	/**
	 * Source widths in frontend.css mapped to the breakpoint they stand for.
	 * 480 is a "small phone" step below mobile, kept at 480 unless mobile is narrower.
	 *
	 * @param array{laptop:int,tablet:int,mobile:int} $bps Breakpoints.
	 * @return array<int, int>
	 */
	public static function width_map( array $bps ): array {
		return array(
			1024 => (int) $bps['tablet'],
			767  => (int) $bps['mobile'],
			480  => max( 240, min( 480, (int) $bps['mobile'] - 1 ) ),
		);
	}

	/**
	 * Rewrite the built responsive rules for the given breakpoints.
	 *
	 * @param string                                  $css Built rules.
	 * @param array{laptop:int,tablet:int,mobile:int} $bps Breakpoints.
	 */
	public static function rewrite( string $css, array $bps ): string {
		$map = self::width_map( $bps );
		return (string) preg_replace_callback(
			'/@media\s*\(\s*max-width\s*:\s*(\d+)px\s*\)/',
			static function ( array $m ) use ( $map ): string {
				$width = (int) $m[1];
				return '@media (max-width:' . ( $map[ $width ] ?? $width ) . 'px)';
			},
			$css
		);
	}

	/**
	 * Responsive widget CSS for the site's configured breakpoints.
	 */
	public static function responsive(): string {
		if ( null === self::$source ) {
			$file         = AVB_DIR . 'assets/frontend-responsive.css';
			self::$source = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
		return self::rewrite( self::$source, Breakpoints::get() );
	}
}
