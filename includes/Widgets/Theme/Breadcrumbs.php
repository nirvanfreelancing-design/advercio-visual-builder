<?php
/**
 * Theme Builder widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Theme;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
/**
 * Breadcrumbs with BreadcrumbList structured data.
 */
final class Breadcrumbs extends Widget {
	public function type(): string {
		return 'breadcrumbs';
	}
	public function title(): string {
		return __( 'Breadcrumbs', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'chevron-right';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'homeLabel', 'type' => 'text', 'label' => __( 'Home label', 'advercio-visual-builder' ), 'default' => __( 'Home', 'advercio-visual-builder' ) ),
			array( 'key' => 'schema', 'type' => 'toggle', 'label' => __( 'Structured data', 'advercio-visual-builder' ), 'default' => true ),
		);
	}
	/**
	 * Build the trail.
	 *
	 * @param RenderContext $ctx   Context.
	 * @param string        $home  Home label.
	 * @return array<int, array{0:string,1:string}>
	 */
	private function trail( RenderContext $ctx, string $home ): array {
		$trail = array( array( $home, home_url( '/' ) ) );
		if ( $ctx->post_id && ( is_singular() || $ctx->is_preview() ) ) {
			$post = get_post( $ctx->post_id );
			if ( $post ) {
				if ( 'post' === $post->post_type ) {
					$cats = get_the_category( $post->ID );
					if ( $cats ) {
						foreach ( array_reverse( get_ancestors( $cats[0]->term_id, 'category' ) ) as $anc ) {
							$term = get_term( $anc, 'category' );
							if ( $term instanceof \WP_Term ) {
								$trail[] = array( $term->name, (string) get_term_link( $term ) );
							}
						}
						$trail[] = array( $cats[0]->name, (string) get_category_link( $cats[0] ) );
					}
				} else {
					foreach ( array_reverse( get_post_ancestors( $post ) ) as $anc ) {
						$trail[] = array( get_the_title( $anc ), (string) get_permalink( $anc ) );
					}
				}
				$trail[] = array( get_the_title( $post ), '' );
			}
		} elseif ( is_archive() ) {
			$trail[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		} elseif ( is_search() ) {
			/* translators: %s: search query */
			$trail[] = array( sprintf( __( 'Search: %s', 'advercio-visual-builder' ), get_search_query() ), '' );
		} elseif ( is_404() ) {
			$trail[] = array( __( 'Page not found', 'advercio-visual-builder' ), '' );
		}
		return $trail;
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$trail = $this->trail( $ctx, (string) ( $props['homeLabel'] ?? __( 'Home', 'advercio-visual-builder' ) ) );
		$items = '';
		$ld    = array();
		$last  = count( $trail ) - 1;
		foreach ( $trail as $i => $crumb ) {
			$items .= '<li>' . ( $i < $last && '' !== $crumb[1] ? '<a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $crumb[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $crumb[0] ) . '</span>' ) . '</li>';
			$ld[]   = array_filter( array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1] ) );
		}
		$out = '<nav class="avb-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'advercio-visual-builder' ) . '"><ol>' . $items . '</ol></nav>';
		if ( ! empty( $props['schema'] ) && ! $ctx->is_preview() ) {
			$out .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ld ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script>';
		}
		return $out;
	}
}
