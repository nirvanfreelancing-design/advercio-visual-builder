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
 * Text bound to WordPress data (post title, excerpt, archive title, site title…).
 */
final class ThemeText extends Widget {
	/**
	 * Configuration.
	 *
	 * @var array<string, mixed>
	 */
	private $config;
	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $config type, title, tag (dynamic tag), html (default element), icon, link (bool).
	 */
	public function __construct( array $config ) {
		$this->config = array_merge( array( 'html' => 'div', 'icon' => 'bookmark', 'link' => false ), $config );
	}
	public function type(): string {
		return (string) $this->config['type'];
	}
	public function title(): string {
		return (string) $this->config['title'];
	}
	public function category(): string {
		return 'theme';
	}
	public function icon(): string {
		return (string) $this->config['icon'];
	}
	public function controls(): array {
		return array(
			array( 'key' => 'tag', 'type' => 'select', 'label' => __( 'HTML tag', 'advercio-visual-builder' ), 'default' => (string) $this->config['html'], 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p', 'div' => 'div', 'span' => 'span' ) ),
			array( 'key' => 'linked', 'type' => 'toggle', 'label' => __( 'Link', 'advercio-visual-builder' ), 'default' => (bool) $this->config['link'] ),
			array( 'key' => 'before', 'type' => 'text', 'label' => __( 'Text before', 'advercio-visual-builder' ), 'default' => '' ),
			array( 'key' => 'fallback', 'type' => 'text', 'label' => __( 'Fallback text', 'advercio-visual-builder' ), 'default' => '' ),
			self::align_control(),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$value = \Advercio\VisualBuilder\Dynamic\DynamicContent::resolve( (string) $this->config['tag'], array(), $ctx->post_id );
		$value = is_string( $value ) && '' !== $value ? $value : (string) ( $props['fallback'] ?? '' );
		if ( '' === $value && $ctx->is_preview() ) {
			$value = $this->title();
		}
		if ( '' === $value ) {
			return '';
		}
		$text = esc_html( (string) ( $props['before'] ?? '' ) . $value );
		if ( ! empty( $props['linked'] ) ) {
			$url  = 0 === strpos( (string) $this->config['tag'], 'site_' ) ? home_url( '/' ) : ( $ctx->post_id ? (string) get_permalink( $ctx->post_id ) : '' );
			$text = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text;
		}
		$tag = $this->tag( $props['tag'] ?? 'div', array( 'h1', 'h2', 'h3', 'h4', 'p', 'div', 'span' ), 'div' );
		return '<' . $tag . ' class="avb-theme-text">' . $text . '</' . $tag . '>';
	}
}
