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
 * Heading widget.
 */
final class Heading extends Widget {
	public function type(): string {
		return 'heading';
	}
	public function title(): string {
		return __( 'Heading', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'bookmark';
	}
	public function keywords(): array {
		return array( 'title', 'h1', 'h2', 'headline' );
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'text', 'type' => 'textarea', 'label' => __( 'Title', 'advercio-visual-builder' ), 'default' => __( 'Add your heading', 'advercio-visual-builder' ), 'dynamic' => true, 'inline' => true ),
			array( 'key' => 'tag', 'type' => 'select', 'label' => __( 'HTML tag', 'advercio-visual-builder' ), 'default' => 'h2', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'p' => 'p', 'div' => 'div', 'span' => 'span' ) ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ), 'dynamic' => true ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$tag  = $this->tag( $props['tag'] ?? 'h2', array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), 'h2' );
		$text = esc_html( (string) ( $props['text'] ?? '' ) );
		if ( '' === $text ) {
			return '';
		}
		$link = $this->link_attrs( $props['link'] ?? null );
		if ( '' !== $link ) {
			$text = '<a' . $link . '>' . $text . '</a>';
		}
		return '<' . $tag . ' class="avb-heading-title">' . nl2br( $text ) . '</' . $tag . '>';
	}
}
