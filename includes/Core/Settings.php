<?php
/**
 * Plugin-wide settings (global design tokens, breakpoints, options).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Core;

use Advercio\VisualBuilder\Style\Breakpoints;
use Advercio\VisualBuilder\Style\Properties;

defined( 'ABSPATH' ) || exit;

/**
 * Settings storage and sanitisation.
 */
final class Settings {

	public const OPTION = 'avb_settings';

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'breakpoints' => Breakpoints::DEFAULTS,
			'boxedWidth'  => '1200px',
			'colors'      => array(
				array( 'slug' => 'primary', 'name' => 'Primary', 'value' => '#1d4ed8' ),
				array( 'slug' => 'secondary', 'name' => 'Secondary', 'value' => '#0f172a' ),
				array( 'slug' => 'accent', 'name' => 'Accent', 'value' => '#dc2626' ),
				array( 'slug' => 'text', 'name' => 'Text', 'value' => '#1f2937' ),
				array( 'slug' => 'muted', 'name' => 'Muted', 'value' => '#6b7280' ),
				array( 'slug' => 'surface', 'name' => 'Surface', 'value' => '#f8fafc' ),
			),
			'fonts'       => array(
				array( 'slug' => 'heading', 'name' => 'Heading', 'family' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Noto Sans Devanagari", sans-serif', 'weight' => '700', 'size' => '', 'lineHeight' => '1.2' ),
				array( 'slug' => 'body', 'name' => 'Body', 'family' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Noto Sans Devanagari", sans-serif', 'weight' => '400', 'size' => '16px', 'lineHeight' => '1.6' ),
			),
			'button'      => array(
				'background' => 'var(--avb-color-primary)',
				'color'      => '#ffffff',
				'radius'     => '6px',
				'padding'    => '12px 24px',
			),
			'loadFrontendCssGlobally' => false,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitise a settings payload.
	 *
	 * @param mixed $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$def = self::defaults();
		$out = array();

		$out['breakpoints'] = Breakpoints::get( is_array( $raw['breakpoints'] ?? null ) ? $raw['breakpoints'] : array() );
		$out['boxedWidth']  = Properties::validate( $raw['boxedWidth'] ?? '', 'length' ) ?? $def['boxedWidth'];

		$out['colors'] = array();
		foreach ( array_slice( is_array( $raw['colors'] ?? null ) ? $raw['colors'] : $def['colors'], 0, 40 ) as $color ) {
			$slug  = sanitize_key( $color['slug'] ?? '' );
			$value = Properties::validate( $color['value'] ?? '', 'color' );
			if ( '' === $slug || null === $value || false !== strpos( $value, 'var(' ) ) {
				continue;
			}
			$out['colors'][ $slug ] = array(
				'slug'  => $slug,
				'name'  => sanitize_text_field( $color['name'] ?? $slug ),
				'value' => $value,
			);
		}
		$out['colors'] = array_values( $out['colors'] );

		$out['fonts'] = array();
		foreach ( array_slice( is_array( $raw['fonts'] ?? null ) ? $raw['fonts'] : $def['fonts'], 0, 20 ) as $font ) {
			$slug = sanitize_key( $font['slug'] ?? '' );
			if ( '' === $slug ) {
				continue;
			}
			$out['fonts'][ $slug ] = array(
				'slug'       => $slug,
				'name'       => sanitize_text_field( $font['name'] ?? $slug ),
				'family'     => Properties::validate( $font['family'] ?? '', 'font' ) ?? '',
				'weight'     => Properties::validate( (string) ( $font['weight'] ?? '' ), 'enum', Properties::all()['fontWeight'][2] ?? array() ) ?? '',
				'size'       => Properties::validate( $font['size'] ?? '', 'length' ) ?? '',
				'lineHeight' => Properties::validate( (string) ( $font['lineHeight'] ?? '' ), 'length' ) ?? '',
			);
		}
		$out['fonts'] = array_values( $out['fonts'] );

		$button        = is_array( $raw['button'] ?? null ) ? $raw['button'] : array();
		$out['button'] = array(
			'background' => Properties::validate( $button['background'] ?? '', 'color' ) ?? $def['button']['background'],
			'color'      => Properties::validate( $button['color'] ?? '', 'color' ) ?? $def['button']['color'],
			'radius'     => Properties::validate( $button['radius'] ?? '', 'spacing' ) ?? $def['button']['radius'],
			'padding'    => Properties::validate( $button['padding'] ?? '', 'spacing' ) ?? $def['button']['padding'],
		);
		$out['loadFrontendCssGlobally'] = ! empty( $raw['loadFrontendCssGlobally'] );
		return $out;
	}

	/**
	 * Persist settings.
	 *
	 * @param mixed $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function update( $raw ): array {
		$clean = self::sanitize( $raw );
		update_option( self::OPTION, $clean, true );
		return $clean;
	}

	/**
	 * CSS custom properties for global design tokens.
	 */
	public static function tokens_css(): string {
		$s     = self::get();
		$decls = array( '--avb-boxed-width:' . $s['boxedWidth'] );
		foreach ( $s['colors'] as $c ) {
			$decls[] = '--avb-color-' . sanitize_key( $c['slug'] ) . ':' . $c['value'];
		}
		foreach ( $s['fonts'] as $f ) {
			$slug = sanitize_key( $f['slug'] );
			foreach ( array( 'family', 'weight', 'size', 'lineHeight' ) as $k ) {
				if ( '' !== ( $f[ $k ] ?? '' ) ) {
					$decls[] = '--avb-font-' . $slug . '-' . strtolower( preg_replace( '/([A-Z])/', '-$1', $k ) ?? $k ) . ':' . $f[ $k ];
				}
			}
		}
		$decls[] = '--avb-button-bg:' . $s['button']['background'];
		$decls[] = '--avb-button-color:' . $s['button']['color'];
		$decls[] = '--avb-button-radius:' . $s['button']['radius'];
		$decls[] = '--avb-button-padding:' . $s['button']['padding'];
		return ':root{' . implode( ';', $decls ) . '}';
	}
}
