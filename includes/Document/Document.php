<?php
/**
 * Document model constants and helpers.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Document;

defined( 'ABSPATH' ) || exit;

/**
 * Versioned JSON document model. See DOCUMENT_SCHEMA.md.
 */
final class Document {

	public const SCHEMA_VERSION = 1;
	public const MAX_DEPTH      = 24;
	public const MAX_ELEMENTS   = 5000;
	public const MAX_BYTES      = 4194304;
	public const ID_PATTERN     = '/^[A-Za-z0-9_-]{4,32}$/';

	public const TYPES = array( 'page', 'section', 'component', 'header', 'footer', 'single', 'single-page', 'archive', 'search', 'error-404', 'popup', 'sidebar', 'announcement', 'mobile-nav', 'home' );

	/**
	 * An empty document.
	 *
	 * @param string $type Document type.
	 * @return array<string, mixed>
	 */
	public static function empty( string $type = 'page' ): array {
		return array(
			'schemaVersion' => self::SCHEMA_VERSION,
			'type'          => in_array( $type, self::TYPES, true ) ? $type : 'page',
			'settings'      => (object) array(),
			'elements'      => array(),
		);
	}

	/**
	 * Generate a new random element ID.
	 */
	public static function new_id(): string {
		return substr( str_replace( array( '+', '/', '=' ), '', base64_encode( random_bytes( 9 ) ) ), 0, 8 ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Depth-first walk over all elements.
	 *
	 * @param array<int, array<string, mixed>> $elements Elements.
	 * @param callable                         $visit    Callback( element, depth ).
	 * @param int                              $depth    Current depth.
	 */
	public static function walk( array $elements, callable $visit, int $depth = 0 ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			$visit( $el, $depth );
			if ( ! empty( $el['children'] ) && is_array( $el['children'] ) ) {
				self::walk( $el['children'], $visit, $depth + 1 );
			}
		}
	}

	/**
	 * Find an element by ID.
	 *
	 * @param array<int, array<string, mixed>> $elements Elements.
	 * @param string                           $id       Element ID.
	 * @return array<string, mixed>|null
	 */
	public static function find( array $elements, string $id ): ?array {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( ( $el['id'] ?? '' ) === $id ) {
				return $el;
			}
			if ( ! empty( $el['children'] ) && is_array( $el['children'] ) ) {
				$found = self::find( $el['children'], $id );
				if ( null !== $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Replace every element ID with a fresh one (used for imports and duplication).
	 *
	 * @param array<int, array<string, mixed>> $elements Elements.
	 * @return array<int, array<string, mixed>>
	 */
	public static function regenerate_ids( array $elements ): array {
		foreach ( $elements as $i => $el ) {
			$elements[ $i ]['id'] = self::new_id();
			if ( ! empty( $el['children'] ) && is_array( $el['children'] ) ) {
				$elements[ $i ]['children'] = self::regenerate_ids( $el['children'] );
			}
		}
		return $elements;
	}

	/**
	 * Decode JSON into a document array.
	 *
	 * @param string $json JSON.
	 * @return array<string, mixed>|null
	 */
	public static function decode( string $json ): ?array {
		if ( '' === $json || strlen( $json ) > self::MAX_BYTES ) {
			return null;
		}
		$data = json_decode( $json, true, 128 );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Encode a document to JSON.
	 *
	 * @param array<string, mixed> $doc Document.
	 */
	public static function encode( array $doc ): string {
		return (string) wp_json_encode( $doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
}
