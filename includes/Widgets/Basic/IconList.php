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
 * Icon list widget.
 */
final class IconList extends Widget {
	public function type(): string {
		return 'icon-list';
	}
	public function title(): string {
		return __( 'List', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'check-circle';
	}
	public function keywords(): array {
		return array( 'bullet', 'features', 'checklist' );
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array(
				'key'        => 'items',
				'type'       => 'repeater',
				'label'      => __( 'Items', 'advercio-visual-builder' ),
				'titleField' => 'text',
				'fields'     => array(
					array( 'key' => 'text', 'type' => 'text', 'label' => __( 'Text', 'advercio-visual-builder' ), 'default' => __( 'List item', 'advercio-visual-builder' ) ),
					array( 'key' => 'icon', 'type' => 'icon', 'label' => __( 'Icon', 'advercio-visual-builder' ), 'default' => 'check' ),
					array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ) ),
				),
				'default'    => array(
					array( '_id' => 'a1', 'text' => __( 'First item', 'advercio-visual-builder' ), 'icon' => 'check' ),
					array( '_id' => 'a2', 'text' => __( 'Second item', 'advercio-visual-builder' ), 'icon' => 'check' ),
					array( '_id' => 'a3', 'text' => __( 'Third item', 'advercio-visual-builder' ), 'icon' => 'check' ),
				),
			),
			array( 'key' => 'ordered', 'type' => 'toggle', 'label' => __( 'Numbered list', 'advercio-visual-builder' ), 'default' => false ),
			self::css_control( 'iconColor', __( 'Icon color', 'advercio-visual-builder' ), 'color', '.avb-icon', 'color', 'color', 'list' ),
			self::css_control( 'itemGap', __( 'Space between', 'advercio-visual-builder' ), 'length', '.avb-list', 'gap', 'length', 'list' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$tag   = empty( $props['ordered'] ) ? 'ul' : 'ol';
		$items = '';
		foreach ( (array) ( $props['items'] ?? array() ) as $item ) {
			$body = Icons::svg( (string) ( $item['icon'] ?? '' ) ) . '<span>' . esc_html( (string) ( $item['text'] ?? '' ) ) . '</span>';
			$link = $this->link_attrs( $item['link'] ?? null );
			$items .= '<li>' . ( '' !== $link ? '<a' . $link . '>' . $body . '</a>' : $body ) . '</li>';
		}
		return '<' . $tag . ' class="avb-list">' . $items . '</' . $tag . '>';
	}
}
