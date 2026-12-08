<?php
/**
 * Document persistence: post meta storage, versions, autosave and revisions.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Document;

use Advercio\VisualBuilder\Render\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Loads and stores documents.
 */
final class Repository {

	public const META_DOC      = '_avb_document';
	public const META_ENABLED  = '_avb_enabled';
	public const META_VERSION  = '_avb_version';
	public const META_AUTOSAVE = '_avb_autosave_';

	/**
	 * Revision currently being created by a save (used to copy meta).
	 *
	 * @var string|null
	 */
	private static $pending_revision_json = null;

	/**
	 * Hook revision integration.
	 */
	public static function register_hooks(): void {
		add_action( '_wp_put_post_revision', array( self::class, 'copy_to_revision' ), 10, 2 );
		add_action( 'wp_restore_post_revision', array( self::class, 'restore_revision' ), 10, 2 );
		add_filter( 'wp_save_post_revision_post_has_changed', array( self::class, 'force_revision' ), 10, 1 );
	}

	/**
	 * Whether a post is built with the builder.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function is_enabled( int $post_id ): bool {
		return '1' === (string) get_post_meta( $post_id, self::META_ENABLED, true );
	}

	/**
	 * Load a stored (already sanitised at save time) document. Migrates older schema versions.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>|null
	 */
	public static function load( int $post_id ): ?array {
		$json = get_post_meta( $post_id, self::META_DOC, true );
		if ( ! is_string( $json ) || '' === $json ) {
			return null;
		}
		$doc = Document::decode( $json );
		if ( null === $doc ) {
			return null;
		}
		if ( (int) ( $doc['schemaVersion'] ?? 0 ) !== Document::SCHEMA_VERSION ) {
			$doc = Migrator::migrate( $doc );
		}
		return $doc;
	}

	/**
	 * Current version number (incremented on every save).
	 *
	 * @param int $post_id Post ID.
	 */
	public static function version( int $post_id ): int {
		return (int) get_post_meta( $post_id, self::META_VERSION, true );
	}

	/**
	 * Save a sanitised document.
	 *
	 * @param int                  $post_id      Post ID.
	 * @param array<string, mixed> $doc          Sanitised document.
	 * @param int|null             $base_version Version the client edited (null = skip conflict check).
	 * @param array<string, mixed> $post_fields  Extra post fields (post_status, post_title).
	 * @return int|\WP_Error New version.
	 */
	public static function save( int $post_id, array $doc, ?int $base_version = null, array $post_fields = array() ) {
		$current = self::version( $post_id );
		if ( null !== $base_version && $base_version !== $current ) {
			return new \WP_Error(
				'avb_conflict',
				__( 'This content was changed elsewhere since you opened it.', 'advercio-visual-builder' ),
				array( 'status' => 409, 'version' => $current )
			);
		}
		$json = Document::encode( $doc );
		if ( strlen( $json ) > Document::MAX_BYTES ) {
			return new \WP_Error( 'avb_too_large', __( 'The document is too large to save.', 'advercio-visual-builder' ), array( 'status' => 413 ) );
		}
		$version = $current + 1;
		update_post_meta( $post_id, self::META_DOC, wp_slash( $json ) );
		update_post_meta( $post_id, self::META_ENABLED, '1' );
		update_post_meta( $post_id, self::META_VERSION, $version );

		// Store static fallback HTML so content survives plugin deactivation, and create a revision.
		$renderer = new Renderer();
		$ctx      = $renderer->context( $post_id, $post_id, 'frontend' );
		$fallback = '<!-- avb:fallback -->' . $renderer->render_elements( (array) $doc['elements'], $ctx );
		$update   = array_merge( array( 'ID' => $post_id, 'post_content' => $fallback ), $post_fields );

		self::$pending_revision_json = $json;
		// Suppress core's automatic revision (we create one with the document below), and
		// restore the hook only if it was registered, so other plugins' choices are kept.
		$core_revisions = has_action( 'post_updated', 'wp_save_post_revision' );
		if ( false !== $core_revisions ) {
			remove_action( 'post_updated', 'wp_save_post_revision', $core_revisions );
		}
		$result = wp_update_post( wp_slash( $update ), true );
		if ( false !== $core_revisions ) {
			// Re-registers core's own callback exactly as WordPress does in default-filters.php.
			add_action( 'post_updated', 'wp_save_post_revision', $core_revisions, 1 ); // @phpstan-ignore return.void
		}
		if ( ! is_wp_error( $result ) && post_type_supports( (string) get_post_type( $post_id ), 'revisions' ) ) {
			wp_save_post_revision( $post_id );
		}
		self::$pending_revision_json = null;
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		self::clear_autosave( $post_id, get_current_user_id() );
		/**
		 * Fires after a builder document is saved.
		 *
		 * @param int                  $post_id Post ID.
		 * @param array<string, mixed> $doc     Document.
		 * @param int                  $version Version.
		 */
		do_action( 'avb/document/saved', $post_id, $doc, $version );
		return $version;
	}

	/**
	 * Store a per-user autosave (never overwrites the published document).
	 *
	 * @param int                  $post_id Post ID.
	 * @param int                  $user_id User ID.
	 * @param array<string, mixed> $doc     Sanitised document.
	 * @param int                  $base    Base version.
	 */
	public static function autosave( int $post_id, int $user_id, array $doc, int $base ): void {
		update_post_meta(
			$post_id,
			self::META_AUTOSAVE . $user_id,
			wp_slash(
				(string) wp_json_encode(
					array(
						'doc'     => $doc,
						'time'    => time(),
						'base'    => $base,
						'user_id' => $user_id,
					),
					JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
				)
			)
		);
	}

	/**
	 * Get a user's autosave.
	 *
	 * @param int $post_id Post ID.
	 * @param int $user_id User ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_autosave( int $post_id, int $user_id ): ?array {
		$raw = get_post_meta( $post_id, self::META_AUTOSAVE . $user_id, true );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		$data = json_decode( $raw, true );
		return is_array( $data ) && isset( $data['doc'] ) ? $data : null;
	}

	/**
	 * Delete a user's autosave.
	 *
	 * @param int $post_id Post ID.
	 * @param int $user_id User ID.
	 */
	public static function clear_autosave( int $post_id, int $user_id ): void {
		delete_post_meta( $post_id, self::META_AUTOSAVE . $user_id );
	}

	/**
	 * Revisions holding a builder document.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function revisions( int $post_id ): array {
		$out = array();
		foreach ( wp_get_post_revisions( $post_id, array( 'posts_per_page' => 30 ) ) as $rev ) {
			if ( '' === (string) get_metadata( 'post', $rev->ID, self::META_DOC, true ) ) {
				continue;
			}
			$author = get_userdata( (int) $rev->post_author );
			$out[]  = array(
				'id'       => (int) $rev->ID,
				'date'     => mysql_to_rfc3339( $rev->post_modified_gmt ),
				'author'   => $author ? $author->display_name : '',
				'autosave' => wp_is_post_autosave( $rev ) ? true : false,
			);
		}
		return $out;
	}

	/**
	 * Load the document stored with a revision.
	 *
	 * @param int $revision_id Revision ID.
	 * @return array<string, mixed>|null
	 */
	public static function load_revision( int $revision_id ): ?array {
		$json = get_metadata( 'post', $revision_id, self::META_DOC, true );
		$doc  = is_string( $json ) ? Document::decode( $json ) : null;
		return $doc ? Migrator::migrate( $doc ) : null;
	}

	/**
	 * Copy the document into a newly created revision.
	 *
	 * @param int $revision_id Revision ID.
	 * @param int $post_id     Parent post ID.
	 */
	public static function copy_to_revision( int $revision_id, $post_id = 0 ): void {
		unset( $post_id );
		if ( null !== self::$pending_revision_json ) {
			update_metadata( 'post', $revision_id, self::META_DOC, wp_slash( self::$pending_revision_json ) );
		}
	}

	/**
	 * Restore the builder document when a revision is restored from WordPress UI.
	 *
	 * @param int $post_id     Post ID.
	 * @param int $revision_id Revision ID.
	 */
	public static function restore_revision( int $post_id, int $revision_id ): void {
		$json = get_metadata( 'post', $revision_id, self::META_DOC, true );
		if ( is_string( $json ) && '' !== $json ) {
			update_post_meta( $post_id, self::META_DOC, wp_slash( $json ) );
			update_post_meta( $post_id, self::META_VERSION, self::version( $post_id ) + 1 );
		}
	}

	/**
	 * Always create a revision while saving a builder document.
	 *
	 * @param bool $changed Whether WordPress detected changes.
	 */
	public static function force_revision( $changed ): bool {
		return null !== self::$pending_revision_json ? true : (bool) $changed;
	}
}
