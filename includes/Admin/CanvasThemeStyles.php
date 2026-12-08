<?php
/**
 * The theme's global styles (theme.json) inside the editor canvas.
 *
 * The canvas renders in the admin document, not in an iframe, so the theme's
 * styles cannot simply be loaded: they would restyle the editor UI. Instead the
 * global stylesheet (theme.json) and, for classic themes, the theme's style.css
 * (parent first, then child) are wrapped in `@scope (.avb-canvas-viewport)`, and
 * their document-level selectors (`:root`, `html`, `body`) are pointed at the
 * scope root. Editor-only controls inside the canvas are excluded with
 * `@scope … to (…)`. Rules that may not appear inside `@scope` (`@font-face`,
 * `@keyframes`, `@property`) are moved before it; `@import` and `@charset` are
 * dropped, and relative `url()`s are made absolute. Browsers without `@scope`
 * ignore the block, which leaves the canvas without theme styles.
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

	/** Editor-only UI inside the canvas, kept out of the theme's reach. */
	public const SCOPE_LIMIT = '.avb-canvas-empty, .avb-empty-container, .avb-placeholder, .avb-loading-preview, .avb-inline-toolbar';

	/** Largest theme stylesheet read, in bytes. */
	private const MAX_BYTES = 1048576;

	/**
	 * Enqueue on the editor screen (called from Admin::enqueue_editor()).
	 */
	public static function enqueue(): void {
		/**
		 * Whether the editor canvas loads the theme's styles (theme.json, and style.css for classic themes).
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
		$parts = array();
		if ( function_exists( 'wp_get_global_stylesheet' ) ) {
			$parts[] = (string) wp_get_global_stylesheet();
		}
		if ( function_exists( 'wp_is_block_theme' ) && ! wp_is_block_theme() ) {
			$themes = array( get_template_directory() => get_template_directory_uri() );
			$themes[ get_stylesheet_directory() ] = get_stylesheet_directory_uri();
			foreach ( $themes as $dir => $uri ) {
				$file = $dir . '/style.css';
				if ( is_readable( $file ) && filesize( $file ) <= self::MAX_BYTES ) {
					$parts[] = self::absolute_urls( (string) file_get_contents( $file ), trailingslashit( $uri ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				}
			}
		}
		return self::scope( implode( "\n", $parts ) );
	}

	/**
	 * Make relative url() references absolute, relative to the stylesheet's folder.
	 *
	 * @param string $css  Stylesheet.
	 * @param string $base Folder URL, with a trailing slash.
	 */
	public static function absolute_urls( string $css, string $base ): string {
		return (string) preg_replace_callback(
			'/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i',
			static function ( array $m ) use ( $base ): string {
				$url = trim( $m[2] );
				if ( preg_match( '#^(?:[a-z][a-z0-9+.-]*:|//|/|\#)#i', $url ) ) {
					return $m[0];
				}
				return 'url(' . $m[1] . $base . $url . $m[1] . ')';
			},
			$css
		);
	}

	/**
	 * Wrap a stylesheet in @scope and point document-level selectors at the scope root.
	 *
	 * @param string $css Stylesheet.
	 */
	public static function scope( string $css ): string {
		// `</style` would end the inline <style> element.
		$css                   = str_ireplace( '</style', '<\/style', $css );
		list( $hoisted, $css ) = self::split( $css );
		$css                   = trim( $css );
		if ( '' === $css ) {
			return $hoisted;
		}
		// Type selectors only: preceded by the start, a combinator, `,`, `(`, `{` or `}`,
		// and followed by something that can follow a selector. Property values such as
		// var(--wp--preset--font-family--body) do not match.
		$css = (string) preg_replace( '/(^|[\s,{}(>+~])(?::root|html|body)(?=[\s,{:.\[)>+~#])/i', '$1:scope', $css );
		return $hoisted . '@scope (' . self::SCOPE . ') to (' . self::SCOPE_LIMIT . ') {' . $css . '}';
	}

	/**
	 * Separate the top-level rules that may not appear inside @scope.
	 *
	 * @param string $css Stylesheet.
	 * @return array{0: string, 1: string} Rules to place before @scope, and the rest.
	 */
	private static function split( string $css ): array {
		$css     = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
		$hoisted = '';
		$rest    = '';
		$len     = strlen( $css );
		$i       = 0;
		while ( $i < $len ) {
			$end = self::rule_end( $css, $i );
			$rule = substr( $css, $i, $end - $i );
			$i    = $end;
			$head = strtolower( ltrim( $rule ) );
			if ( 0 === strpos( $head, '@import' ) || 0 === strpos( $head, '@charset' ) ) {
				continue; // Imported sheets cannot be scoped.
			}
			if ( preg_match( '/^@(?:font-face|(?:-[a-z]+-)?keyframes|property)\b/', $head ) ) {
				$hoisted .= trim( $rule ) . "\n";
			} else {
				$rest .= $rule;
			}
		}
		return array( $hoisted, $rest );
	}

	/**
	 * End offset of the top-level rule (or statement) starting at $i.
	 *
	 * @param string $css Stylesheet without comments.
	 * @param int    $i   Start offset.
	 */
	private static function rule_end( string $css, int $i ): int {
		$len   = strlen( $css );
		$depth = 0;
		$quote = '';
		for ( ; $i < $len; $i++ ) {
			$c = $css[ $i ];
			if ( '' !== $quote ) {
				if ( '\\' === $c ) {
					++$i;
				} elseif ( $c === $quote ) {
					$quote = '';
				}
				continue;
			}
			if ( '"' === $c || "'" === $c ) {
				$quote = $c;
			} elseif ( '{' === $c ) {
				++$depth;
			} elseif ( '}' === $c ) {
				--$depth;
				if ( $depth <= 0 ) {
					return $i + 1;
				}
			} elseif ( ';' === $c && 0 === $depth ) {
				return $i + 1;
			}
		}
		return $len;
	}
}
