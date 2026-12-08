<?php
/**
 * Theme Builder runtime: resolves templates for the current request and
 * injects them into classic and block themes.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\ThemeBuilder;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Render\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Theme Builder integration.
 */
final class Integration {

	/**
	 * Instance.
	 *
	 * @var Integration|null
	 */
	private static $instance = null;

	/**
	 * Resolved template IDs by location.
	 *
	 * @var array<string, int>
	 */
	private $resolved = array();

	/**
	 * Matching popups / announcements.
	 *
	 * @var array<string, array<int, int>>
	 */
	private $multi = array();

	/**
	 * Whether resolution ran.
	 *
	 * @var bool
	 */
	private $ready = false;

	/**
	 * Singleton.
	 */
	public static function instance(): Integration {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'resolve' ), 5 );
		add_filter( 'template_include', array( $this, 'template_include' ), 100 );
		add_action( 'get_header', array( $this, 'replace_header' ), 1 );
		add_action( 'get_footer', array( $this, 'replace_footer' ), 1 );
		add_filter( 'render_block_core/template-part', array( $this, 'replace_block_part' ), 10, 2 );
		add_action( 'wp_body_open', array( $this, 'render_announcements' ), 5 );
		add_action( 'wp_footer', array( $this, 'render_popups' ), 5 );
		add_shortcode( 'avb_template', array( $this, 'shortcode' ) );
		add_action( 'save_post_' . PostTypes::TEMPLATE, array( self::class, 'flush_cache' ) );
		add_action( 'deleted_post', array( self::class, 'flush_cache' ) );
	}

	/**
	 * Request context for condition matching.
	 *
	 * @return array<string, mixed>
	 */
	public static function request_context(): array {
		$ctx = array(
			'front_page' => is_front_page(),
			'blog_home'  => is_home(),
			'singular'   => is_singular(),
			'archive'    => is_archive(),
			'search'     => is_search(),
			'not_found'  => is_404(),
			'terms'      => array(),
		);
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$ctx['post_type'] = $post->post_type;
				$ctx['post_id']   = $post->ID;
				$ctx['author_id'] = (int) $post->post_author;
				foreach ( array( 'category', 'post_tag' ) as $tax ) {
					$ids                  = wp_get_post_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
					$ctx['terms'][ $tax ] = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
				}
			}
		} elseif ( is_category() ) {
			$ctx['archive_kind']    = 'category';
			$ctx['archive_term_id'] = (int) get_queried_object_id();
		} elseif ( is_tag() ) {
			$ctx['archive_kind']    = 'tag';
			$ctx['archive_term_id'] = (int) get_queried_object_id();
		} elseif ( is_author() ) {
			$ctx['archive_kind']      = 'author';
			$ctx['archive_author_id'] = (int) get_queried_object_id();
		} elseif ( is_post_type_archive() ) {
			$ctx['archive_kind']      = 'post_type';
			$pt                       = get_query_var( 'post_type' );
			$ctx['archive_post_type'] = is_array( $pt ) ? (string) reset( $pt ) : (string) $pt;
		} elseif ( is_tax() ) {
			$ctx['archive_kind']     = 'taxonomy';
			$ctx['archive_term_id']  = (int) get_queried_object_id();
		} elseif ( is_date() ) {
			$ctx['archive_kind'] = 'date';
		}
		/**
		 * Filter the Theme Builder request context.
		 *
		 * @param array<string, mixed> $ctx Context.
		 */
		return apply_filters( 'avb/theme_builder/context', $ctx );
	}

	/**
	 * Published Theme Builder templates by type.
	 *
	 * @return array<string, array<int, array{id:int,conditions:array<int,array<string,mixed>>,priority:int,modified:string}>>
	 */
	public static function templates(): array {
		$cached = wp_cache_get( 'templates', 'avb' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$posts = get_posts(
			array(
				'post_type'        => PostTypes::TEMPLATE,
				'post_status'      => 'publish',
				'numberposts'      => 200,
				'suppress_filters' => false,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => PostTypes::META_TYPE,
						'value'   => PostTypes::location_types(),
						'compare' => 'IN',
					),
				),
			)
		);
		$out = array();
		foreach ( $posts as $p ) {
			$conditions = Conditions::sanitize( json_decode( (string) get_post_meta( $p->ID, PostTypes::META_CONDITIONS, true ), true ) );
			if ( ! $conditions ) {
				continue;
			}
			$out[ PostTypes::type_of( $p->ID ) ][] = array(
				'id'         => (int) $p->ID,
				'conditions' => $conditions,
				'priority'   => (int) get_post_meta( $p->ID, PostTypes::META_PRIORITY, true ),
				'modified'   => (string) $p->post_modified_gmt,
			);
		}
		wp_cache_set( 'templates', $out, 'avb', HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Clear the template cache.
	 */
	public static function flush_cache(): void {
		wp_cache_delete( 'templates', 'avb' );
	}

	/**
	 * Locations to try for the main content of this request, in order.
	 *
	 * @return array<int, string>
	 */
	public static function content_locations(): array {
		if ( is_404() ) {
			return array( 'error-404' );
		}
		if ( is_search() ) {
			return array( 'search', 'archive' );
		}
		$locations = array();
		if ( is_front_page() ) {
			$locations[] = 'home';
		}
		if ( is_singular() ) {
			$locations[] = is_page() ? 'single-page' : 'single';
		} elseif ( is_archive() || is_home() ) {
			$locations[] = 'archive';
		}
		return $locations;
	}

	/**
	 * Resolve templates for this request.
	 */
	public function resolve(): void {
		if ( $this->ready || is_admin() || wp_doing_ajax() || is_feed() || is_embed() ) {
			return;
		}
		$this->ready = true;
		$templates   = self::templates();
		if ( ! $templates ) {
			return;
		}
		$ctx = self::request_context();
		foreach ( array( 'header', 'footer', 'sidebar' ) as $loc ) {
			$this->resolved[ $loc ] = Conditions::resolve( $templates[ $loc ] ?? array(), $ctx )['winner'];
		}
		foreach ( self::content_locations() as $loc ) {
			$winner = Conditions::resolve( $templates[ $loc ] ?? array(), $ctx )['winner'];
			if ( $winner ) {
				$this->resolved['content'] = $winner;
				break;
			}
		}
		foreach ( array( 'popup', 'announcement', 'mobile-nav' ) as $loc ) {
			$this->multi[ $loc ] = Conditions::all_matching( $templates[ $loc ] ?? array(), $ctx );
		}
		if ( array_filter( $this->resolved ) || array_filter( $this->multi ) ) {
			Frontend::instance()->require_assets();
		}
	}

	/**
	 * Resolved template ID for a location.
	 *
	 * @param string $location header|footer|content|sidebar.
	 */
	public function get( string $location ): int {
		return (int) ( $this->resolved[ $location ] ?? 0 );
	}

	/**
	 * Render a template by ID with the queried object as dynamic context.
	 *
	 * @param int $template_id Template ID.
	 */
	public function render_template( int $template_id ): string {
		$doc = Repository::load( $template_id );
		if ( ! $doc ) {
			return '';
		}
		$post_id = is_singular() ? (int) get_queried_object_id() : 0;
		return Frontend::instance()->render_document( $doc, $template_id, $post_id );
	}

	/**
	 * Use the Theme Builder template for the main content when one matches.
	 *
	 * @param string $template Template path.
	 */
	public function template_include( $template ) {
		if ( ! $this->get( 'content' ) ) {
			return $template;
		}
		if ( is_singular() ) {
			$doc    = Repository::is_enabled( (int) get_queried_object_id() ) ? Repository::load( (int) get_queried_object_id() ) : null;
			$layout = (string) ( ( (array) ( $doc['settings'] ?? array() ) )['layout'] ?? 'default' );
			if ( 'canvas' === $layout ) {
				return $template;
			}
		}
		return AVB_DIR . 'templates/theme-builder.php';
	}

	/**
	 * Content for the location template.
	 */
	public function render_location_content(): string {
		$id = $this->get( 'content' );
		if ( is_singular() && have_posts() ) {
			the_post();
		}
		$html = $id ? $this->render_template( $id ) : '';
		rewind_posts();
		return $html;
	}

	/**
	 * Header markup.
	 */
	public function header_html(): string {
		$id = $this->get( 'header' );
		if ( ! $id ) {
			return '';
		}
		$doc    = Repository::load( $id );
		$sticky = ! empty( ( (array) ( $doc['settings'] ?? array() ) )['sticky'] );
		return '<header class="avb-site-header' . ( $sticky ? ' avb-sticky-header' : '' ) . '" role="banner">' . $this->render_template( $id ) . '</header>';
	}

	/**
	 * Footer markup.
	 */
	public function footer_html(): string {
		$id = $this->get( 'footer' );
		return $id ? '<footer class="avb-site-footer" role="contentinfo">' . $this->render_template( $id ) . '</footer>' : '';
	}

	/**
	 * Classic themes: print our header and discard the theme header.
	 *
	 * @param string|null $name Header name.
	 */
	public function replace_header( $name ): void {
		if ( ! $this->get( 'header' ) ) {
			return;
		}
		require AVB_DIR . 'templates/header.php';
		$templates = array();
		if ( is_string( $name ) && '' !== $name ) {
			$templates[] = "header-{$name}.php";
		}
		$templates[] = 'header.php';
		remove_all_actions( 'wp_head' );
		remove_all_actions( 'wp_body_open' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Classic themes: print our footer and discard the theme footer.
	 *
	 * @param string|null $name Footer name.
	 */
	public function replace_footer( $name ): void {
		if ( ! $this->get( 'footer' ) ) {
			return;
		}
		require AVB_DIR . 'templates/footer.php';
		$templates = array();
		if ( is_string( $name ) && '' !== $name ) {
			$templates[] = "footer-{$name}.php";
		}
		$templates[] = 'footer.php';
		remove_all_actions( 'wp_footer' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Block themes: replace header/footer template parts.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Block.
	 */
	public function replace_block_part( $content, $block ) {
		$slug = (string) ( $block['attrs']['slug'] ?? '' );
		$area = (string) ( $block['attrs']['tagName'] ?? '' );
		if ( ( 'header' === $slug || 0 === strpos( $slug, 'header' ) || 'header' === $area ) && $this->get( 'header' ) ) {
			return $this->header_html();
		}
		if ( ( 'footer' === $slug || 0 === strpos( $slug, 'footer' ) || 'footer' === $area ) && $this->get( 'footer' ) ) {
			return $this->footer_html();
		}
		return $content;
	}

	/**
	 * Open a page in either a classic or a block theme.
	 *
	 * @param string $body_class Extra body class.
	 */
	public static function open_page( string $body_class ): void {
		if ( ! wp_is_block_theme() ) {
			get_header();
			return;
		}
		$block_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
		?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
</head>
<body <?php body_class( $body_class ); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
		<?php
		echo $block_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup.
	}

	/**
	 * Close a page opened with open_page().
	 */
	public static function close_page(): void {
		if ( ! wp_is_block_theme() ) {
			get_footer();
			return;
		}
		echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		wp_footer();
		echo '</body></html>';
	}

	/**
	 * Announcement bars at the top of the body.
	 */
	public function render_announcements(): void {
		foreach ( $this->multi['announcement'] ?? array() as $id ) {
			$doc         = Repository::load( $id );
			$dismissible = ! empty( ( (array) ( $doc['settings'] ?? array() ) )['dismissible'] );
			// Escaped by the renderer.
			echo '<div class="avb-announcement" data-avb-announcement="' . (int) $id . '"' . ( $dismissible ? ' data-dismissible="1"' : '' ) . '>' . $this->render_template( $id ) . ( $dismissible ? '<button type="button" class="avb-announcement-close" aria-label="' . esc_attr__( 'Dismiss', 'advercio-visual-builder' ) . '">&times;</button>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Popups and mobile navigation drawers (hidden dialogs).
	 */
	public function render_popups(): void {
		$ids = array_merge( $this->multi['popup'] ?? array(), $this->multi['mobile-nav'] ?? array() );
		foreach ( $ids as $id ) {
			// Escaped by the renderer.
			echo $this->popup_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Popup dialog markup.
	 *
	 * @param int $id Template ID.
	 */
	public function popup_html( int $id ): string {
		$doc = Repository::load( $id );
		if ( ! $doc ) {
			return '';
		}
		$is_nav = 'mobile-nav' === PostTypes::type_of( $id );
		$p      = (array) ( ( (array) ( $doc['settings'] ?? array() ) )['popup'] ?? array() );
		$p      = array_merge(
			array( 'trigger' => $is_nav ? 'click' : 'delay', 'delay' => 3, 'scroll' => 50, 'frequency' => $is_nav ? 'always' : 'session', 'days' => 7, 'position' => $is_nav ? 'left' : 'center', 'width' => $is_nav ? '360px' : '600px', 'overlay' => true, 'closeOnOverlay' => true, 'showClose' => true, 'label' => get_the_title( $id ) ),
			$p
		);
		$html   = $this->render_template( $id );
		$label  = '' !== (string) $p['label'] ? (string) $p['label'] : get_the_title( $id );
		$dom_id = $is_nav ? 'avb-popup-mobile-nav' : 'avb-popup-' . $id;
		$attrs  = sprintf(
			' data-trigger="%s" data-delay="%d" data-scroll="%d" data-frequency="%s" data-days="%d" data-close-overlay="%d" data-popup-id="%d"',
			esc_attr( (string) $p['trigger'] ),
			(int) $p['delay'],
			(int) $p['scroll'],
			esc_attr( (string) $p['frequency'] ),
			(int) $p['days'],
			empty( $p['closeOnOverlay'] ) ? 0 : 1,
			$id
		);
		return '<div class="avb-popup avb-popup--' . esc_attr( (string) $p['position'] ) . '" id="' . esc_attr( $dom_id ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr( $label ) . '" hidden' . $attrs . '>' . ( ! empty( $p['overlay'] ) ? '<div class="avb-popup-overlay" data-avb-close></div>' : '' ) . '<div class="avb-popup-dialog" style="--avb-popup-width:' . esc_attr( (string) $p['width'] ) . '" tabindex="-1">' . ( ! empty( $p['showClose'] ) ? '<button type="button" class="avb-popup-close" data-avb-close aria-label="' . esc_attr__( 'Close', 'advercio-visual-builder' ) . '">&times;</button>' : '' ) . $html . '</div></div>';
	}

	/**
	 * [avb_template id="123"] shortcode for sidebars, widgets and classic content.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, 'avb_template' );
		$id   = absint( $atts['id'] );
		if ( ! $id || PostTypes::TEMPLATE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		Frontend::instance()->print_styles();
		return $this->render_template( $id );
	}
}
