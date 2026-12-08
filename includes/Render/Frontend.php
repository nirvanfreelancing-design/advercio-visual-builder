<?php
/**
 * Frontend integration: content rendering, page layouts and assets.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Render;

use Advercio\VisualBuilder\Core\Settings;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Style\StyleCompiler;
use Advercio\VisualBuilder\Style\WidgetCss;

defined( 'ABSPATH' ) || exit;

/**
 * Renders builder documents on the public site.
 */
final class Frontend {

	public const TOKEN = '<!--avb-content-%d-->';

	/**
	 * Instance.
	 *
	 * @var Frontend|null
	 */
	private static $instance = null;

	/**
	 * Whether frontend assets are needed on this request.
	 *
	 * @var bool
	 */
	private $needs_assets = false;

	/**
	 * Frontend features required (scripts).
	 *
	 * @var array<string, bool>
	 */
	private $features = array();

	/**
	 * Documents already rendered (CSS printed), by ID.
	 *
	 * @var array<int, bool>
	 */
	private $printed_css = array();

	/**
	 * Singleton.
	 */
	public static function instance(): Frontend {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_filter( 'the_content', array( $this, 'mark_content' ), 1 );
		add_filter( 'the_content', array( $this, 'replace_content' ), 999999 );
		add_filter( 'template_include', array( $this, 'template_include' ), 99 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'enqueue_scripts' ), 1 );
	}

	/**
	 * Mark that frontend assets are needed.
	 */
	public function require_assets(): void {
		$this->needs_assets = true;
	}

	/**
	 * Whether the current singular post should be rendered by the builder.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function should_render( int $post_id ): bool {
		/**
		 * Filter whether the builder renders a post.
		 *
		 * @param bool $render  Whether to render.
		 * @param int  $post_id Post ID.
		 */
		return (bool) apply_filters( 'avb/frontend/should_render', $post_id > 0 && Repository::is_enabled( $post_id ) && ! post_password_required( $post_id ), $post_id );
	}

	/**
	 * Document to display: the saved one, or the current user's autosave in preview mode.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>|null
	 */
	public static function document_for( int $post_id ): ?array {
		if ( self::is_preview_request( $post_id ) ) {
			$auto = Repository::get_autosave( $post_id, get_current_user_id() );
			if ( $auto && is_array( $auto['doc'] ) ) {
				return $auto['doc'];
			}
		}
		return Repository::load( $post_id );
	}

	/**
	 * Whether this is an authorised preview of unsaved changes.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function is_preview_request( int $post_id ): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nonce verified below.
		if ( empty( $_GET['avb_preview'] ) || empty( $_GET['_avbnonce'] ) ) {
			return false;
		}
		$nonce = sanitize_text_field( wp_unslash( $_GET['_avbnonce'] ) );
		// phpcs:enable
		return (bool) wp_verify_nonce( $nonce, 'avb_preview_' . $post_id ) && current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Replace builder post content by a token at the start of the_content.
	 *
	 * @param string $content Content.
	 */
	public function mark_content( $content ) {
		$post_id = (int) get_the_ID();
		if ( ! $post_id || doing_filter( 'get_the_excerpt' ) || ! is_singular() || (int) get_queried_object_id() !== $post_id || ! self::should_render( $post_id ) ) {
			return $content;
		}
		return sprintf( self::TOKEN, $post_id );
	}

	/**
	 * Swap the token for the rendered document after all other content filters ran.
	 *
	 * @param string $content Content.
	 */
	public function replace_content( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<!--avb-content-' ) ) {
			return $content;
		}
		return (string) preg_replace_callback(
			'#(?:<p>\s*)?<!--avb-content-(\d+)-->(?:\s*</p>)?#',
			function ( $m ) {
				return $this->render_post( (int) $m[1] );
			},
			$content,
			1
		);
	}

	/**
	 * Render a builder post.
	 *
	 * @param int $post_id Post ID.
	 */
	public function render_post( int $post_id ): string {
		static $depth = 0;
		$doc = self::document_for( $post_id );
		if ( ! $doc || $depth > 3 ) {
			return '';
		}
		++$depth;
		$html = $this->render_document( $doc, $post_id, $post_id );
		--$depth;
		return $html;
	}

	/**
	 * Render a document and collect its frontend needs.
	 *
	 * @param array<string, mixed> $doc         Document.
	 * @param int                  $document_id Owning post/template ID.
	 * @param int                  $post_id     Dynamic content post ID.
	 */
	public function render_document( array $doc, int $document_id, int $post_id ): string {
		$this->needs_assets = true;
		$renderer           = new Renderer();
		$ctx                = $renderer->context( $document_id, $post_id );
		$html               = $renderer->render_document( $doc, $ctx, ! isset( $this->printed_css[ $document_id ] ) );
		$this->printed_css[ $document_id ] = true;
		foreach ( $ctx->documents as $id => $component ) {
			if ( ! isset( $this->printed_css[ $id ] ) ) {
				$this->printed_css[ $id ] = true;
				$css                      = ( new StyleCompiler() )->compile( (array) $component['elements'] );
				if ( '' !== $css ) {
					$html = '<style class="avb-css" data-avb-doc="' . (int) $id . '">' . wp_strip_all_tags( $css ) . '</style>' . $html;
				}
			}
		}
		$this->features = array_merge( $this->features, $ctx->features );
		if ( $this->features && did_action( 'wp_footer' ) === 0 ) {
			$this->enqueue_scripts();
		}
		return $html;
	}

	/**
	 * Page layouts: canvas (blank) and full width.
	 *
	 * @param string $template Template path.
	 */
	public function template_include( $template ) {
		if ( ! is_singular() ) {
			return $template;
		}
		$post_id = (int) get_queried_object_id();
		if ( ! self::should_render( $post_id ) ) {
			return $template;
		}
		$this->needs_assets = true;
		$doc                = Repository::load( $post_id );
		$layout             = (string) ( ( (array) ( $doc['settings'] ?? array() ) )['layout'] ?? 'default' );
		if ( 'canvas' === $layout ) {
			return AVB_DIR . 'templates/canvas.php';
		}
		if ( 'full-width' === $layout ) {
			return AVB_DIR . 'templates/full-width.php';
		}
		return $template;
	}

	/**
	 * Body classes.
	 *
	 * @param array<int, string> $classes Classes.
	 * @return array<int, string>
	 */
	public function body_class( $classes ) {
		if ( is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( self::should_render( $post_id ) ) {
				$classes[] = 'avb-page';
				$doc       = Repository::load( $post_id );
				$settings  = (array) ( $doc['settings'] ?? array() );
				if ( ! empty( $settings['hideTitle'] ) ) {
					$classes[] = 'avb-hide-title';
				}
				if ( ! empty( $settings['bodyClass'] ) ) {
					$classes = array_merge( $classes, explode( ' ', (string) $settings['bodyClass'] ) );
				}
			}
		}
		return $classes;
	}

	/**
	 * Enqueue frontend CSS and design tokens.
	 */
	public function enqueue(): void {
		wp_register_style( 'avb-frontend', AVB_URL . 'assets/frontend.css', array(), AVB_VERSION );
		wp_register_script( 'avb-frontend', AVB_URL . 'assets/frontend.js', array(), AVB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		if ( is_singular() && self::should_render( (int) get_queried_object_id() ) ) {
			$this->needs_assets = true;
		}
		if ( $this->needs_assets || ! empty( Settings::get()['loadFrontendCssGlobally'] ) ) {
			$this->print_styles();
		}
	}

	/**
	 * Enqueue base styles (idempotent; can run late, e.g. when a shortcode renders a template).
	 */
	public function print_styles(): void {
		if ( wp_style_is( 'avb-frontend', 'enqueued' ) ) {
			return;
		}
		if ( ! wp_style_is( 'avb-frontend', 'registered' ) ) {
			wp_register_style( 'avb-frontend', AVB_URL . 'assets/frontend.css', array(), AVB_VERSION );
		}
		wp_enqueue_style( 'avb-frontend' );
		wp_add_inline_style( 'avb-frontend', WidgetCss::responsive() . Settings::tokens_css() );
	}

	/**
	 * Enqueue the frontend runtime when interactive widgets were rendered.
	 */
	public function enqueue_scripts(): void {
		if ( ! $this->features ) {
			return;
		}
		if ( ! wp_script_is( 'avb-frontend', 'registered' ) ) {
			wp_register_script( 'avb-frontend', AVB_URL . 'assets/frontend.js', array(), AVB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
		if ( ! wp_script_is( 'avb-frontend', 'enqueued' ) ) {
			wp_enqueue_script( 'avb-frontend' );
			wp_localize_script(
				'avb-frontend',
				'avbFrontend',
				array(
					'rest'  => esc_url_raw( rest_url( 'avb/v1/' ) ),
					'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
					'i18n'  => array(
						'required' => __( 'This field is required.', 'advercio-visual-builder' ),
						'email'    => __( 'Please enter a valid email address.', 'advercio-visual-builder' ),
						'sending'  => __( 'Sending…', 'advercio-visual-builder' ),
						'close'    => __( 'Close', 'advercio-visual-builder' ),
						'prev'     => __( 'Previous slide', 'advercio-visual-builder' ),
						'next'     => __( 'Next slide', 'advercio-visual-builder' ),
						'goto'     => __( 'Go to slide %d', 'advercio-visual-builder' ),
						'pause'    => __( 'Pause ticker', 'advercio-visual-builder' ),
						'play'     => __( 'Play ticker', 'advercio-visual-builder' ),
					),
				)
			);
		}
	}
}
