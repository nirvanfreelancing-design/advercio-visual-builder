<?php
/**
 * Whitelisted style properties and value validation.
 *
 * This table is the single source of truth for both the PHP compiler/sanitizer
 * and the TypeScript editor (exported through the editor bootstrap payload).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Style;

defined( 'ABSPATH' ) || exit;

/**
 * Style property definitions.
 */
final class Properties {

	/**
	 * Value-type validation patterns (PCRE and ECMAScript compatible, case-insensitive).
	 */
	public const PATTERNS = array(
		'length'     => '^(-?(\d+|\d*\.\d+)(px|em|rem|%|vw|vh|svh|dvh|vmin|vmax|ch|fr)?|auto|none|min-content|max-content|fit-content|calc\([0-9a-z%.+*\/ ()-]+\)|clamp\([0-9a-z%.,+*\/ ()-]+\)|min\([0-9a-z%.,+*\/ ()-]+\)|max\([0-9a-z%.,+*\/ ()-]+\)|var\(--avb-[a-z0-9-]+\))$',
		'color'      => '^(#[0-9a-f]{3,8}|rgba?\([0-9.,%\s\/]+\)|hsla?\([0-9.,%\sdeg\/]+\)|transparent|currentcolor|inherit|var\(--avb-[a-z0-9-]+\)|[a-z]{3,20})$',
		'number'     => '^-?(\d+|\d*\.\d+)$',
		'integer'    => '^-?\d{1,6}$',
		'gradient'   => '^(none|(repeating-)?(linear|radial|conic)-gradient\([0-9a-z#%.,()\s\/-]+\))$',
		'shadow'     => '^(none|(inset\s+)?[0-9a-z#%.,()\s-]+)$',
		'filter'     => '^(none|((blur|brightness|contrast|grayscale|hue-rotate|invert|opacity|saturate|sepia|drop-shadow)\([0-9a-z#%.,\s-]*\)\s*)+)$',
		'transform'  => '^(none|((translate|translateX|translateY|rotate|scale|scaleX|scaleY|skew|skewX|skewY|perspective)\([0-9a-z%.,\s-]*\)\s*)+)$',
		'transition' => '^(none|[a-z0-9\s,.()-]+)$',
		'font'       => '^([a-z0-9\s,\'"-]+|var\(--avb-[a-z0-9-]+\))$',
		'grid'       => '^(none|auto|[a-z0-9\s().,%\[\]-]+)$',
		'placement'  => '^(auto|span\s+\d{1,3}|-?\d{1,3}(\s*\/\s*(-?\d{1,3}|span\s+\d{1,3}))?)$',
		'ratio'      => '^(auto|\d{1,4}(\.\d+)?(\s*\/\s*\d{1,4}(\.\d+)?)?)$',
		'position'   => '^([a-z0-9%.\s-]+)$',
	);

	/**
	 * Wrapper style properties: key => [ css property, value type, enum values ].
	 *
	 * @return array<string, array{0:string,1:string,2?:array<int,string>}>
	 */
	public static function all(): array {
		static $props = null;
		if ( null !== $props ) {
			return $props;
		}
		$align   = array( 'flex-start', 'center', 'flex-end', 'stretch', 'baseline', 'start', 'end' );
		$justify = array( 'flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly', 'start', 'end', 'stretch' );
		$props   = array(
			// Layout.
			'display'             => array( 'display', 'enum', array( 'block', 'flex', 'grid', 'inline-block', 'inline-flex', 'none' ) ),
			'flexDirection'       => array( 'flex-direction', 'enum', array( 'row', 'row-reverse', 'column', 'column-reverse' ) ),
			'flexWrap'            => array( 'flex-wrap', 'enum', array( 'nowrap', 'wrap', 'wrap-reverse' ) ),
			'justifyContent'      => array( 'justify-content', 'enum', $justify ),
			'alignItems'          => array( 'align-items', 'enum', $align ),
			'alignContent'        => array( 'align-content', 'enum', $justify ),
			'gap'                 => array( 'gap', 'spacing' ),
			'rowGap'              => array( 'row-gap', 'length' ),
			'columnGap'           => array( 'column-gap', 'length' ),
			'gridTemplateColumns' => array( 'grid-template-columns', 'grid' ),
			'gridTemplateRows'    => array( 'grid-template-rows', 'grid' ),
			'gridAutoFlow'        => array( 'grid-auto-flow', 'enum', array( 'row', 'column', 'dense', 'row dense', 'column dense' ) ),
			'gridColumn'          => array( 'grid-column', 'placement' ),
			'gridRow'             => array( 'grid-row', 'placement' ),
			'alignSelf'           => array( 'align-self', 'enum', array_merge( array( 'auto' ), $align ) ),
			'justifySelf'         => array( 'justify-self', 'enum', array( 'auto', 'start', 'center', 'end', 'stretch' ) ),
			'order'               => array( 'order', 'integer' ),
			'flexGrow'            => array( 'flex-grow', 'number' ),
			'flexShrink'          => array( 'flex-shrink', 'number' ),
			'flexBasis'           => array( 'flex-basis', 'length' ),
			'overflow'            => array( 'overflow', 'enum', array( 'visible', 'hidden', 'auto', 'clip', 'scroll' ) ),
			// Size.
			'width'               => array( 'width', 'length' ),
			'minWidth'            => array( 'min-width', 'length' ),
			'maxWidth'            => array( 'max-width', 'length' ),
			'height'              => array( 'height', 'length' ),
			'minHeight'           => array( 'min-height', 'length' ),
			'maxHeight'           => array( 'max-height', 'length' ),
			'aspectRatio'         => array( 'aspect-ratio', 'ratio' ),
			// Spacing.
			'margin'              => array( 'margin', 'spacing' ),
			'padding'             => array( 'padding', 'spacing' ),
			// Position.
			'position'            => array( 'position', 'enum', array( 'static', 'relative', 'absolute', 'fixed', 'sticky' ) ),
			'top'                 => array( 'top', 'length' ),
			'right'               => array( 'right', 'length' ),
			'bottom'              => array( 'bottom', 'length' ),
			'left'                => array( 'left', 'length' ),
			'zIndex'              => array( 'z-index', 'integer' ),
			// Typography.
			'fontFamily'          => array( 'font-family', 'font' ),
			'fontSize'            => array( 'font-size', 'length' ),
			'fontWeight'          => array( 'font-weight', 'enum', array( '100', '200', '300', '400', '500', '600', '700', '800', '900', 'normal', 'bold' ) ),
			'lineHeight'          => array( 'line-height', 'length' ),
			'letterSpacing'       => array( 'letter-spacing', 'length' ),
			'textAlign'           => array( 'text-align', 'enum', array( 'left', 'center', 'right', 'justify', 'start', 'end' ) ),
			'textTransform'       => array( 'text-transform', 'enum', array( 'none', 'uppercase', 'lowercase', 'capitalize' ) ),
			'textDecoration'      => array( 'text-decoration', 'enum', array( 'none', 'underline', 'line-through', 'overline' ) ),
			'fontStyle'           => array( 'font-style', 'enum', array( 'normal', 'italic' ) ),
			'color'               => array( 'color', 'color' ),
			// Background.
			'backgroundColor'     => array( 'background-color', 'color' ),
			'backgroundImage'     => array( 'background-image', 'image' ),
			'backgroundSize'      => array( 'background-size', 'enum', array( 'auto', 'cover', 'contain', '100% 100%' ) ),
			'backgroundPosition'  => array( 'background-position', 'position' ),
			'backgroundRepeat'    => array( 'background-repeat', 'enum', array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ) ),
			'backgroundAttachment' => array( 'background-attachment', 'enum', array( 'scroll', 'fixed', 'local' ) ),
			// Border.
			'borderWidth'         => array( 'border-width', 'spacing' ),
			'borderStyle'         => array( 'border-style', 'enum', array( 'none', 'solid', 'dashed', 'dotted', 'double' ) ),
			'borderColor'         => array( 'border-color', 'color' ),
			'borderRadius'        => array( 'border-radius', 'spacing' ),
			'boxShadow'           => array( 'box-shadow', 'shadow' ),
			// Effects.
			'opacity'             => array( 'opacity', 'number' ),
			'filter'              => array( 'filter', 'filter' ),
			'backdropFilter'      => array( 'backdrop-filter', 'filter' ),
			'transform'           => array( 'transform', 'transform' ),
			'transition'          => array( 'transition', 'transition' ),
			'mixBlendMode'        => array( 'mix-blend-mode', 'enum', array( 'normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'difference' ) ),
			'cursor'              => array( 'cursor', 'enum', array( 'auto', 'default', 'pointer', 'text', 'move', 'not-allowed' ) ),
			'objectFit'           => array( 'object-fit', 'enum', array( 'fill', 'contain', 'cover', 'none', 'scale-down' ) ),
			'objectPosition'      => array( 'object-position', 'position' ),
		);
		return $props;
	}

	/**
	 * Keys that belong to the layout target (the inner wrapper of boxed containers).
	 *
	 * @return array<int, string>
	 */
	public static function layout_keys(): array {
		return array( 'display', 'flexDirection', 'flexWrap', 'justifyContent', 'alignItems', 'alignContent', 'gap', 'rowGap', 'columnGap', 'gridTemplateColumns', 'gridTemplateRows', 'gridAutoFlow' );
	}

	/**
	 * Validate a single CSS value for a value type.
	 *
	 * @param mixed              $value Raw value.
	 * @param string             $type  Value type.
	 * @param array<int, string> $enum  Allowed values for enum types.
	 * @return string|null Normalised value, or null when invalid.
	 */
	public static function validate( $value, string $type, array $enum = array() ): ?string {
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( preg_replace( '/\s+/', ' ', $value ) ?? '' );
		if ( '' === $value || strlen( $value ) > 300 ) {
			return null;
		}
		// Universal blocklist: anything able to break out of a declaration.
		if ( preg_match( '/[;{}<>\\\\`]|\/\*|expression|javascript:|@import|behavior/i', $value ) ) {
			return null;
		}
		if ( 'enum' === $type ) {
			return in_array( $value, $enum, true ) ? $value : null;
		}
		if ( 'spacing' === $type ) {
			$parts = explode( ' ', $value );
			if ( count( $parts ) > 4 ) {
				return null;
			}
			foreach ( $parts as $part ) {
				if ( null === self::validate( $part, 'length' ) ) {
					return null;
				}
			}
			return $value;
		}
		if ( 'image' === $type ) {
			return self::validate_image( $value );
		}
		if ( ! isset( self::PATTERNS[ $type ] ) ) {
			return null;
		}
		if ( false !== stripos( $value, 'url(' ) ) {
			return null;
		}
		if ( preg_match( '/var\((?!--avb-)/i', $value ) ) {
			return null;
		}
		return preg_match( '/' . self::PATTERNS[ $type ] . '/i', $value ) ? $value : null;
	}

	/**
	 * Validate a background-image value: a gradient or a single safe url().
	 *
	 * @param string $value Value.
	 */
	private static function validate_image( string $value ): ?string {
		if ( preg_match( '/^url\(\s*["\']?([^"\'()\s]+)["\']?\s*\)$/i', $value, $m ) ) {
			$url = esc_url_raw( $m[1], array( 'http', 'https' ) );
			return '' === $url ? null : 'url("' . $url . '")';
		}
		return self::validate( $value, 'gradient' );
	}
}
