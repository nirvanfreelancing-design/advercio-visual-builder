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
 * Social icons.
 */
final class SocialIcons extends Widget {
	public const NETWORKS = array( 'facebook', 'x-twitter', 'instagram', 'youtube', 'linkedin', 'whatsapp', 'telegram', 'rss', 'mail' );
	public function type(): string {
		return 'social-icons';
	}
	public function title(): string {
		return __( 'Social Icons', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'globe';
	}
	public function keywords(): array {
		return array( 'facebook', 'twitter', 'share', 'follow' );
	}
	public function controls(): array {
		$labels = array( 'facebook' => 'Facebook', 'x-twitter' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'rss' => 'RSS', 'mail' => 'Email' );
		return array(
			array(
				'key'        => 'items',
				'type'       => 'repeater',
				'label'      => __( 'Profiles', 'advercio-visual-builder' ),
				'titleField' => 'network',
				'fields'     => array(
					array( 'key' => 'network', 'type' => 'select', 'label' => __( 'Network', 'advercio-visual-builder' ), 'default' => 'facebook', 'options' => $labels ),
					array( 'key' => 'link', 'type' => 'link', 'label' => __( 'Profile URL', 'advercio-visual-builder' ) ),
				),
				'default'    => array(
					array( '_id' => 'n1', 'network' => 'facebook', 'link' => array( 'url' => 'https://facebook.com/', 'newTab' => true, 'nofollow' => false ) ),
					array( '_id' => 'n2', 'network' => 'x-twitter', 'link' => array( 'url' => 'https://x.com/', 'newTab' => true, 'nofollow' => false ) ),
					array( '_id' => 'n3', 'network' => 'youtube', 'link' => array( 'url' => 'https://youtube.com/', 'newTab' => true, 'nofollow' => false ) ),
				),
			),
			array( 'key' => 'shape', 'type' => 'select', 'label' => __( 'Shape', 'advercio-visual-builder' ), 'default' => 'circle', 'options' => array( 'circle' => __( 'Circle', 'advercio-visual-builder' ), 'rounded' => __( 'Rounded', 'advercio-visual-builder' ), 'plain' => __( 'Plain', 'advercio-visual-builder' ) ) ),
			self::css_control( 'iconSize', __( 'Size', 'advercio-visual-builder' ), 'length', '.avb-social a', 'font-size', 'length', 'icons' ),
			self::css_control( 'iconColor', __( 'Icon color', 'advercio-visual-builder' ), 'color', '.avb-social a', 'color', 'color', 'icons' ),
			self::css_control( 'iconBg', __( 'Background', 'advercio-visual-builder' ), 'color', '.avb-social a', 'background-color', 'color', 'icons' ),
			self::css_control( 'justify', __( 'Alignment', 'advercio-visual-builder' ), 'select', '.avb-social', 'justify-content', 'enum', 'icons', array( 'flex-start', 'center', 'flex-end' ) ),
		);
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$out = '<ul class="avb-social avb-social--' . esc_attr( sanitize_html_class( (string) ( $props['shape'] ?? 'circle' ) ) ) . '">';
		foreach ( (array) ( $props['items'] ?? array() ) as $item ) {
			$net = in_array( $item['network'] ?? '', self::NETWORKS, true ) ? $item['network'] : '';
			$url = (string) ( $item['link']['url'] ?? '' );
			if ( '' === $net || '' === $url ) {
				continue;
			}
			$out .= '<li><a' . $this->link_attrs( $item['link'] ) . ' aria-label="' . esc_attr( ucfirst( str_replace( '-twitter', '', $net ) ) ) . '">' . Icons::svg( $net ) . '</a></li>';
		}
		return $out . '</ul>';
	}
}
