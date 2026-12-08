<?php
/**
 * News widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\News;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;
/**
 * Author profile box (current post author or a chosen user).
 */
final class AuthorProfile extends Widget {
	public function type(): string {
		return 'author-profile';
	}
	public function title(): string {
		return __( 'Author Profile', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'news';
	}
	public function icon(): string {
		return 'user';
	}
	public function keywords(): array {
		return array( 'byline', 'writer', 'journalist', 'bio' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'source', 'type' => 'select', 'label' => __( 'Author', 'advercio-visual-builder' ), 'default' => 'current', 'options' => array( 'current' => __( 'Current post author', 'advercio-visual-builder' ), 'user' => __( 'Specific user', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'userId', 'type' => 'number', 'label' => __( 'User ID', 'advercio-visual-builder' ), 'default' => 0, 'min' => 0, 'condition' => array( 'source' => 'user' ) ),
			array( 'key' => 'showBio', 'type' => 'toggle', 'label' => __( 'Biography', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'showLink', 'type' => 'toggle', 'label' => __( 'Link to all stories', 'advercio-visual-builder' ), 'default' => true ),
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Label', 'advercio-visual-builder' ), 'default' => __( 'Written by', 'advercio-visual-builder' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$user_id = 0;
		if ( 'user' === ( $props['source'] ?? '' ) ) {
			$user_id = (int) ( $props['userId'] ?? 0 );
		} elseif ( $ctx->post_id ) {
			$user_id = (int) get_post_field( 'post_author', $ctx->post_id );
		} elseif ( is_author() ) {
			$user_id = (int) get_queried_object_id();
		}
		if ( ! $user_id || ! get_userdata( $user_id ) || ! count_user_posts( $user_id, 'post', true ) ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Author profile (shows the post author on the live site)', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$name  = get_the_author_meta( 'display_name', $user_id );
		$bio   = ! empty( $props['showBio'] ) ? get_the_author_meta( 'description', $user_id ) : '';
		$url   = get_author_posts_url( $user_id );
		$label = (string) ( $props['label'] ?? '' );
		return '<div class="avb-author-box">' . get_avatar( $user_id, 96, '', '', array( 'class' => 'avb-author-avatar', 'loading' => 'lazy' ) ) . '<div class="avb-author-body">' . ( '' !== $label ? '<span class="avb-eyebrow">' . esc_html( $label ) . '</span>' : '' ) . '<h3 class="avb-author-name"><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></h3>' . ( '' !== $bio ? '<p class="avb-author-bio">' . esc_html( $bio ) . '</p>' : '' ) . ( ! empty( $props['showLink'] ) ? '<a class="avb-section-more" href="' . esc_url( $url ) . '">' . esc_html__( 'More stories', 'advercio-visual-builder' ) . Icons::svg( 'chevron-right' ) . '</a>' : '' ) . '</div></div>';
	}
}
