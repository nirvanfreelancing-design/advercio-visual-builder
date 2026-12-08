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
 * Post meta line (author, date, categories, comments, reading time).
 */
final class PostMeta extends Widget {
	public function type(): string {
		return 'post-meta';
	}
	public function title(): string {
		return __( 'Post Meta', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'calendar';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'author', 'type' => 'toggle', 'label' => __( 'Author', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'date', 'type' => 'toggle', 'label' => __( 'Published date', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'modified', 'type' => 'toggle', 'label' => __( 'Updated date', 'advercio-visual-builder' ), 'default' => false ),
			array( 'key' => 'categories', 'type' => 'toggle', 'label' => __( 'Categories', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'tags', 'type' => 'toggle', 'label' => __( 'Tags', 'advercio-visual-builder' ), 'default' => false ),
			array( 'key' => 'comments', 'type' => 'toggle', 'label' => __( 'Comments', 'advercio-visual-builder' ), 'default' => false ),
			array( 'key' => 'readingTime', 'type' => 'toggle', 'label' => __( 'Reading time', 'advercio-visual-builder' ), 'default' => true ),
			self::css_control( 'justify', __( 'Alignment', 'advercio-visual-builder' ), 'select', '.avb-meta', 'justify-content', 'enum', 'meta', array( 'flex-start', 'center', 'flex-end' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$id = $ctx->post_id;
		if ( ! $id ) {
			return $ctx->is_preview() ? '<div class="avb-meta"><span>' . esc_html__( 'Author · Date · Category', 'advercio-visual-builder' ) . '</span></div>' : '';
		}
		$post  = get_post( $id );
		$items = array();
		if ( ! $post ) {
			return '';
		}
		if ( ! empty( $props['author'] ) ) {
			$items[] = Icons::svg( 'user' ) . '<a href="' . esc_url( get_author_posts_url( (int) $post->post_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', (int) $post->post_author ) ) . '</a>';
		}
		if ( ! empty( $props['date'] ) ) {
			$items[] = Icons::svg( 'calendar' ) . '<time datetime="' . esc_attr( (string) get_the_date( DATE_W3C, $post ) ) . '">' . esc_html( (string) get_the_date( '', $post ) ) . '</time>';
		}
		if ( ! empty( $props['modified'] ) ) {
			/* translators: %s: date */
			$items[] = '<time datetime="' . esc_attr( (string) get_the_modified_date( DATE_W3C, $post ) ) . '">' . esc_html( sprintf( __( 'Updated %s', 'advercio-visual-builder' ), get_the_modified_date( '', $post ) ) ) . '</time>';
		}
		if ( ! empty( $props['categories'] ) ) {
			$list = get_the_category_list( ', ', '', $id );
			if ( $list ) {
				$items[] = $list;
			}
		}
		if ( ! empty( $props['tags'] ) ) {
			$list = get_the_tag_list( '', ', ', '', $id );
			if ( is_string( $list ) && '' !== $list ) {
				$items[] = $list;
			}
		}
		if ( ! empty( $props['comments'] ) ) {
			/* translators: %d: comments */
			$items[] = Icons::svg( 'quote' ) . esc_html( sprintf( _n( '%d comment', '%d comments', (int) get_comments_number( $post ), 'advercio-visual-builder' ), (int) get_comments_number( $post ) ) );
		}
		if ( ! empty( $props['readingTime'] ) ) {
			$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $post->post_content ) ) ) ?: array() );
			/* translators: %d: minutes */
			$items[] = Icons::svg( 'clock' ) . esc_html( sprintf( __( '%d min read', 'advercio-visual-builder' ), max( 1, (int) ceil( $words / 220 ) ) ) );
		}
		return '<div class="avb-meta"><span>' . implode( '</span><span>', $items ) . '</span></div>';
	}
}
