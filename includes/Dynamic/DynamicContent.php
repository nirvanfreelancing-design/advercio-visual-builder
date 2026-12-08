<?php
/**
 * Dynamic content tags (WordPress data bound to widget props).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Dynamic;

use Advercio\VisualBuilder\Render\RenderContext;

defined( 'ABSPATH' ) || exit;

/**
 * Registry and resolver of dynamic content tags.
 */
final class DynamicContent {

	/**
	 * Tag definitions: key => [label, group, return type].
	 *
	 * @return array<string, array{label:string,group:string,returns:string}>
	 */
	public static function tags(): array {
		$tags = array(
			'post_title'          => array( 'label' => __( 'Post title', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'post_excerpt'        => array( 'label' => __( 'Post excerpt', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'post_content'        => array( 'label' => __( 'Post content', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'html' ),
			'post_url'            => array( 'label' => __( 'Post URL', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'url' ),
			'post_date'           => array( 'label' => __( 'Publish date', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'post_modified'       => array( 'label' => __( 'Modified date', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'post_terms'          => array( 'label' => __( 'Post terms', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'comments_count'      => array( 'label' => __( 'Comments count', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'featured_image'      => array( 'label' => __( 'Featured image', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'media' ),
			'custom_field'        => array( 'label' => __( 'Custom field', 'advercio-visual-builder' ), 'group' => 'post', 'returns' => 'text' ),
			'author_name'         => array( 'label' => __( 'Author name', 'advercio-visual-builder' ), 'group' => 'author', 'returns' => 'text' ),
			'author_bio'          => array( 'label' => __( 'Author bio', 'advercio-visual-builder' ), 'group' => 'author', 'returns' => 'text' ),
			'author_url'          => array( 'label' => __( 'Author archive URL', 'advercio-visual-builder' ), 'group' => 'author', 'returns' => 'url' ),
			'author_avatar'       => array( 'label' => __( 'Author avatar', 'advercio-visual-builder' ), 'group' => 'author', 'returns' => 'media' ),
			'archive_title'       => array( 'label' => __( 'Archive title', 'advercio-visual-builder' ), 'group' => 'archive', 'returns' => 'text' ),
			'archive_description' => array( 'label' => __( 'Archive description', 'advercio-visual-builder' ), 'group' => 'archive', 'returns' => 'text' ),
			'site_title'          => array( 'label' => __( 'Site title', 'advercio-visual-builder' ), 'group' => 'site', 'returns' => 'text' ),
			'site_tagline'        => array( 'label' => __( 'Site tagline', 'advercio-visual-builder' ), 'group' => 'site', 'returns' => 'text' ),
			'site_url'            => array( 'label' => __( 'Site URL', 'advercio-visual-builder' ), 'group' => 'site', 'returns' => 'url' ),
			'site_logo'           => array( 'label' => __( 'Site logo', 'advercio-visual-builder' ), 'group' => 'site', 'returns' => 'media' ),
			'current_date'        => array( 'label' => __( 'Current date', 'advercio-visual-builder' ), 'group' => 'site', 'returns' => 'text' ),
			'user_display_name'   => array( 'label' => __( 'Logged-in user name', 'advercio-visual-builder' ), 'group' => 'user', 'returns' => 'text' ),
			'search_query'        => array( 'label' => __( 'Search query', 'advercio-visual-builder' ), 'group' => 'archive', 'returns' => 'text' ),
		);
		/**
		 * Filter dynamic tag definitions. Custom tags must also hook `avb/dynamic/resolve`.
		 *
		 * @param array<string, array<string, string>> $tags Tags.
		 */
		return apply_filters( 'avb/dynamic/tags', $tags );
	}

	/**
	 * Apply bindings to props.
	 *
	 * @param array<string, mixed> $props    Props.
	 * @param array<string, mixed> $bindings Bindings.
	 * @param RenderContext        $ctx      Context.
	 * @return array<string, mixed>
	 */
	public static function apply( array $props, array $bindings, RenderContext $ctx ): array {
		foreach ( $bindings as $key => $binding ) {
			if ( ! is_array( $binding ) ) {
				continue;
			}
			$value = self::resolve( (string) ( $binding['tag'] ?? '' ), (array) ( $binding['settings'] ?? array() ), $ctx->post_id );
			if ( null === $value || '' === $value || array() === $value ) {
				$value = (string) ( $binding['fallback'] ?? '' );
			}
			$current = $props[ $key ] ?? null;
			if ( is_array( $current ) && array_key_exists( 'url', $current ) && is_string( $value ) ) {
				// Link or media control receiving a URL string.
				$current['url'] = $value;
				$value          = $current;
			}
			$props[ $key ] = $value;
		}
		return $props;
	}

	/**
	 * Resolve a tag. Returns a string, a media array or null.
	 *
	 * @param string               $tag      Tag key.
	 * @param array<string, mixed> $settings Tag settings.
	 * @param int                  $post_id  Context post.
	 * @return mixed
	 */
	public static function resolve( string $tag, array $settings, int $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( $post && ! self::can_read( $post ) ) {
			$post = null;
		}
		switch ( $tag ) {
			case 'post_title':
				return $post ? get_the_title( $post ) : '';
			case 'post_excerpt':
				return $post ? wp_strip_all_tags( get_the_excerpt( $post ) ) : '';
			case 'post_content':
				return $post ? self::post_content( $post ) : '';
			case 'post_url':
				return $post ? (string) get_permalink( $post ) : '';
			case 'post_date':
				return $post ? (string) get_the_date( (string) ( $settings['format'] ?? '' ), $post ) : '';
			case 'post_modified':
				return $post ? (string) get_the_modified_date( (string) ( $settings['format'] ?? '' ), $post ) : '';
			case 'post_terms':
				if ( ! $post ) {
					return '';
				}
				$tax   = sanitize_key( (string) ( $settings['taxonomy'] ?? 'category' ) );
				$terms = taxonomy_exists( $tax ) ? get_the_terms( $post, $tax ) : array();
				return is_array( $terms ) ? implode( (string) ( $settings['separator'] ?? ', ' ), wp_list_pluck( $terms, 'name' ) ) : '';
			case 'comments_count':
				return $post ? (string) get_comments_number( $post ) : '';
			case 'featured_image':
				if ( ! $post || ! has_post_thumbnail( $post ) ) {
					return null;
				}
				$id = (int) get_post_thumbnail_id( $post );
				return array(
					'id'  => $id,
					'url' => (string) wp_get_attachment_image_url( $id, 'full' ),
					'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				);
			case 'custom_field':
				$key = (string) ( $settings['key'] ?? '' );
				if ( ! $post || '' === $key || ! self::meta_allowed( $key ) ) {
					return '';
				}
				$meta = get_post_meta( $post->ID, $key, true );
				return is_scalar( $meta ) ? (string) $meta : '';
			case 'author_name':
				return $post ? get_the_author_meta( 'display_name', (int) $post->post_author ) : self::queried_author( 'display_name' );
			case 'author_bio':
				return $post ? get_the_author_meta( 'description', (int) $post->post_author ) : self::queried_author( 'description' );
			case 'author_url':
				return $post ? get_author_posts_url( (int) $post->post_author ) : '';
			case 'author_avatar':
				$author = $post ? (int) $post->post_author : 0;
				if ( ! $author ) {
					return null;
				}
				return array(
					'id'  => 0,
					'url' => (string) get_avatar_url( $author, array( 'size' => 192 ) ),
					'alt' => get_the_author_meta( 'display_name', $author ),
				);
			case 'archive_title':
				return wp_strip_all_tags( get_the_archive_title() );
			case 'archive_description':
				return wp_strip_all_tags( get_the_archive_description() );
			case 'site_title':
				return get_bloginfo( 'name' );
			case 'site_tagline':
				return get_bloginfo( 'description' );
			case 'site_url':
				return home_url( '/' );
			case 'site_logo':
				$logo = (int) get_theme_mod( 'custom_logo' );
				if ( ! $logo ) {
					return null;
				}
				return array(
					'id'  => $logo,
					'url' => (string) wp_get_attachment_image_url( $logo, 'full' ),
					'alt' => get_bloginfo( 'name' ),
				);
			case 'current_date':
				return wp_date( (string) ( $settings['format'] ?? get_option( 'date_format' ) ) );
			case 'user_display_name':
				$user = wp_get_current_user();
				return $user->exists() ? $user->display_name : '';
			case 'search_query':
				return get_search_query();
		}
		/**
		 * Resolve a custom dynamic tag.
		 *
		 * @param mixed                $value    Value (null when unresolved).
		 * @param string               $tag      Tag.
		 * @param array<string, mixed> $settings Settings.
		 * @param int                  $post_id  Post ID.
		 */
		return apply_filters( 'avb/dynamic/resolve', null, $tag, $settings, $post_id );
	}

	/**
	 * Only expose content the visitor could read anyway.
	 *
	 * @param \WP_Post $post Post.
	 */
	private static function can_read( \WP_Post $post ): bool {
		if ( 'publish' === $post->post_status && ! post_password_required( $post ) ) {
			return true;
		}
		return current_user_can( 'read_post', $post->ID );
	}

	/**
	 * Protected (underscore) meta keys are never exposed unless explicitly allowed.
	 *
	 * @param string $key Meta key.
	 */
	private static function meta_allowed( string $key ): bool {
		$allowed = ! is_protected_meta( $key, 'post' );
		/**
		 * Filter whether a meta key may be used as dynamic content.
		 *
		 * @param bool   $allowed Allowed.
		 * @param string $key     Meta key.
		 */
		return (bool) apply_filters( 'avb/dynamic/meta_allowed', $allowed, $key );
	}

	/**
	 * Author meta on author archives.
	 *
	 * @param string $field Field.
	 */
	private static function queried_author( string $field ): string {
		if ( is_author() ) {
			$author = get_queried_object();
			if ( $author instanceof \WP_User ) {
				return (string) get_the_author_meta( $field, $author->ID );
			}
		}
		return '';
	}

	/**
	 * Post content with recursion protection.
	 *
	 * @param \WP_Post $post Post.
	 */
	private static function post_content( \WP_Post $post ): string {
		static $rendering = array();
		if ( isset( $rendering[ $post->ID ] ) ) {
			return '';
		}
		$rendering[ $post->ID ] = true;
		$content                = apply_filters( 'the_content', get_post_field( 'post_content', $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		unset( $rendering[ $post->ID ] );
		return (string) $content;
	}
}
