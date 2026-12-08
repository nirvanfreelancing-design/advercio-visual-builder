<?php
/**
 * Custom post types.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Registers templates and form submission post types.
 */
final class PostTypes {

	public const TEMPLATE   = 'avb_template';
	public const SUBMISSION = 'avb_submission';

	public const META_TYPE       = '_avb_template_type';
	public const META_CONDITIONS = '_avb_conditions';
	public const META_PRIORITY   = '_avb_priority';
	public const META_CATEGORY   = '_avb_template_category';

	/**
	 * Template types and labels.
	 *
	 * @return array<string, string>
	 */
	public static function template_types(): array {
		return array(
			'header'       => __( 'Header', 'advercio-visual-builder' ),
			'footer'       => __( 'Footer', 'advercio-visual-builder' ),
			'single'       => __( 'Single Post', 'advercio-visual-builder' ),
			'single-page'  => __( 'Single Page', 'advercio-visual-builder' ),
			'archive'      => __( 'Archive', 'advercio-visual-builder' ),
			'search'       => __( 'Search Results', 'advercio-visual-builder' ),
			'error-404'    => __( '404 Page', 'advercio-visual-builder' ),
			'home'         => __( 'Homepage', 'advercio-visual-builder' ),
			'popup'        => __( 'Popup', 'advercio-visual-builder' ),
			'announcement' => __( 'Announcement Bar', 'advercio-visual-builder' ),
			'sidebar'      => __( 'Sidebar', 'advercio-visual-builder' ),
			'mobile-nav'   => __( 'Mobile Navigation', 'advercio-visual-builder' ),
			'section'      => __( 'Saved Section', 'advercio-visual-builder' ),
			'component'    => __( 'Reusable Component', 'advercio-visual-builder' ),
			'page'         => __( 'Page Template', 'advercio-visual-builder' ),
		);
	}

	/**
	 * Theme Builder location types (those using display conditions).
	 *
	 * @return array<int, string>
	 */
	public static function location_types(): array {
		return array( 'header', 'footer', 'single', 'single-page', 'archive', 'search', 'error-404', 'home', 'popup', 'announcement', 'sidebar', 'mobile-nav' );
	}

	/**
	 * Register post types and meta.
	 */
	public static function register(): void {
		register_post_type(
			self::TEMPLATE,
			array(
				'labels'              => array(
					'name'          => __( 'Builder Templates', 'advercio-visual-builder' ),
					'singular_name' => __( 'Builder Template', 'advercio-visual-builder' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'query_var'           => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'author', 'revisions' ),
			)
		);
		register_post_type(
			self::SUBMISSION,
			array(
				'labels'          => array(
					'name'          => __( 'Form Submissions', 'advercio-visual-builder' ),
					'singular_name' => __( 'Form Submission', 'advercio-visual-builder' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
			)
		);
	}

	/**
	 * Template type of a template post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function type_of( int $post_id ): string {
		$type = (string) get_post_meta( $post_id, self::META_TYPE, true );
		return isset( self::template_types()[ $type ] ) ? $type : 'page';
	}
}
