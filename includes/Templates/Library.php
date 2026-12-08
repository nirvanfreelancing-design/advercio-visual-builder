<?php
/**
 * Template library: create, list, duplicate, import and export.
 * The exchange format is versioned, validated JSON and never executable.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Templates;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Document\Sanitizer;
use Advercio\VisualBuilder\ThemeBuilder\Conditions;
use Advercio\VisualBuilder\ThemeBuilder\Integration;
use Advercio\VisualBuilder\Widgets\Controls;

defined( 'ABSPATH' ) || exit;

/**
 * Template operations.
 */
final class Library {

	public const FORMAT         = 'advercio-visual-builder-template';
	public const FORMAT_VERSION = 1;
	public const MAX_TEMPLATES  = 50;

	/**
	 * Create a template.
	 *
	 * @param string                    $title    Title.
	 * @param string                    $type     Template type.
	 * @param array<string, mixed>|null $doc      Sanitised document (null = empty).
	 * @param string                    $status   Post status.
	 * @param string                    $category Library category.
	 * @return int|\WP_Error
	 */
	public static function create( string $title, string $type, ?array $doc = null, string $status = 'draft', string $category = '' ) {
		if ( ! isset( PostTypes::template_types()[ $type ] ) ) {
			return new \WP_Error( 'avb_invalid_type', __( 'Invalid template type.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => PostTypes::TEMPLATE,
				'post_status' => in_array( $status, array( 'draft', 'publish' ), true ) ? $status : 'draft',
				'post_title'  => '' !== $title ? $title : PostTypes::template_types()[ $type ],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, PostTypes::META_TYPE, $type );
		if ( '' !== $category ) {
			update_post_meta( $id, PostTypes::META_CATEGORY, sanitize_text_field( $category ) );
		}
		$doc         = $doc ?? Document::empty( $type );
		$doc['type'] = $type;
		Repository::save( (int) $id, $doc );
		Integration::flush_cache();
		return (int) $id;
	}

	/**
	 * Summary of a template for listings.
	 *
	 * @param \WP_Post $post Template post.
	 * @return array<string, mixed>
	 */
	public static function summary( \WP_Post $post ): array {
		return array(
			'id'         => (int) $post->ID,
			'title'      => get_the_title( $post ),
			'type'       => PostTypes::type_of( $post->ID ),
			'status'     => $post->post_status,
			'category'   => (string) get_post_meta( $post->ID, PostTypes::META_CATEGORY, true ),
			'conditions' => Conditions::sanitize( json_decode( (string) get_post_meta( $post->ID, PostTypes::META_CONDITIONS, true ), true ) ),
			'priority'   => (int) get_post_meta( $post->ID, PostTypes::META_PRIORITY, true ),
			'modified'   => mysql_to_rfc3339( $post->post_modified_gmt ),
			'author'     => get_the_author_meta( 'display_name', (int) $post->post_author ),
			'editUrl'    => admin_url( 'admin.php?page=avb-editor&post=' . $post->ID ),
		);
	}

	/**
	 * List templates.
	 *
	 * @param string $type   Type filter.
	 * @param string $search Search.
	 * @return array<int, array<string, mixed>>
	 */
	public static function list( string $type = '', string $search = '' ): array {
		$args = array(
			'post_type'   => PostTypes::TEMPLATE,
			'post_status' => array( 'publish', 'draft' ),
			'numberposts' => 200,
			'orderby'     => 'modified',
			'order'       => 'DESC',
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		if ( '' !== $type ) {
			$args['meta_query'] = array( array( 'key' => PostTypes::META_TYPE, 'value' => array_map( 'sanitize_key', explode( ',', $type ) ), 'compare' => 'IN' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		return array_map( array( self::class, 'summary' ), get_posts( $args ) );
	}

	/**
	 * Update template meta (conditions, priority, category).
	 *
	 * @param int                  $id   Template ID.
	 * @param array<string, mixed> $data Data.
	 */
	public static function update_meta( int $id, array $data ): void {
		if ( array_key_exists( 'conditions', $data ) ) {
			update_post_meta( $id, PostTypes::META_CONDITIONS, wp_slash( (string) wp_json_encode( Conditions::sanitize( $data['conditions'] ) ) ) );
		}
		if ( array_key_exists( 'priority', $data ) ) {
			update_post_meta( $id, PostTypes::META_PRIORITY, max( -100, min( 100, (int) $data['priority'] ) ) );
		}
		if ( array_key_exists( 'category', $data ) ) {
			update_post_meta( $id, PostTypes::META_CATEGORY, sanitize_text_field( (string) $data['category'] ) );
		}
		$post = array();
		if ( isset( $data['title'] ) && is_string( $data['title'] ) ) {
			$post['post_title'] = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['status'] ) && in_array( $data['status'], array( 'draft', 'publish' ), true ) ) {
			$post['post_status'] = $data['status'];
		}
		if ( $post ) {
			$post['ID'] = $id;
			wp_update_post( wp_slash( $post ) );
		}
		Integration::flush_cache();
	}

	/**
	 * Duplicate a template (as a draft, with fresh element IDs).
	 *
	 * @param int $id Template ID.
	 * @return int|\WP_Error
	 */
	public static function duplicate( int $id ) {
		$doc = Repository::load( $id );
		if ( ! $doc ) {
			return new \WP_Error( 'avb_not_found', __( 'Template not found.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
		}
		$doc['elements'] = Document::regenerate_ids( (array) $doc['elements'] );
		/* translators: %s: template title */
		$new = self::create( sprintf( __( '%s (copy)', 'advercio-visual-builder' ), get_the_title( $id ) ), PostTypes::type_of( $id ), $doc, 'draft', (string) get_post_meta( $id, PostTypes::META_CATEGORY, true ) );
		if ( ! is_wp_error( $new ) ) {
			self::update_meta( $new, array( 'conditions' => json_decode( (string) get_post_meta( $id, PostTypes::META_CONDITIONS, true ), true ) ) );
		}
		return $new;
	}

	/**
	 * Export templates as a package.
	 *
	 * @param array<int, int> $ids Template IDs.
	 * @return array<string, mixed>
	 */
	public static function export( array $ids ): array {
		$items = array();
		foreach ( array_slice( $ids, 0, self::MAX_TEMPLATES ) as $id ) {
			$post = get_post( $id );
			if ( ! $post || PostTypes::TEMPLATE !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$doc = Repository::load( $id );
			if ( ! $doc ) {
				continue;
			}
			$summary = self::summary( $post );
			$items[] = array(
				'title'      => $summary['title'],
				'type'       => $summary['type'],
				'category'   => $summary['category'],
				'conditions' => $summary['conditions'],
				'priority'   => $summary['priority'],
				'document'   => $doc,
			);
		}
		return array(
			'format'        => self::FORMAT,
			'formatVersion' => self::FORMAT_VERSION,
			'generator'     => 'Advercio Visual Builder ' . AVB_VERSION,
			'exportedAt'    => gmdate( 'c' ),
			'templates'     => $items,
		);
	}

	/**
	 * Validate and import a package. Every template is created as a new draft;
	 * existing content is never overwritten. Nothing in the package is executed.
	 *
	 * @param mixed $package Decoded package.
	 * @return array{created:array<int,int>,errors:array<int,string>}|\WP_Error
	 */
	public static function import( $package ) {
		if ( ! is_array( $package ) || self::FORMAT !== ( $package['format'] ?? '' ) ) {
			return new \WP_Error( 'avb_invalid_package', __( 'This file is not an Advercio Visual Builder template package.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		if ( (int) ( $package['formatVersion'] ?? 0 ) > self::FORMAT_VERSION || (int) ( $package['formatVersion'] ?? 0 ) < 1 ) {
			return new \WP_Error( 'avb_unsupported_package', __( 'This template package was created by an unsupported version.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		$templates = is_array( $package['templates'] ?? null ) ? $package['templates'] : array();
		if ( ! $templates || count( $templates ) > self::MAX_TEMPLATES ) {
			return new \WP_Error( 'avb_invalid_package', __( 'The package contains no templates or too many templates.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		$previous                         = Controls::$allow_unfiltered_html;
		// Imported packages are untrusted: never keep raw scripts, even for administrators.
		Controls::$allow_unfiltered_html = false;
		$sanitizer                        = new Sanitizer();
		$created                          = array();
		$errors                           = array();
		try {
			foreach ( $templates as $i => $t ) {
				if ( ! is_array( $t ) ) {
					continue;
				}
				$type = is_string( $t['type'] ?? null ) && isset( PostTypes::template_types()[ $t['type'] ] ) ? $t['type'] : '';
				if ( '' === $type ) {
					/* translators: %d: template index */
					$errors[] = sprintf( __( 'Template %d has an invalid type and was skipped.', 'advercio-visual-builder' ), $i + 1 );
					continue;
				}
				try {
					$doc = $sanitizer->document( $t['document'] ?? null );
				} catch ( \InvalidArgumentException $e ) {
					/* translators: 1: template index, 2: error */
					$errors[] = sprintf( __( 'Template %1$d was skipped: %2$s', 'advercio-visual-builder' ), $i + 1, $e->getMessage() );
					continue;
				}
				if ( $sanitizer->limit_exceeded() ) {
					/* translators: %d: template index */
					$errors[] = sprintf( __( 'Template %d exceeds the nesting or element limits and was skipped.', 'advercio-visual-builder' ), $i + 1 );
					continue;
				}
				$doc['elements'] = Document::regenerate_ids( (array) $doc['elements'] );
				$id              = self::create( sanitize_text_field( (string) ( $t['title'] ?? '' ) ), $type, $doc, 'draft', (string) ( $t['category'] ?? '' ) );
				if ( is_wp_error( $id ) ) {
					$errors[] = $id->get_error_message();
					continue;
				}
				self::update_meta(
					$id,
					array(
						'conditions' => $t['conditions'] ?? array(),
						'priority'   => (int) ( $t['priority'] ?? 0 ),
					)
				);
				$created[] = $id;
				foreach ( $sanitizer->errors() as $warning ) {
					$errors[] = $warning;
				}
			}
		} finally {
			Controls::$allow_unfiltered_html = $previous;
		}
		return array( 'created' => $created, 'errors' => array_values( array_unique( $errors ) ) );
	}

	/**
	 * Detect overlapping Theme Builder templates (same type, same rule, same priority, both published).
	 *
	 * @return array<int, array{type:string,ids:array<int,int>,rule:string}>
	 */
	public static function conflicts(): array {
		$out = array();
		foreach ( Integration::templates() as $type => $templates ) {
			if ( in_array( $type, array( 'popup', 'announcement' ), true ) ) {
				continue;
			}
			$seen = array();
			foreach ( $templates as $t ) {
				foreach ( $t['conditions'] as $c ) {
					if ( 'include' !== $c['type'] ) {
						continue;
					}
					$key            = $c['rule'] . '|' . implode( ',', $c['ids'] ) . '|' . $c['postType'] . '|' . $t['priority'];
					$seen[ $key ][] = $t['id'];
				}
			}
			foreach ( $seen as $key => $ids ) {
				$ids = array_values( array_unique( $ids ) );
				if ( count( $ids ) > 1 ) {
					$out[] = array( 'type' => (string) $type, 'ids' => $ids, 'rule' => (string) strtok( $key, '|' ) );
				}
			}
		}
		return $out;
	}
}
