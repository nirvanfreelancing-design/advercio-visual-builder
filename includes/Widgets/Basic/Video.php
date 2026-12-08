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
 * Video widget (YouTube, Vimeo or self-hosted), with click-to-load embeds.
 */
final class Video extends Widget {
	public function type(): string {
		return 'video';
	}
	public function title(): string {
		return __( 'Video', 'advercio-visual-builder' );
	}
	public function icon(): string {
		return 'video';
	}
	public function keywords(): array {
		return array( 'youtube', 'vimeo', 'embed', 'mp4' );
	}
	public function scripts(): array {
		return array( 'video' );
	}
	public function controls(): array {
		return array(
			array( 'key' => 'url', 'type' => 'text', 'label' => __( 'Video URL', 'advercio-visual-builder' ), 'default' => '', 'placeholder' => 'https://www.youtube.com/watch?v=…', 'dynamic' => true ),
			array( 'key' => 'poster', 'type' => 'media', 'label' => __( 'Poster image', 'advercio-visual-builder' ) ),
			array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Accessible title', 'advercio-visual-builder' ), 'default' => __( 'Video', 'advercio-visual-builder' ) ),
			array( 'key' => 'autoplay', 'type' => 'toggle', 'label' => __( 'Muted autoplay (self-hosted)', 'advercio-visual-builder' ), 'default' => false ),
			array( 'key' => 'loop', 'type' => 'toggle', 'label' => __( 'Loop', 'advercio-visual-builder' ), 'default' => false ),
			self::css_control( 'ratio', __( 'Aspect ratio', 'advercio-visual-builder' ), 'select', '.avb-video-frame', 'aspect-ratio', 'ratio', 'video', array( '16/9', '4/3', '1/1', '9/16', '21/9' ) ),
		);
	}
	/**
	 * Parse a provider URL into an embed URL.
	 *
	 * @param string $url URL.
	 * @return array{provider:string,embed:string,id:string}
	 */
	public static function parse( string $url ): array {
		if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~', $url, $m ) ) {
			return array( 'provider' => 'youtube', 'id' => $m[1], 'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0' );
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d{5,12})~', $url, $m ) ) {
			return array( 'provider' => 'vimeo', 'id' => $m[1], 'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' );
		}
		return array( 'provider' => 'file', 'id' => '', 'embed' => $url );
	}
	public function render( array $props, array $element, RenderContext $ctx ): string {
		$url = esc_url_raw( (string) ( $props['url'] ?? '' ), array( 'http', 'https' ) );
		if ( '' === $url ) {
			return $ctx->is_preview() ? '<div class="avb-placeholder">' . esc_html__( 'Paste a YouTube, Vimeo or MP4 URL', 'advercio-visual-builder' ) . '</div>' : '';
		}
		$info  = self::parse( $url );
		$title = (string) ( $props['title'] ?? '' );
		if ( 'file' === $info['provider'] ) {
			$attrs = ' controls playsinline preload="metadata"';
			if ( ! empty( $props['autoplay'] ) ) {
				$attrs .= ' autoplay muted';
			}
			if ( ! empty( $props['loop'] ) ) {
				$attrs .= ' loop';
			}
			if ( ! empty( $props['poster']['url'] ) ) {
				$attrs .= ' poster="' . esc_url( $props['poster']['url'] ) . '"';
			}
			return '<div class="avb-video-frame"><video src="' . esc_url( $url ) . '"' . $attrs . ' aria-label="' . esc_attr( $title ) . '"></video></div>';
		}
		$poster = ! empty( $props['poster']['url'] ) ? (string) $props['poster']['url'] : ( 'youtube' === $info['provider'] ? 'https://i.ytimg.com/vi/' . $info['id'] . '/hqdefault.jpg' : '' );
		$img    = '' !== $poster ? '<img src="' . esc_url( $poster ) . '" alt="" loading="lazy" decoding="async">' : '';
		/* translators: %s: video title */
		$label = sprintf( __( 'Play video: %s', 'advercio-visual-builder' ), $title );
		return '<div class="avb-video-frame avb-video-lazy" data-embed="' . esc_url( $info['embed'] ) . '" data-title="' . esc_attr( $title ) . '">' . $img . '<button type="button" class="avb-video-play" aria-label="' . esc_attr( $label ) . '">' . Icons::svg( 'play' ) . '</button></div>';
	}
}
