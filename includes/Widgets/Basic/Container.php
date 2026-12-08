<?php
/**
 * Container: flexbox/grid layout element holding children.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Widgets\Basic;

use Advercio\VisualBuilder\Render\RenderContext;
use Advercio\VisualBuilder\Widgets\Widget;

defined( 'ABSPATH' ) || exit;

/**
 * Container widget.
 */
final class Container extends Widget {

	public const TAGS = array( 'div', 'section', 'header', 'footer', 'main', 'article', 'aside', 'nav', 'a' );

	public function type(): string {
		return 'container';
	}

	public function title(): string {
		return __( 'Container', 'advercio-visual-builder' );
	}

	public function category(): string {
		return 'layout';
	}

	public function icon(): string {
		return 'home';
	}

	public function keywords(): array {
		return array( 'section', 'row', 'column', 'flex', 'grid', 'layout' );
	}

	public function is_container(): bool {
		return true;
	}

	public function preview(): string {
		return 'client';
	}

	public function wrapper_tag( array $props ): string {
		$tag = $this->tag( $props['tag'] ?? 'div', self::TAGS, 'div' );
		return ( 'a' === $tag && empty( $props['link']['url'] ) ) ? 'div' : $tag;
	}

	public function wrapper_attrs( array $props ): string {
		return 'a' === $this->wrapper_tag( $props ) ? $this->link_attrs( $props['link'] ?? null ) : '';
	}

	public function controls(): array {
		return array(
			array(
				'key'     => 'contentWidth',
				'type'    => 'select',
				'label'   => __( 'Content width', 'advercio-visual-builder' ),
				'section' => 'layout',
				'tab'     => 'layout',
				'default' => 'full',
				'options' => array(
					'boxed' => __( 'Boxed', 'advercio-visual-builder' ),
					'full'  => __( 'Full width', 'advercio-visual-builder' ),
				),
			),
			self::css_control( 'boxedWidth', __( 'Boxed width', 'advercio-visual-builder' ), 'length', '', '--avb-boxed-width', 'length', 'layout' ),
			array(
				'key'     => 'tag',
				'type'    => 'select',
				'label'   => __( 'HTML tag', 'advercio-visual-builder' ),
				'section' => 'advanced',
				'tab'     => 'advanced',
				'default' => 'div',
				'options' => array_combine( self::TAGS, self::TAGS ),
			),
			array(
				'key'       => 'link',
				'type'      => 'link',
				'label'     => __( 'Link', 'advercio-visual-builder' ),
				'section'   => 'advanced',
				'tab'       => 'advanced',
				'condition' => array( 'tag' => 'a' ),
			),
			array(
				'key'     => 'background',
				'type'    => 'media',
				'label'   => __( 'Background image', 'advercio-visual-builder' ),
				'section' => 'background',
				'tab'     => 'style',
				'dynamic' => true,
			),
			self::css_control( 'overlayColor', __( 'Overlay color', 'advercio-visual-builder' ), 'color', '>.avb-overlay', 'background-color', 'color', 'background' ),
			self::css_control( 'overlayOpacity', __( 'Overlay opacity', 'advercio-visual-builder' ), 'number', '>.avb-overlay', 'opacity', 'number', 'background' ),
		);
	}

	public function default_style(): array {
		return array(
			'desktop' => array(
				'display'       => 'flex',
				'flexDirection' => 'column',
				'gap'           => '20px',
				'padding'       => '20px',
			),
		);
	}

	public function render( array $props, array $element, RenderContext $ctx ): string {
		$bg = '';
		if ( ! empty( $props['background']['url'] ) || ! empty( $props['background']['id'] ) ) {
			$bg = '<div class="avb-bg" aria-hidden="true">' . $this->image_html( $props['background'], 'full', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div><div class="avb-overlay" aria-hidden="true"></div>';
		}
		$children = $ctx->children( $element );
		if ( 'boxed' === ( $props['contentWidth'] ?? 'full' ) ) {
			$children = '<div class="avb-container-inner">' . $children . '</div>';
		}
		return $bg . $children;
	}
}
