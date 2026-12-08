<?php
/**
 * Document schema migrations.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Document;

defined( 'ABSPATH' ) || exit;

/**
 * Upgrades stored documents to the current schema version step by step.
 * Migrations are pure functions and never lose unknown data.
 */
final class Migrator {

	/**
	 * Migrate a raw document. Returns null when the document is from a newer,
	 * unsupported schema (the caller must then refuse to overwrite it).
	 *
	 * @param array<string, mixed> $doc Raw document.
	 * @return array<string, mixed>|null
	 */
	public static function migrate( array $doc ): ?array {
		$version = isset( $doc['schemaVersion'] ) ? (int) $doc['schemaVersion'] : 0;
		if ( $version > Document::SCHEMA_VERSION ) {
			return null;
		}
		if ( $version < 1 ) {
			$doc = self::to_v1( $doc );
		}
		// Future: if ( $version < 2 ) { $doc = self::to_v2( $doc ); }.
		return $doc;
	}

	/**
	 * v0 (pre-release drafts used `content` for root and `settings` for props) → v1.
	 *
	 * @param array<string, mixed> $doc Document.
	 * @return array<string, mixed>
	 */
	private static function to_v1( array $doc ): array {
		if ( ! isset( $doc['elements'] ) && isset( $doc['content'] ) && is_array( $doc['content'] ) ) {
			$doc['elements'] = $doc['content'];
			unset( $doc['content'] );
		}
		$doc['elements']      = self::v1_elements( is_array( $doc['elements'] ?? null ) ? $doc['elements'] : array() );
		$doc['schemaVersion'] = 1;
		return $doc;
	}

	/**
	 * Rename legacy element keys.
	 *
	 * @param array<int, mixed> $elements Elements.
	 * @return array<int, mixed>
	 */
	private static function v1_elements( array $elements ): array {
		foreach ( $elements as $i => $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( ! isset( $el['props'] ) && isset( $el['settings'] ) && is_array( $el['settings'] ) ) {
				$el['props'] = $el['settings'];
				unset( $el['settings'] );
			}
			if ( isset( $el['children'] ) && is_array( $el['children'] ) ) {
				$el['children'] = self::v1_elements( $el['children'] );
			}
			$elements[ $i ] = $el;
		}
		return $elements;
	}
}
