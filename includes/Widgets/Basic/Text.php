<?php
/**
 * Basic widget.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Basic;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;

/**
 * Rich text widget.
 */
final class Text extends Widget {
	public function type(): string {
		return 'text';
	}
	public function title(): string {
		return __( 'Text', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'menu';
	}
	public function keywords(): array {
		return array( 'paragraph', 'editor', 'content', 'rich' );
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'content', 'type' => 'richtext', 'label' => __( 'Content', 'advercio-visual-builder' ), 'default' => '<p>' . __( 'Write something meaningful. Double-click to edit this text directly on the canvas.', 'advercio-visual-builder' ) . '</p>', 'dynamic' => true, 'inline' => true ),
			self::css_control( 'columns', __( 'Columns', 'advercio-visual-builder' ), 'number', '.avb-text-content', 'column-count', 'integer', 'content' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$content = wp_kses_post( (string) ( $props['content'] ?? '' ) );
		return '' === trim( $content ) ? '' : '<div class="avb-text-content">' . $content . '</div>';
	}
}
