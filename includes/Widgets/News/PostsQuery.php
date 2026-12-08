<?php
/**
 * Builds safe WP_Query arguments for news/posts widgets.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\News;

use Advercio\VisualBuilder\Render\RenderContext;

defined( 'ABSPATH' ) || exit;

/**
 * Posts query builder.
 */
final class PostsQuery {

	/**
	 * Post IDs already displayed on this request (for "avoid duplicates").
	 *
	 * @var array<int, int>
	 */
	private static $displayed = array();

	/**
	 * Reset displayed IDs (tests).
	 */
	public static function reset(): void {
		self::$displayed = array();
	}

	/**
	 * Build WP_Query args from a sanitised query definition.
	 *
	 * @param array<string, mixed> $q       Query definition.
	 * @param int                  $post_id Current post ID.
	 * @return array<string, mixed>|null Null for the "current" (main query) source.
	 */
	public static function args( array $q, int $post_id ): ?array {
		$post_type = (string) ( $q['postType'] ?? 'post' );
		$pto       = get_post_type_object( $post_type );
		if ( ! $pto || ! $pto->public ) {
			$post_type = 'post';
		}
		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => (int) ( $q['count'] ?? 6 ),
			'offset'              => (int) ( $q['offset'] ?? 0 ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'has_password'        => false,
			'orderby'             => (string) ( $q['orderby'] ?? 'date' ),
			'order'               => (string) ( $q['order'] ?? 'DESC' ),
		);
		$exclude = array();
		if ( ! empty( $q['excludeCurrent'] ) && $post_id ) {
			$exclude[] = $post_id;
		}
		if ( ! empty( $q['avoidDuplicates'] ) ) {
			$exclude = array_merge( $exclude, self::$displayed );
		}
		switch ( $q['source'] ?? 'latest' ) {
			case 'current':
				return null;
			case 'category':
				$args['category__in'] = (array) ( $q['categories'] ?? array() );
				break;
			case 'tag':
				$args['tag__in'] = (array) ( $q['tags'] ?? array() );
				break;
			case 'ids':
				$args['post__in'] = $q['ids'] ? (array) $q['ids'] : array( 0 );
				$args['orderby']  = 'post__in';
				break;
			case 'author':
				$args['author'] = (int) ( $q['author'] ?? 0 );
				break;
			case 'sticky':
				$sticky           = get_option( 'sticky_posts', array() );
				$args['post__in'] = $sticky ? array_map( 'intval', (array) $sticky ) : array( 0 );
				break;
			case 'related':
				if ( $post_id ) {
					$cats = wp_get_post_categories( $post_id );
					$tags = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
					if ( $cats || $tags ) {
						$args['tax_query'] = array( 'relation' => 'OR' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						if ( $cats ) {
							$args['tax_query'][] = array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats );
						}
						if ( $tags ) {
							$args['tax_query'][] = array( 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tags );
						}
					}
					$exclude[] = $post_id;
				}
				break;
			case 'trending':
				$args['orderby']    = 'comment_count';
				$args['order']      = 'DESC';
				$args['date_query'] = array( array( 'after' => ( (int) ( $q['days'] ?: 7 ) ) . ' days ago' ) );
				break;
			case 'popular':
				/**
				 * Meta key holding view counts (e.g. provided by a news or statistics plugin).
				 *
				 * @param string $key Meta key ('' = use comment count).
				 */
				$meta_key = (string) apply_filters( 'avb/news/views_meta_key', (string) ( $q['metaKey'] ?? '' ) );
				if ( '' !== $meta_key ) {
					$args['meta_key'] = $meta_key; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					$args['orderby']  = 'meta_value_num';
				} else {
					$args['orderby'] = 'comment_count';
				}
				$args['order'] = 'DESC';
				if ( ! empty( $q['days'] ) ) {
					$args['date_query'] = array( array( 'after' => ( (int) $q['days'] ) . ' days ago' ) );
				}
				break;
		}
		if ( ! empty( $q['format'] ) ) {
			$args['tax_query']   = isset( $args['tax_query'] ) ? array( 'relation' => 'AND', $args['tax_query'] ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			$args['tax_query'][] = array( 'taxonomy' => 'post_format', 'field' => 'slug', 'terms' => array( 'post-format-' . $q['format'] ) );
		}
		if ( $exclude ) {
			$args['post__not_in'] = array_values( array_unique( array_map( 'intval', $exclude ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}
		/**
		 * Filter the query arguments of news/posts widgets.
		 *
		 * @param array<string, mixed> $args    WP_Query arguments.
		 * @param array<string, mixed> $q       Widget query definition.
		 * @param int                  $post_id Current post ID.
		 */
		return apply_filters( 'avb/posts/query_args', $args, $q, $post_id );
	}

	/**
	 * Fetch posts.
	 *
	 * @param array<string, mixed> $q   Query definition.
	 * @param RenderContext        $ctx Context.
	 * @return array<int, \WP_Post>
	 */
	public static function posts( array $q, RenderContext $ctx ): array {
		$args = self::args( $q, $ctx->post_id );
		if ( null === $args ) {
			global $wp_query;
			$posts = ( $wp_query instanceof \WP_Query && ! $ctx->is_preview() ) ? $wp_query->posts : array();
			if ( ! $posts && $ctx->is_preview() ) {
				$posts = get_posts( array( 'numberposts' => (int) ( $q['count'] ?? 6 ), 'post_status' => 'publish' ) );
			}
		} else {
			$posts = ( new \WP_Query( $args ) )->posts;
		}
		$posts = array_values(
			array_filter(
				(array) $posts,
				static function ( $p ) {
					return $p instanceof \WP_Post;
				}
			)
		);
		foreach ( $posts as $p ) {
			self::$displayed[] = (int) $p->ID;
		}
		return $posts;
	}
}
