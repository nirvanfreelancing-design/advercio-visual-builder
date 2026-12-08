<?php
/**
 * Control definitions helpers and value sanitisation.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets;

use Advercio\VisualBuilder\Style\Properties;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitises widget content properties according to their control definitions.
 */
final class Controls {

	public const TYPES = array( 'text', 'textarea', 'richtext', 'html', 'number', 'select', 'toggle', 'link', 'media', 'color', 'icon', 'repeater', 'query', 'menu', 'template', 'date', 'gallery' );

	/**
	 * Whether the current request may store unfiltered HTML.
	 *
	 * @var bool
	 */
	public static $allow_unfiltered_html = false;

	/**
	 * Content (non-style) controls of a control list.
	 *
	 * @param array<int, array<string, mixed>> $controls Control definitions.
	 * @return array<int, array<string, mixed>>
	 */
	public static function content_controls( array $controls ): array {
		return array_values(
			array_filter(
				$controls,
				static function ( $c ) {
					return empty( $c['css'] ) && in_array( $c['type'] ?? '', self::TYPES, true );
				}
			)
		);
	}

	/**
	 * Style controls (those mapped to CSS) keyed by control key.
	 *
	 * @param array<int, array<string, mixed>> $controls Control definitions.
	 * @return array<string, array<string, mixed>>
	 */
	public static function style_controls( array $controls ): array {
		$out = array();
		foreach ( $controls as $c ) {
			if ( ! empty( $c['css'] ) && isset( $c['key'] ) ) {
				$out[ $c['key'] ] = $c;
			}
		}
		return $out;
	}

	/**
	 * Default values of content controls.
	 *
	 * @param array<int, array<string, mixed>> $controls Control definitions.
	 * @return array<string, mixed>
	 */
	public static function defaults( array $controls ): array {
		$out = array();
		foreach ( self::content_controls( $controls ) as $c ) {
			if ( array_key_exists( 'default', $c ) ) {
				$out[ $c['key'] ] = $c['default'];
			}
		}
		return $out;
	}

	/**
	 * Sanitise a props object against control definitions. Unknown keys are dropped.
	 *
	 * @param array<int, array<string, mixed>> $controls Control definitions.
	 * @param mixed                            $raw      Raw props.
	 * @return array<string, mixed>
	 */
	public static function sanitize_props( array $controls, $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( self::content_controls( $controls ) as $control ) {
			$key = (string) $control['key'];
			if ( ! array_key_exists( $key, $raw ) ) {
				continue;
			}
			$value = self::sanitize_value( $control, $raw[ $key ] );
			if ( null !== $value ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Sanitise a single value.
	 *
	 * @param array<string, mixed> $control Control definition.
	 * @param mixed                $value   Raw value.
	 * @return mixed|null Null when the value must be discarded.
	 */
	public static function sanitize_value( array $control, $value ) {
		switch ( $control['type'] ) {
			case 'text':
				return is_scalar( $value ) ? mb_substr( sanitize_text_field( (string) $value ), 0, 2000 ) : null;
			case 'textarea':
				return is_scalar( $value ) ? mb_substr( sanitize_textarea_field( (string) $value ), 0, 20000 ) : null;
			case 'richtext':
				return is_scalar( $value ) ? wp_kses_post( (string) $value ) : null;
			case 'html':
				if ( ! is_scalar( $value ) ) {
					return null;
				}
				return self::$allow_unfiltered_html ? (string) $value : wp_kses_post( (string) $value );
			case 'number':
				if ( ! is_numeric( $value ) ) {
					return null;
				}
				$num = (float) $value;
				if ( isset( $control['min'] ) ) {
					$num = max( (float) $control['min'], $num );
				}
				if ( isset( $control['max'] ) ) {
					$num = min( (float) $control['max'], $num );
				}
				return ( floor( $num ) === $num ) ? (int) $num : $num;
			case 'select':
				$options = array_map( 'strval', array_keys( $control['options'] ?? array() ) );
				return is_scalar( $value ) && in_array( (string) $value, $options, true ) ? (string) $value : null;
			case 'toggle':
				return (bool) $value;
			case 'link':
				return self::sanitize_link( $value );
			case 'media':
				return self::sanitize_media( $value );
			case 'gallery':
				if ( ! is_array( $value ) ) {
					return null;
				}
				return array_values( array_filter( array_map( array( self::class, 'sanitize_media' ), array_slice( $value, 0, 100 ) ) ) );
			case 'color':
				return Properties::validate( $value, 'color' );
			case 'icon':
				return is_string( $value ) && Icons::exists( $value ) ? $value : null;
			case 'repeater':
				return self::sanitize_repeater( $control, $value );
			case 'query':
				return self::sanitize_query( $value );
			case 'menu':
			case 'template':
				return is_numeric( $value ) ? max( 0, (int) $value ) : null;
			case 'date':
				return is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2}(:\d{2})?)?$/', $value ) ? $value : null;
		}
		return null;
	}

	/**
	 * Sanitise a link object.
	 *
	 * @param mixed $value Raw value.
	 * @return array{url:string,newTab:bool,nofollow:bool}|null
	 */
	public static function sanitize_link( $value ): ?array {
		if ( is_string( $value ) ) {
			$value = array( 'url' => $value );
		}
		if ( ! is_array( $value ) ) {
			return null;
		}
		$url = is_string( $value['url'] ?? null ) ? trim( $value['url'] ) : '';
		// Allow in-page anchors and popup triggers.
		if ( '' !== $url && '#' === $url[0] ) {
			$url = '#' . preg_replace( '/[^A-Za-z0-9_:-]/', '', substr( $url, 1 ) );
		} else {
			$url = esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
		}
		return array(
			'url'      => $url,
			'newTab'   => ! empty( $value['newTab'] ),
			'nofollow' => ! empty( $value['nofollow'] ),
		);
	}

	/**
	 * Sanitise a media object.
	 *
	 * @param mixed $value Raw value.
	 * @return array{id:int,url:string,alt:string}|null
	 */
	public static function sanitize_media( $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$url = esc_url_raw( is_string( $value['url'] ?? null ) ? $value['url'] : '', array( 'http', 'https' ) );
		$id  = isset( $value['id'] ) && is_numeric( $value['id'] ) ? max( 0, (int) $value['id'] ) : 0;
		if ( '' === $url && 0 === $id ) {
			return null;
		}
		return array(
			'id'  => $id,
			'url' => $url,
			'alt' => is_scalar( $value['alt'] ?? null ) ? sanitize_text_field( (string) $value['alt'] ) : '',
		);
	}

	/**
	 * Sanitise repeater items.
	 *
	 * @param array<string, mixed> $control Control definition.
	 * @param mixed                $value   Raw value.
	 * @return array<int, array<string, mixed>>|null
	 */
	private static function sanitize_repeater( array $control, $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$fields = is_array( $control['fields'] ?? null ) ? $control['fields'] : array();
		$items  = array();
		foreach ( array_slice( array_values( $value ), 0, (int) ( $control['max'] ?? 100 ) ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$clean        = self::sanitize_props( $fields, $item );
			$clean['_id'] = is_string( $item['_id'] ?? null ) && preg_match( '/^[A-Za-z0-9_-]{1,32}$/', $item['_id'] ) ? $item['_id'] : substr( md5( wp_json_encode( $item ) . count( $items ) ), 0, 8 );
			$items[]      = $clean;
		}
		return $items;
	}

	/**
	 * Sanitise a posts query definition.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, mixed>|null
	 */
	public static function sanitize_query( $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$sources = array( 'latest', 'category', 'tag', 'ids', 'related', 'trending', 'popular', 'sticky', 'current', 'author' );
		$ints    = static function ( $list ): array {
			return is_array( $list ) ? array_values( array_unique( array_filter( array_map( 'absint', array_slice( $list, 0, 50 ) ) ) ) ) : array();
		};
		$post_type = sanitize_key( is_string( $value['postType'] ?? null ) ? $value['postType'] : 'post' );
		return array(
			'source'         => in_array( $value['source'] ?? '', $sources, true ) ? $value['source'] : 'latest',
			'postType'       => '' === $post_type ? 'post' : $post_type,
			'categories'     => $ints( $value['categories'] ?? array() ),
			'tags'           => $ints( $value['tags'] ?? array() ),
			'ids'            => $ints( $value['ids'] ?? array() ),
			'author'         => absint( $value['author'] ?? 0 ),
			'count'          => min( 50, max( 1, absint( $value['count'] ?? 6 ) ) ),
			'offset'         => min( 100, absint( $value['offset'] ?? 0 ) ),
			'orderby'        => in_array( $value['orderby'] ?? '', array( 'date', 'modified', 'title', 'comment_count', 'rand', 'menu_order' ), true ) ? $value['orderby'] : 'date',
			'order'          => 'ASC' === ( $value['order'] ?? '' ) ? 'ASC' : 'DESC',
			'excludeCurrent' => ! empty( $value['excludeCurrent'] ),
			'days'           => min( 3650, absint( $value['days'] ?? 0 ) ),
			'format'         => in_array( $value['format'] ?? '', array( 'video', 'gallery', 'audio', 'image' ), true ) ? $value['format'] : '',
			'avoidDuplicates' => ! empty( $value['avoidDuplicates'] ),
			'metaKey'        => sanitize_key( is_string( $value['metaKey'] ?? null ) ? $value['metaKey'] : '' ),
		);
	}
}
