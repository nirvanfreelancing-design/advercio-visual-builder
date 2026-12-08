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
 * Previous / next post links.
 */
final class PostNavigation extends Widget {
	public function type(): string {
		return 'post-navigation';
	}
	public function title(): string {
		return __( 'Post Navigation', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'arrow-right';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'sameCategory', 'type' => 'toggle', 'label' => __( 'Stay in the same category', 'advercio-visual-builder' ), 'default' => false ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		if ( ! $ctx->post_id ) {
			return '';
		}
		global $post;
		$backup = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$post   = get_post( $ctx->post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$same   = ! empty( $props['sameCategory'] );
		$prev   = get_previous_post( $same );
		$next   = get_next_post( $same );
		$post   = $backup; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$out    = '';
		if ( $prev instanceof \WP_Post ) {
			$out .= '<a class="avb-postnav-prev" href="' . esc_url( (string) get_permalink( $prev ) ) . '" rel="prev"><span class="avb-eyebrow">' . esc_html__( 'Previous', 'advercio-visual-builder' ) . '</span><strong>' . esc_html( get_the_title( $prev ) ) . '</strong></a>';
		}
		if ( $next instanceof \WP_Post ) {
			$out .= '<a class="avb-postnav-next" href="' . esc_url( (string) get_permalink( $next ) ) . '" rel="next"><span class="avb-eyebrow">' . esc_html__( 'Next', 'advercio-visual-builder' ) . '</span><strong>' . esc_html( get_the_title( $next ) ) . '</strong></a>';
		}
		return '' === $out ? '' : '<nav class="avb-postnav" aria-label="' . esc_attr__( 'Post navigation', 'advercio-visual-builder' ) . '">' . $out . '</nav>';
	}
}
