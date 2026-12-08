<?php
/**
 * REST API (namespace avb/v1). Every route has an explicit permission callback.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Rest;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Core\Settings;
use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Document\Sanitizer;
use Advercio\VisualBuilder\Render\Renderer;
use Advercio\VisualBuilder\Templates\Library;
use Advercio\VisualBuilder\Widgets\Controls;
use Advercio\VisualBuilder\Widgets\News\PostsQuery;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes.
 */
final class RestApi {

	public const NS = 'avb/v1';

	/**
	 * Register routes.
	 */
	public static function register(): void {
		$id_arg = array(
			'id' => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
		);
		register_rest_route(
			self::NS,
			'/documents/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'get_document' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'save_document' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/documents/(?P<id>\d+)/autosave',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'autosave' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( self::class, 'discard_autosave' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/documents/(?P<id>\d+)/revisions',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'revisions' ),
				'permission_callback' => array( self::class, 'can_edit' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/documents/(?P<id>\d+)/revisions/(?P<rev>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'revision' ),
				'permission_callback' => array( self::class, 'can_edit' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/render',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'render' ),
				'permission_callback' => array( self::class, 'can_edit' ),
			)
		);
		register_rest_route(
			self::NS,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'get_settings' ),
					'permission_callback' => array( self::class, 'can_edit_any' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'save_settings' ),
					'permission_callback' => array( self::class, 'can_manage_design' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/templates',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'list_templates' ),
					'permission_callback' => array( self::class, 'can_edit_any' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'create_template' ),
					'permission_callback' => array( self::class, 'can_manage_templates' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/templates/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'get_template' ),
					'permission_callback' => array( self::class, 'can_edit_any' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'update_template' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( self::class, 'delete_template' ),
					'permission_callback' => array( self::class, 'can_delete' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/templates/(?P<id>\d+)/duplicate',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'duplicate_template' ),
				'permission_callback' => array( self::class, 'can_edit' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/templates/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'import_templates' ),
				'permission_callback' => array( self::class, 'can_manage_templates' ),
			)
		);
		register_rest_route(
			self::NS,
			'/templates/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'export_templates' ),
				'permission_callback' => array( self::class, 'can_manage_templates' ),
			)
		);
		register_rest_route(
			self::NS,
			'/theme-builder/conflicts',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'conflicts' ),
				'permission_callback' => array( self::class, 'can_manage_templates' ),
			)
		);
		register_rest_route(
			self::NS,
			'/lookup',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'lookup' ),
				'permission_callback' => array( self::class, 'can_edit_any' ),
			)
		);
		register_rest_route(
			self::NS,
			'/pages',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'create_page' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
	}

	/* ----------------------------------------------------------------- Permissions */

	/**
	 * Can the user edit the given post (and is it a builder-supported type)?
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public static function can_edit( \WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( ! $id ) {
			$id = absint( $request->get_param( 'documentId' ) );
		}
		if ( ! $id ) {
			return current_user_can( 'edit_posts' );
		}
		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
		}
		if ( ! self::supported_type( $post->post_type ) ) {
			return new \WP_Error( 'avb_unsupported', __( 'This content type is not supported by the builder.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		return current_user_can( 'edit_post', $id );
	}

	/**
	 * Can the user delete the given template?
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public static function can_delete( \WP_REST_Request $request ): bool {
		$id = (int) $request['id'];
		return PostTypes::TEMPLATE === get_post_type( $id ) && current_user_can( 'delete_post', $id );
	}

	/**
	 * Generic editing capability.
	 */
	public static function can_edit_any(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Theme Builder / template management.
	 */
	public static function can_manage_templates(): bool {
		return current_user_can( 'edit_pages' ) && current_user_can( 'edit_theme_options' );
	}

	/**
	 * Global design system management.
	 */
	public static function can_manage_design(): bool {
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Post types the builder can edit.
	 *
	 * @param string $type Post type.
	 */
	public static function supported_type( string $type ): bool {
		$types = array_merge( array( 'page', 'post', PostTypes::TEMPLATE ), array_keys( get_post_types( array( 'public' => true, 'show_ui' => true ) ) ) );
		/**
		 * Filter post types supported by the builder.
		 *
		 * @param array<int, string> $types Post types.
		 */
		$types = (array) apply_filters( 'avb/supported_post_types', array_diff( array_unique( $types ), array( 'attachment' ) ) );
		return in_array( $type, $types, true );
	}

	/* -------------------------------------------------------------- Documents */

	/**
	 * Decode and sanitise a submitted document.
	 *
	 * @param mixed  $raw  Raw document (array or JSON string).
	 * @param string $type Expected type.
	 * @return array{0:array<string,mixed>,1:array<int,string>}|\WP_Error
	 */
	private static function sanitize_document( $raw, string $type ) {
		if ( is_string( $raw ) ) {
			$raw = Document::decode( $raw );
		}
		Controls::$allow_unfiltered_html = current_user_can( 'unfiltered_html' );
		$sanitizer                        = new Sanitizer();
		try {
			$doc = $sanitizer->document( $raw );
		} catch ( \InvalidArgumentException $e ) {
			return new \WP_Error( 'avb_invalid_document', $e->getMessage(), array( 'status' => 400 ) );
		} finally {
			Controls::$allow_unfiltered_html = false;
		}
		if ( $sanitizer->limit_exceeded() ) {
			// Never store a truncated copy of the user's work.
			return new \WP_Error(
				'avb_document_too_large',
				sprintf(
					/* translators: 1: max depth, 2: max elements */
					__( 'The document exceeds the limits (%1$d nesting levels, %2$d elements) and was not saved. Reduce nesting or split it into templates.', 'advercio-visual-builder' ),
					Document::MAX_DEPTH,
					Document::MAX_ELEMENTS
				),
				array( 'status' => 400 )
			);
		}
		$doc['type'] = $type;
		return array( $doc, $sanitizer->errors() );
	}

	/**
	 * Document type for a post.
	 *
	 * @param \WP_Post $post Post.
	 */
	private static function doc_type( \WP_Post $post ): string {
		return PostTypes::TEMPLATE === $post->post_type ? PostTypes::type_of( $post->ID ) : 'page';
	}

	/**
	 * GET a document.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_document( \WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$post = get_post( $id );
		$doc  = Repository::load( $id ) ?? Document::empty( self::doc_type( $post ) );
		$auto = Repository::get_autosave( $id, get_current_user_id() );
		if ( ! function_exists( 'wp_check_post_lock' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		$lock = wp_check_post_lock( $id );
		return rest_ensure_response(
			array(
				'document' => $doc,
				'version'  => Repository::version( $id ),
				'enabled'  => Repository::is_enabled( $id ),
				'autosave' => $auto ? array(
					'document' => $auto['doc'],
					'time'     => gmdate( 'c', (int) $auto['time'] ),
					'base'     => (int) $auto['base'],
				) : null,
				'lockedBy' => $lock ? ( get_userdata( (int) $lock ) ? get_userdata( (int) $lock )->display_name : '' ) : '',
				'post'     => self::post_info( $post ),
			)
		);
	}

	/**
	 * Post information for the editor.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	public static function post_info( \WP_Post $post ): array {
		$pto = get_post_type_object( $post->post_type );
		return array(
			'id'         => (int) $post->ID,
			'title'      => $post->post_title,
			'status'     => $post->post_status,
			'type'       => $post->post_type,
			'docType'    => self::doc_type( $post ),
			'link'       => PostTypes::TEMPLATE === $post->post_type ? '' : (string) get_permalink( $post ),
			'previewUrl' => PostTypes::TEMPLATE === $post->post_type ? '' : add_query_arg(
				array(
					'avb_preview' => 1,
					'_avbnonce'   => wp_create_nonce( 'avb_preview_' . $post->ID ),
				),
				(string) get_permalink( $post )
			),
			'canPublish' => $pto ? current_user_can( $pto->cap->publish_posts ) : false,
			'modified'   => mysql_to_rfc3339( $post->post_modified_gmt ),
		);
	}

	/**
	 * Save a document.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function save_document( \WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$post = get_post( $id );
		$res  = self::sanitize_document( $request->get_param( 'document' ), self::doc_type( $post ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		list( $doc, $warnings ) = $res;
		$fields                 = array();
		$status                 = $request->get_param( 'status' );
		if ( is_string( $status ) && in_array( $status, array( 'draft', 'publish', 'pending', 'private' ), true ) && $status !== $post->post_status ) {
			$pto = get_post_type_object( $post->post_type );
			if ( in_array( $status, array( 'publish', 'private' ), true ) && ( ! $pto || ! current_user_can( $pto->cap->publish_posts ) ) ) {
				$status = 'pending';
			}
			$fields['post_status'] = $status;
		}
		$title = $request->get_param( 'title' );
		if ( is_string( $title ) ) {
			$fields['post_title'] = sanitize_text_field( $title );
		}
		$base    = $request->get_param( 'force' ) ? null : ( null !== $request->get_param( 'baseVersion' ) ? (int) $request->get_param( 'baseVersion' ) : null );
		$version = Repository::save( $id, $doc, $base, $fields );
		if ( is_wp_error( $version ) ) {
			return $version;
		}
		PostsQuery::reset();
		return rest_ensure_response(
			array(
				'version'  => $version,
				'savedAt'  => gmdate( 'c' ),
				'warnings' => $warnings,
				'document' => $doc,
				'post'     => self::post_info( get_post( $id ) ),
			)
		);
	}

	/**
	 * Autosave (per user).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function autosave( \WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$post = get_post( $id );
		$res  = self::sanitize_document( $request->get_param( 'document' ), self::doc_type( $post ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		Repository::autosave( $id, get_current_user_id(), $res[0], (int) $request->get_param( 'baseVersion' ) );
		return rest_ensure_response( array( 'savedAt' => gmdate( 'c' ) ) );
	}

	/**
	 * Discard the current user's autosave.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function discard_autosave( \WP_REST_Request $request ) {
		Repository::clear_autosave( (int) $request['id'], get_current_user_id() );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Revision list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function revisions( \WP_REST_Request $request ) {
		return rest_ensure_response( Repository::revisions( (int) $request['id'] ) );
	}

	/**
	 * One revision's document.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function revision( \WP_REST_Request $request ) {
		$rev_id = (int) $request['rev'];
		$rev    = wp_get_post_revision( $rev_id );
		if ( ! $rev || (int) $rev->post_parent !== (int) $request['id'] ) {
			return new \WP_Error( 'avb_not_found', __( 'Revision not found.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
		}
		$doc = Repository::load_revision( (int) $rev->ID );
		return $doc ? rest_ensure_response( array( 'document' => $doc ) ) : new \WP_Error( 'avb_not_found', __( 'Revision has no builder data.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
	}

	/**
	 * Server-render elements for the editor preview.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function render( \WP_REST_Request $request ) {
		$elements = $request->get_param( 'elements' );
		if ( ! is_array( $elements ) || count( $elements ) > 50 ) {
			return new \WP_Error( 'avb_invalid', __( 'Invalid elements.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
		}
		$doc_id  = absint( $request->get_param( 'documentId' ) );
		$post_id = absint( $request->get_param( 'postId' ) );
		if ( $post_id && ! current_user_can( 'read_post', $post_id ) ) {
			$post_id = 0;
		}
		$sanitizer = new Sanitizer();
		$clean     = $sanitizer->elements( $elements, 0 );
		$renderer  = new Renderer();
		$ctx       = $renderer->context( $doc_id, $post_id, 'preview' );
		if ( $post_id ) {
			$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $GLOBALS['post'] );
		}
		$out = array();
		foreach ( $clean as $el ) {
			$out[ $el['id'] ] = $renderer->render_element( $el, $ctx );
		}
		// Linked components: return their element trees, not compiled CSS. The editor
		// compiles them itself in device mode, so they follow the selected device
		// rather than the editor window (server CSS uses viewport media queries).
		$components = array();
		foreach ( $ctx->documents as $component_id => $component ) {
			$components[ (string) $component_id ] = array_values( (array) $component['elements'] );
		}
		wp_reset_postdata();
		return rest_ensure_response(
			array(
				'html'       => $out,
				'components' => (object) $components,
				'features'   => array_keys( $ctx->features ),
			)
		);
	}

	/* --------------------------------------------------------------- Settings */

	/**
	 * GET settings.
	 *
	 * @return \WP_REST_Response
	 */
	public static function get_settings() {
		return rest_ensure_response( Settings::get() );
	}

	/**
	 * Save settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function save_settings( \WP_REST_Request $request ) {
		return rest_ensure_response( Settings::update( $request->get_param( 'settings' ) ) );
	}

	/* -------------------------------------------------------------- Templates */

	/**
	 * List templates.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function list_templates( \WP_REST_Request $request ) {
		return rest_ensure_response( Library::list( sanitize_text_field( (string) $request->get_param( 'type' ) ), sanitize_text_field( (string) $request->get_param( 'search' ) ) ) );
	}

	/**
	 * Create a template, optionally from elements (save section / save page as template).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_template( \WP_REST_Request $request ) {
		$type = sanitize_key( (string) $request->get_param( 'type' ) );
		$doc  = null;
		if ( null !== $request->get_param( 'document' ) ) {
			$res = self::sanitize_document( $request->get_param( 'document' ), $type );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$doc             = $res[0];
			$doc['elements'] = Document::regenerate_ids( (array) $doc['elements'] );
		}
		$status = 'publish' === $request->get_param( 'status' ) ? 'publish' : 'draft';
		$id     = Library::create( sanitize_text_field( (string) $request->get_param( 'title' ) ), $type, $doc, $status, sanitize_text_field( (string) $request->get_param( 'category' ) ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( null !== $request->get_param( 'conditions' ) ) {
			Library::update_meta( $id, array( 'conditions' => $request->get_param( 'conditions' ) ) );
		}
		return rest_ensure_response( Library::summary( get_post( $id ) ) );
	}

	/**
	 * Get a template with its document.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function get_template( \WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post || PostTypes::TEMPLATE !== $post->post_type || ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) ) {
			return new \WP_Error( 'avb_not_found', __( 'Template not found.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
		}
		$data             = Library::summary( $post );
		$data['document'] = Repository::load( $post->ID ) ?? Document::empty( $data['type'] );
		return rest_ensure_response( $data );
	}

	/**
	 * Update template meta.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function update_template( \WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( PostTypes::TEMPLATE !== get_post_type( $id ) ) {
			return new \WP_Error( 'avb_not_found', __( 'Template not found.', 'advercio-visual-builder' ), array( 'status' => 404 ) );
		}
		$data = array_intersect_key( (array) $request->get_json_params(), array_flip( array( 'conditions', 'priority', 'category', 'title', 'status' ) ) );
		if ( isset( $data['conditions'] ) && ! self::can_manage_templates() ) {
			return new \WP_Error( 'rest_forbidden', __( 'You cannot change display conditions.', 'advercio-visual-builder' ), array( 'status' => 403 ) );
		}
		if ( 'publish' === ( $data['status'] ?? '' ) && ! current_user_can( 'publish_pages' ) ) {
			unset( $data['status'] );
		}
		Library::update_meta( $id, $data );
		return rest_ensure_response( Library::summary( get_post( $id ) ) );
	}

	/**
	 * Trash a template.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function delete_template( \WP_REST_Request $request ) {
		wp_trash_post( (int) $request['id'] );
		\Advercio\VisualBuilder\ThemeBuilder\Integration::flush_cache();
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Duplicate a template.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function duplicate_template( \WP_REST_Request $request ) {
		$new = Library::duplicate( (int) $request['id'] );
		return is_wp_error( $new ) ? $new : rest_ensure_response( Library::summary( get_post( $new ) ) );
	}

	/**
	 * Import a package (JSON body or uploaded .json file).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function import_templates( \WP_REST_Request $request ) {
		$package = $request->get_param( 'package' );
		$files   = $request->get_file_params();
		if ( ! empty( $files['file']['tmp_name'] ) ) {
			$file = $files['file'];
			if ( (int) $file['size'] > Document::MAX_BYTES * 2 || 'json' !== strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
				return new \WP_Error( 'avb_invalid_file', __( 'Please upload a .json template package.', 'advercio-visual-builder' ), array( 'status' => 400 ) );
			}
			$package = json_decode( (string) file_get_contents( $file['tmp_name'] ), true, 128 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		} elseif ( is_string( $package ) ) {
			if ( strlen( $package ) > Document::MAX_BYTES * 2 ) {
				return new \WP_Error( 'avb_too_large', __( 'The package is too large.', 'advercio-visual-builder' ), array( 'status' => 413 ) );
			}
			$package = json_decode( $package, true, 128 );
		}
		$result = Library::import( $package );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Export templates.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function export_templates( \WP_REST_Request $request ) {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) );
		return rest_ensure_response( Library::export( $ids ) );
	}

	/**
	 * Theme Builder conflicts.
	 *
	 * @return \WP_REST_Response
	 */
	public static function conflicts() {
		return rest_ensure_response( Library::conflicts() );
	}

	/* ----------------------------------------------------------------- Lookup */

	/**
	 * Entity lookup for pickers.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function lookup( \WP_REST_Request $request ) {
		$kind   = sanitize_key( (string) $request->get_param( 'kind' ) );
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$ids    = array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'include' ) ) ) );
		$out    = array();
		switch ( $kind ) {
			case 'post':
			case 'page':
				$args = array( 'post_type' => $kind, 'post_status' => 'publish', 'numberposts' => 20, 's' => $search );
				if ( $ids ) {
					$args['post__in'] = $ids;
				}
				foreach ( get_posts( $args ) as $p ) {
					$out[] = array( 'id' => $p->ID, 'label' => get_the_title( $p ) );
				}
				break;
			case 'category':
			case 'post_tag':
				$args = array( 'taxonomy' => $kind, 'hide_empty' => false, 'number' => 30, 'search' => $search );
				if ( $ids ) {
					$args['include'] = $ids;
				}
				foreach ( (array) get_terms( $args ) as $t ) {
					if ( $t instanceof \WP_Term ) {
						$out[] = array( 'id' => $t->term_id, 'label' => $t->name );
					}
				}
				break;
			case 'author':
				$args = array( 'capability' => array( 'edit_posts' ), 'number' => 30, 'search' => $search ? '*' . $search . '*' : '' );
				if ( $ids ) {
					$args['include'] = $ids;
				}
				foreach ( get_users( $args ) as $u ) {
					$out[] = array( 'id' => $u->ID, 'label' => $u->display_name );
				}
				break;
			case 'menu':
				foreach ( wp_get_nav_menus() as $m ) {
					$out[] = array( 'id' => $m->term_id, 'label' => $m->name );
				}
				break;
			case 'post_type':
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
					if ( 'attachment' !== $pt->name ) {
						$out[] = array( 'id' => $pt->name, 'label' => $pt->labels->singular_name );
					}
				}
				break;
			case 'role':
				foreach ( wp_roles()->get_names() as $role => $name ) {
					$out[] = array( 'id' => $role, 'label' => translate_user_role( $name ) );
				}
				break;
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Create a page built with the builder.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_page( \WP_REST_Request $request ) {
		$title = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$id    = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => '' !== $title ? $title : __( 'New page', 'advercio-visual-builder' ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		Repository::save( $id, Document::empty( 'page' ) );
		return rest_ensure_response( array( 'id' => $id, 'editUrl' => admin_url( 'admin.php?page=avb-editor&post=' . $id ) ) );
	}
}
