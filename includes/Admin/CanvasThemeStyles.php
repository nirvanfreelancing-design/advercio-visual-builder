<?php
/**
 * The theme's global styles (theme.json) inside the editor canvas.
 *
 * The canvas renders in the admin document, not in an iframe, so the theme's
 * styles cannot simply be loaded: they would restyle the editor UI. Instead the
 * global stylesheet is wrapped in `@scope (.avb-canvas-viewport)` and its
 * document-level selectors (`:root`, `html`, `body`) are pointed at the scope
 * root. Browsers without `@scope` ignore the block, which leaves the canvas as
 * it was before. A classic theme's style.css is not loaded.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Scoped theme styles for the canvas.
 */
final class CanvasThemeStyles {

	public const SCOPE = '.avb-canvas-viewport';

	/**
	 * Enqueue on the editor screen (called from Admin::enqueue_editor()).
	 */
	public static function enqueue(): void {
		/**
		 * Whether the editor canvas loads the theme's global styles (theme.json).
		 *
		 * @param bool $load Default true.
		 */
		if ( ! apply_filters( 'avb/editor/theme_styles', true ) ) {
			return;
		}
		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'avb-editor', $css );
		}
		// The theme's web fonts (theme.json fontFace); core prints them only on the frontend.
		if ( function_exists( 'wp_print_font_faces' ) && ! has_action( 'admin_print_styles', 'wp_print_font_faces' ) ) {
			add_action( 'admin_print_styles', 'wp_print_font_faces', 50 );
		}
	}

	/**
	 * The scoped stylesheet, or '' when there is nothing to load.
	 */
	public static function css(): string {
		if ( ! function_exists( 'wp_get_global_stylesheet' ) ) {
			return '';
		}
		return self::scope( (string) wp_get_global_stylesheet() );
	}

	/**
	 * Wrap a stylesheet in @scope and point document-level selectors at the scope root.
	 *
	 * @param string $css Stylesheet.
	 */
	public static function scope( string $css ): string {
		$css = trim( $css );
		if ( '' === $css ) {
			return '';
		}
		// `</style` would end the inline <style> element.
		$css = str_ireplace( '</style', '<\/style', $css );
		// Type selectors only: preceded by the start, a combinator, `,`, `(`, `{` or `}`,
		// and followed by something that can follow a selector. Property values such as
		// var(--wp--preset--font-family--body) do not match.
		$css = (string) preg_replace( '/(^|[\s,{}(>+~])(?::root|html|body)(?=[\s,{:.\[)>+~#])/i', '$1:scope', $css );
		return '@scope (' . self::SCOPE . ') {' . $css . '}';
	}
}
