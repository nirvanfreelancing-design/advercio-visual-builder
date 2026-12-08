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
 * Post content of the current post.
 */
final class PostContent extends Widget {
	public function type(): string {
		return 'post-content';
	}
	public function title(): string {
		return __( 'Post Content', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'menu';
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		if ( $ctx->is_preview() ) {
			$content = $ctx->post_id ? wp_kses_post( wpautop( (string) get_post_field( 'post_content', $ctx->post_id ) ) ) : '';
			return '<div class="avb-post-content entry-content">' . ( '' !== $content ? $content : '<p>' . esc_html__( 'The post content appears here.', 'advercio-visual-builder' ) . '</p>' ) . '</div>';
		}
		$content = \Advercio\VisualBuilder\Dynamic\DynamicContent::resolve( 'post_content', array(), $ctx->post_id );
		return '<div class="avb-post-content entry-content">' . $content . '</div>';
	}
}
