<?php
/**
 * Theme Builder display conditions (pure logic, unit tested without WordPress).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\ThemeBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Condition rules, their specificity and matching.
 *
 * A request context is a plain array:
 * front_page, blog_home, singular, post_type, post_id, author_id, terms (taxonomy => ids),
 * archive, archive_kind (category|tag|author|post_type|taxonomy|date), archive_taxonomy,
 * archive_term_id, archive_author_id, archive_post_type, search, not_found.
 */
final class Conditions {

	/**
	 * Rule definitions: rule => [ label, group, base specificity, specificity with ids, accepts ids ].
	 *
	 * @return array<string, array{label:string,group:string,score:int,score_ids:int,ids:string}>
	 */
	public static function rules(): array {
		return array(
			'entire_site'      => array( 'label' => __( 'Entire website', 'advercio-visual-builder' ), 'group' => 'general', 'score' => 10, 'score_ids' => 10, 'ids' => '' ),
			'front_page'       => array( 'label' => __( 'Homepage', 'advercio-visual-builder' ), 'group' => 'general', 'score' => 80, 'score_ids' => 80, 'ids' => '' ),
			'blog_home'        => array( 'label' => __( 'Posts page (blog index)', 'advercio-visual-builder' ), 'group' => 'general', 'score' => 80, 'score_ids' => 80, 'ids' => '' ),
			'singular'         => array( 'label' => __( 'All singular', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 20, 'score_ids' => 20, 'ids' => '' ),
			'post'             => array( 'label' => __( 'Posts', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 40, 'score_ids' => 90, 'ids' => 'post' ),
			'page'             => array( 'label' => __( 'Pages', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 40, 'score_ids' => 90, 'ids' => 'page' ),
			'post_type'        => array( 'label' => __( 'Custom post type', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 40, 'score_ids' => 40, 'ids' => 'post_type' ),
			'in_category'      => array( 'label' => __( 'Posts in category', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 60, 'score_ids' => 60, 'ids' => 'category' ),
			'in_tag'           => array( 'label' => __( 'Posts with tag', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 55, 'score_ids' => 55, 'ids' => 'post_tag' ),
			'by_author'        => array( 'label' => __( 'Posts by author', 'advercio-visual-builder' ), 'group' => 'singular', 'score' => 50, 'score_ids' => 50, 'ids' => 'author' ),
			'archive'          => array( 'label' => __( 'All archives', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 20, 'score_ids' => 20, 'ids' => '' ),
			'category_archive' => array( 'label' => __( 'Category archive', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 40, 'score_ids' => 70, 'ids' => 'category' ),
			'tag_archive'      => array( 'label' => __( 'Tag archive', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 40, 'score_ids' => 70, 'ids' => 'post_tag' ),
			'author_archive'   => array( 'label' => __( 'Author archive', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 40, 'score_ids' => 70, 'ids' => 'author' ),
			'post_type_archive' => array( 'label' => __( 'Post type archive', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 50, 'score_ids' => 50, 'ids' => 'post_type' ),
			'date_archive'     => array( 'label' => __( 'Date archive', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 40, 'score_ids' => 40, 'ids' => '' ),
			'search'           => array( 'label' => __( 'Search results', 'advercio-visual-builder' ), 'group' => 'archive', 'score' => 60, 'score_ids' => 60, 'ids' => '' ),
			'not_found'        => array( 'label' => __( '404 page', 'advercio-visual-builder' ), 'group' => 'general', 'score' => 60, 'score_ids' => 60, 'ids' => '' ),
		);
	}

	/**
	 * Sanitise a list of condition rules.
	 *
	 * @param mixed $raw Raw conditions.
	 * @return array<int, array{type:string,rule:string,ids:array<int,int>,postType:string}>
	 */
	public static function sanitize( $raw ): array {
		$rules = self::rules();
		$out   = array();
		foreach ( array_slice( is_array( $raw ) ? $raw : array(), 0, 50 ) as $c ) {
			if ( ! is_array( $c ) || ! isset( $rules[ $c['rule'] ?? '' ] ) ) {
				continue;
			}
			$out[] = array(
				'type'     => 'exclude' === ( $c['type'] ?? '' ) ? 'exclude' : 'include',
				'rule'     => (string) $c['rule'],
				'ids'      => is_array( $c['ids'] ?? null ) ? array_values( array_unique( array_filter( array_map( 'absint', array_slice( $c['ids'], 0, 100 ) ) ) ) ) : array(),
				'postType' => is_string( $c['postType'] ?? null ) ? sanitize_key( $c['postType'] ) : '',
			);
		}
		return $out;
	}

	/**
	 * Specificity of a single rule if it matches the context, else 0.
	 *
	 * @param array<string, mixed> $c   Condition.
	 * @param array<string, mixed> $ctx Request context.
	 */
	public static function match( array $c, array $ctx ): int {
		$def = self::rules()[ $c['rule'] ] ?? null;
		if ( ! $def ) {
			return 0;
		}
		$ids   = array_map( 'intval', (array) ( $c['ids'] ?? array() ) );
		$score = $ids ? $def['score_ids'] : $def['score'];
		$hit   = false;
		$in    = static function ( int $value ) use ( $ids ): bool {
			return ! $ids || in_array( $value, $ids, true );
		};
		$terms = static function ( string $tax ) use ( $ctx, $ids ): bool {
			$have = array_map( 'intval', (array) ( $ctx['terms'][ $tax ] ?? array() ) );
			return $ids ? (bool) array_intersect( $ids, $have ) : (bool) $have;
		};
		switch ( $c['rule'] ) {
			case 'entire_site':
				$hit = true;
				break;
			case 'front_page':
				$hit = ! empty( $ctx['front_page'] );
				break;
			case 'blog_home':
				$hit = ! empty( $ctx['blog_home'] );
				break;
			case 'singular':
				$hit = ! empty( $ctx['singular'] );
				break;
			case 'post':
			case 'page':
				$hit = ! empty( $ctx['singular'] ) && $c['rule'] === ( $ctx['post_type'] ?? '' ) && $in( (int) ( $ctx['post_id'] ?? 0 ) );
				break;
			case 'post_type':
				$hit = ! empty( $ctx['singular'] ) && '' !== $c['postType'] && $c['postType'] === ( $ctx['post_type'] ?? '' );
				break;
			case 'in_category':
				$hit = ! empty( $ctx['singular'] ) && $terms( 'category' );
				break;
			case 'in_tag':
				$hit = ! empty( $ctx['singular'] ) && $terms( 'post_tag' );
				break;
			case 'by_author':
				$hit = ! empty( $ctx['singular'] ) && $in( (int) ( $ctx['author_id'] ?? 0 ) ) && ! empty( $ctx['author_id'] );
				break;
			case 'archive':
				$hit = ! empty( $ctx['archive'] );
				break;
			case 'category_archive':
				$hit = ! empty( $ctx['archive'] ) && 'category' === ( $ctx['archive_kind'] ?? '' ) && $in( (int) ( $ctx['archive_term_id'] ?? 0 ) );
				break;
			case 'tag_archive':
				$hit = ! empty( $ctx['archive'] ) && 'tag' === ( $ctx['archive_kind'] ?? '' ) && $in( (int) ( $ctx['archive_term_id'] ?? 0 ) );
				break;
			case 'author_archive':
				$hit = ! empty( $ctx['archive'] ) && 'author' === ( $ctx['archive_kind'] ?? '' ) && $in( (int) ( $ctx['archive_author_id'] ?? 0 ) );
				break;
			case 'post_type_archive':
				$hit = ! empty( $ctx['archive'] ) && 'post_type' === ( $ctx['archive_kind'] ?? '' ) && ( '' === $c['postType'] || $c['postType'] === ( $ctx['archive_post_type'] ?? '' ) );
				break;
			case 'date_archive':
				$hit = ! empty( $ctx['archive'] ) && 'date' === ( $ctx['archive_kind'] ?? '' );
				break;
			case 'search':
				$hit = ! empty( $ctx['search'] );
				break;
			case 'not_found':
				$hit = ! empty( $ctx['not_found'] );
				break;
		}
		return $hit ? $score : 0;
	}

	/**
	 * Evaluate a template's conditions. Returns the best include specificity, or 0
	 * when nothing includes the request or any exclusion matches.
	 *
	 * @param array<int, array<string, mixed>> $conditions Conditions.
	 * @param array<string, mixed>             $ctx        Request context.
	 */
	public static function evaluate( array $conditions, array $ctx ): int {
		$best = 0;
		foreach ( $conditions as $c ) {
			$score = self::match( $c, $ctx );
			if ( ! $score ) {
				continue;
			}
			if ( 'exclude' === $c['type'] ) {
				return 0;
			}
			$best = max( $best, $score );
		}
		return $best;
	}

	/**
	 * Pick the winning template deterministically.
	 * Order: specificity desc, priority desc, modified desc, ID desc.
	 *
	 * @param array<int, array{id:int,conditions:array<int,array<string,mixed>>,priority:int,modified:string}> $templates Candidates.
	 * @param array<string, mixed>                                                                         $ctx       Request context.
	 * @return array{winner:int,conflicts:array<int,int>}
	 */
	public static function resolve( array $templates, array $ctx ): array {
		$scored = array();
		foreach ( $templates as $t ) {
			$score = self::evaluate( $t['conditions'], $ctx );
			if ( $score ) {
				$scored[] = array( $score, (int) $t['priority'], (string) $t['modified'], (int) $t['id'] );
			}
		}
		if ( ! $scored ) {
			return array( 'winner' => 0, 'conflicts' => array() );
		}
		usort(
			$scored,
			static function ( $a, $b ) {
				return array( $b[0], $b[1], $b[2], $b[3] ) <=> array( $a[0], $a[1], $a[2], $a[3] );
			}
		);
		$conflicts = array();
		foreach ( array_slice( $scored, 1 ) as $s ) {
			if ( $s[0] === $scored[0][0] && $s[1] === $scored[0][1] ) {
				$conflicts[] = $s[3];
			}
		}
		return array( 'winner' => $scored[0][3], 'conflicts' => $conflicts );
	}

	/**
	 * All matching templates (popups and announcement bars can show several).
	 *
	 * @param array<int, array{id:int,conditions:array<int,array<string,mixed>>,priority:int,modified:string}> $templates Candidates.
	 * @param array<string, mixed>                                                                         $ctx       Request context.
	 * @return array<int, int>
	 */
	public static function all_matching( array $templates, array $ctx ): array {
		$out = array();
		foreach ( $templates as $t ) {
			if ( self::evaluate( $t['conditions'], $ctx ) ) {
				$out[] = (int) $t['id'];
			}
		}
		return $out;
	}
}
