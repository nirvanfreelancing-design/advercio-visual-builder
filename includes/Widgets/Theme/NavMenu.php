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
 * Navigation menu with accessible mobile toggle.
 */
final class NavMenu extends Widget {
	public function type(): string {
		return 'nav-menu';
	}
	public function title(): string {
		return __( 'Navigation Menu', 'advercio-visual-builder' );
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return 'menu';
	}
	public function keywords(): array {
		return array( 'menu', 'navigation', 'header', 'hamburger' );
	}
	public function scripts(): array {
		return array( 'nav' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'menu', 'type' => 'menu', 'label' => __( 'Menu', 'advercio-visual-builder' ), 'default' => 0 ),
			array( 'key' => 'label', 'type' => 'text', 'label' => __( 'Accessible name', 'advercio-visual-builder' ), 'default' => __( 'Main menu', 'advercio-visual-builder' ) ),
			array( 'key' => 'mobileBreakpoint', 'type' => 'select', 'label' => __( 'Collapse on', 'advercio-visual-builder' ), 'default' => 'tablet', 'options' => array( 'tablet' => __( 'Tablet and mobile', 'advercio-visual-builder' ), 'mobile' => __( 'Mobile only', 'advercio-visual-builder' ), 'none' => __( 'Never', 'advercio-visual-builder' ) ) ),
			array( 'key' => 'mobileStyle', 'type' => 'select', 'label' => __( 'Mobile menu', 'advercio-visual-builder' ), 'default' => 'dropdown', 'options' => array( 'dropdown' => __( 'Dropdown', 'advercio-visual-builder' ), 'drawer' => __( 'Side drawer', 'advercio-visual-builder' ) ) ),
			self::css_control( 'justify', __( 'Alignment', 'advercio-visual-builder' ), 'select', '.avb-menu', 'justify-content', 'enum', 'menu', array( 'flex-start', 'center', 'flex-end', 'space-between' ) ),
			self::css_control( 'itemGap', __( 'Item spacing', 'advercio-visual-builder' ), 'length', '.avb-menu', 'gap', 'length', 'menu' ),
			self::css_control( 'linkColor', __( 'Link color', 'advercio-visual-builder' ), 'color', '.avb-menu a', 'color', 'color', 'menu' ),
			self::css_control( 'linkHover', __( 'Link hover color', 'advercio-visual-builder' ), 'color', '.avb-menu a:hover,.avb-menu .current-menu-item>a', 'color', 'color', 'menu' ),
			self::css_control( 'dropdownBg', __( 'Dropdown background', 'advercio-visual-builder' ), 'color', '.sub-menu,.avb-nav-panel', 'background-color', 'color', 'menu' ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$menu_id = (int) ( $props['menu'] ?? 0 );
		if ( ! $menu_id ) {
			$locations = get_nav_menu_locations();
			$menu_id   = (int) ( $locations ? reset( $locations ) : 0 );
		}
		if ( ! $menu_id ) {
			$menus   = wp_get_nav_menus();
			$menu_id = $menus ? (int) $menus[0]->term_id : 0;
		}
		$html = $menu_id ? wp_nav_menu(
			array(
				'menu'        => $menu_id,
				'container'   => '', // No wrapper element.
				'menu_class'  => 'avb-menu',
				'echo'        => false,
				'fallback_cb' => false,
				'depth'       => 3,
			)
		) : '';
		if ( ! $html ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Create a menu in Appearance → Menus', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$panel = 'avb-nav-' . $element['id'];
		$bp    = in_array( $props['mobileBreakpoint'] ?? '', array( 'tablet', 'mobile', 'none' ), true ) ? $props['mobileBreakpoint'] : 'tablet';
		$style = 'drawer' === ( $props['mobileStyle'] ?? '' ) ? 'drawer' : 'dropdown';
		return '<nav class="avb-nav avb-nav--collapse-' . esc_attr( $bp ) . ' avb-nav--' . esc_attr( $style ) . '" aria-label="' . esc_attr( (string) ( $props['label'] ?? '' ) ) . '"><button type="button" class="avb-nav-toggle" aria-expanded="false" aria-controls="' . esc_attr( $panel ) . '">' . Icons::svg( 'menu' ) . '<span class="screen-reader-text">' . esc_html__( 'Menu', 'advercio-visual-builder' ) . '</span></button><div class="avb-nav-panel" id="' . esc_attr( $panel ) . '">' . $html . '</div></nav>';
	}
}
