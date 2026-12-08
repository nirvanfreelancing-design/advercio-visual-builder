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
 * Icon widget.
 */
final class Icon extends Widget {
	public function type(): string {
		return 'icon';
	}
	public function title(): string {
		return __( 'Icon', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'star';
	}
	public function preview(): string {
		return 'client';
	}
	public function controls(): array {
		return array(
			array( 'key' => 'icon', 'type' => 'icon', 'label' => __( 'Icon', 'advercio-visual-builder' ), 'default' => 'star' ),
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Accessible label', 'advercio-visual-builder' ), 'help' => __( 'Leave empty if the icon is decorative.', 'advercio-visual-builder' ) ),
			array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Link', 'advercio-visual-builder' ) ),
			self::align_control(),
			self::css_control( 'iconSize', __( 'Size', 'advercio-visual-builder' ), 'length', '.avb-icon', 'font-size', 'length', 'icon' ),
			self::css_control( 'iconColor', __( 'Color', 'advercio-visual-builder' ), 'color', '.avb-icon', 'color', 'color', 'icon' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$svg  = Icons::svg( (string) ( $props['icon'] ?? '' ), (string) ( $props['label'] ?? '' ) );
		$link = $this->link_attrs( $props['link'] ?? null );
		return '' !== $link ? '<a' . $link . ' class="avb-icon-link">' . $svg . '</a>' : $svg;
	}
}
