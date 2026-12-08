<?php
/**
 * Built-in SVG icon set (24x24, stroke based). Icons are referenced by key only;
 * users can never inject raw SVG.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Icon library.
 */
final class Icons {

	/**
	 * Icon key => SVG inner markup.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'check'          => '<path d="M5 12l5 5L20 7"/>',
			'check-circle'   => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
			'x'              => '<path d="M6 6l12 12M18 6L6 18"/>',
			'plus'           => '<path d="M12 5v14M5 12h14"/>',
			'minus'          => '<path d="M5 12h14"/>',
			'arrow-right'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'arrow-left'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'arrow-up'       => '<path d="M12 19V5M6 11l6-6 6 6"/>',
			'arrow-down'     => '<path d="M12 5v14M6 13l6 6 6-6"/>',
			'chevron-right'  => '<path d="M9 6l6 6-6 6"/>',
			'chevron-down'   => '<path d="M6 9l6 6 6-6"/>',
			'star'           => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
			'heart'          => '<path d="M12 20s-7-4.4-9-8.6C1.6 8.2 3.6 5 6.8 5c2 0 3.3 1.1 4.2 2.4C11.9 6.1 13.2 5 15.2 5c3.2 0 5.2 3.2 3.8 6.4C19 15.6 12 20 12 20z"/>',
			'phone'          => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/>',
			'mail'           => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'map-pin'        => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'clock'          => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'calendar'       => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'user'           => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>',
			'search'         => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
			'menu'           => '<path d="M4 6h16M4 12h16M4 18h16"/>',
			'home'           => '<path d="M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z"/>',
			'play'           => '<path d="M7 4l13 8-13 8z"/>',
			'quote'          => '<path d="M7 7h4v4c0 3-1.5 5-4 6M15 7h4v4c0 3-1.5 5-4 6"/>',
			'bolt'           => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
			'globe'          => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
			'shield'         => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
			'trending'       => '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>',
			'fire'           => '<path d="M12 21c-4 0-7-3-7-7 0-3 2-5 3-7 1 2 2 3 3 3 0-3 1-5 3-7 1 3 5 6 5 11 0 4-3 7-7 7z"/>',
			'bookmark'       => '<path d="M6 3h12v18l-6-4-6 4z"/>',
			'camera'         => '<path d="M4 7h3l2-3h6l2 3h3a1 1 0 011 1v11a1 1 0 01-1 1H4a1 1 0 01-1-1V8a1 1 0 011-1z"/><circle cx="12" cy="13" r="4"/>',
			'video'          => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3z"/>',
			'megaphone'      => '<path d="M3 10v4h4l8 5V5L7 10z"/><path d="M19 9a4 4 0 010 6"/>',
			'facebook'       => '<path d="M14 8h3V4h-3a4 4 0 00-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>',
			'x-twitter'      => '<path d="M4 4l16 16M20 4L4 20"/>',
			'instagram'      => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>',
			'youtube'        => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>',
			'linkedin'       => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 014 0v4M12 10v7"/>',
			'whatsapp'       => '<path d="M4 20l1.5-4A8 8 0 1112 20a8 8 0 01-4-1z"/><path d="M9 9c0 3 3 6 6 6"/>',
			'telegram'       => '<path d="M21 4L3 11l6 2 2 6 3-4 5 4z"/>',
			'rss'            => '<path d="M5 19h.01M5 12a7 7 0 017 7M5 5a14 14 0 0114 14"/>',
		);
	}

	/**
	 * Whether an icon exists.
	 *
	 * @param string $key Icon key.
	 */
	public static function exists( string $key ): bool {
		return isset( self::all()[ $key ] );
	}

	/**
	 * Render an icon as an accessible SVG.
	 *
	 * @param string $key   Icon key.
	 * @param string $label Accessible label; empty means decorative.
	 */
	public static function svg( string $key, string $label = '' ): string {
		$icons = self::all();
		if ( ! isset( $icons[ $key ] ) ) {
			return '';
		}
		$a11y = '' === $label ? 'aria-hidden="true" focusable="false"' : 'role="img" aria-label="' . esc_attr( $label ) . '"';
		return '<svg class="avb-icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" ' . $a11y . '>' . $icons[ $key ] . '</svg>';
	}
}
