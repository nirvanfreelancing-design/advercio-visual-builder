<?php
/**
 * Admin integration: menus, editor screen, "Edit with Advercio" entry points.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Admin;

use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Core\Settings;
use Advercio\VisualBuilder\Document\Document;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Dynamic\DynamicContent;
use Advercio\VisualBuilder\Rest\RestApi;
use Advercio\VisualBuilder\Style\Breakpoints;
use Advercio\VisualBuilder\Style\Properties;
use Advercio\VisualBuilder\ThemeBuilder\Conditions;
use Advercio\VisualBuilder\Widgets\Icons;
use Advercio\VisualBuilder\Widgets\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
final class Admin {

	public const EDITOR_SLUG = 'avb-editor';
	public const MENU_SLUG   = 'avb';

	/**
	 * Instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Editor hook suffix.
	 *
	 * @var string
	 */
	private $editor_hook = '';

	/**
	 * Singleton.
	 */
	public static function instance(): Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menus' ) );
		add_action( 'admin_head', array( $this, 'hide_editor_menu' ) );
		add_filter( 'page_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_filter( 'display_post_states', array( $this, 'post_state' ), 10, 2 );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 90 );
		add_action( 'admin_action_avb_new_page', array( $this, 'new_page' ) );
		add_action( 'admin_action_avb_enable', array( $this, 'enable_and_edit' ) );
		add_action( 'edit_form_after_title', array( $this, 'classic_button' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'block_editor_button' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'add_meta_boxes_' . PostTypes::SUBMISSION, array( $this, 'submission_meta_box' ) );
	}

	/**
	 * Admin menus.
	 */
	public function menus(): void {
		add_menu_page( __( 'Advercio Builder', 'advercio-visual-builder' ), __( 'Advercio Builder', 'advercio-visual-builder' ), 'edit_pages', self::MENU_SLUG, array( $this, 'render_app' ), 'dashicons-layout', 58 );
		add_submenu_page( self::MENU_SLUG, __( 'Theme Builder & Templates', 'advercio-visual-builder' ), __( 'Templates', 'advercio-visual-builder' ), 'edit_pages', self::MENU_SLUG, array( $this, 'render_app' ) );
		add_submenu_page( self::MENU_SLUG, __( 'Form Submissions', 'advercio-visual-builder' ), __( 'Submissions', 'advercio-visual-builder' ), 'edit_others_posts', 'edit.php?post_type=' . PostTypes::SUBMISSION );
		$this->editor_hook = (string) add_submenu_page( self::MENU_SLUG, __( 'Editor', 'advercio-visual-builder' ), __( 'Editor', 'advercio-visual-builder' ), 'edit_posts', self::EDITOR_SLUG, array( $this, 'render_editor' ) );
		add_action( 'load-' . $this->editor_hook, array( $this, 'load_editor' ) );
		add_action( 'load-toplevel_page_' . self::MENU_SLUG, array( $this, 'load_app' ) );
	}

	/**
	 * Keep the editor page accessible but out of the menu.
	 */
	public function hide_editor_menu(): void {
		remove_submenu_page( self::MENU_SLUG, self::EDITOR_SLUG );
	}

	/**
	 * Editor URL for a post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function editor_url( int $post_id ): string {
		return admin_url( 'admin.php?page=' . self::EDITOR_SLUG . '&post=' . $post_id );
	}

	/**
	 * URL that enables the builder on a post and opens the editor.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function enable_url( int $post_id ): string {
		// Raw (unescaped) URL: callers escape for their context (esc_url for HTML, JSON for scripts).
		return add_query_arg( '_wpnonce', wp_create_nonce( 'avb_enable_' . $post_id ), admin_url( 'admin.php?action=avb_enable&post=' . $post_id ) );
	}

	/**
	 * Body class for the full-screen editor.
	 *
	 * @param string $classes Classes.
	 */
	public function body_class( $classes ) {
		$screen = get_current_screen();
		if ( $screen && $screen->id === $this->editor_hook ) {
			$classes .= ' avb-editor-screen';
		}
		return $classes;
	}

	/**
	 * Post being edited in the editor screen (validated).
	 */
	private function editor_post(): ?\WP_Post {
		$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! RestApi::supported_type( $post->post_type ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * Load the editor screen: permissions and assets.
	 */
	public function load_editor(): void {
		$post = $this->editor_post();
		if ( ! $post ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to edit this item with the builder.', 'advercio-visual-builder' ), 403 );
		}
		wp_set_post_lock( $post->ID );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Enqueue editor assets and bootstrap data.
	 */
	public function enqueue_editor(): void {
		$post = $this->editor_post();
		if ( ! $post ) {
			return;
		}
		wp_enqueue_media( array( 'post' => $post->ID ) );
		wp_enqueue_style( 'avb-frontend', AVB_URL . 'assets/frontend.css', array(), AVB_VERSION );
		wp_add_inline_style( 'avb-frontend', Settings::tokens_css() );
		wp_enqueue_style( 'avb-editor', AVB_URL . 'assets/editor.css', array( 'avb-frontend' ), AVB_VERSION );
		wp_enqueue_script( 'avb-frontend', AVB_URL . 'assets/frontend.js', array(), AVB_VERSION, true );
		wp_enqueue_script( 'avb-editor', AVB_URL . 'assets/editor.js', array( 'react', 'react-dom', 'wp-i18n', 'avb-frontend' ), AVB_VERSION, true );
		CanvasThemeStyles::enqueue();
		wp_set_script_translations( 'avb-editor', 'advercio-visual-builder', AVB_DIR . 'languages' );
		wp_add_inline_script( 'avb-editor', 'window.avbEditorConfig = ' . wp_json_encode( $this->bootstrap( $post ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	}

	/**
	 * Shared data for editor and admin apps.
	 *
	 * @return array<string, mixed>
	 */
	public static function shared_config(): array {
		$props = array();
		foreach ( Properties::all() as $key => $def ) {
			$props[ $key ] = array( 'css' => $def[0], 'type' => $def[1], 'enum' => $def[2] ?? array() );
		}
		$icons = Icons::all();
		return array(
			'version'        => AVB_VERSION,
			'restUrl'        => esc_url_raw( rest_url( RestApi::NS . '/' ) ),
			'wpRestUrl'      => esc_url_raw( rest_url() ),
			'nonce'          => wp_create_nonce( 'wp_rest' ),
			'adminUrl'       => admin_url(),
			'siteUrl'        => home_url( '/' ),
			'widgets'        => Registry::instance()->schema(),
			'styleProps'     => $props,
			'patterns'       => Properties::PATTERNS,
			'layoutKeys'     => Properties::layout_keys(),
			'breakpoints'    => Breakpoints::get(),
			'settings'       => Settings::get(),
			'icons'          => $icons,
			'dynamicTags'    => DynamicContent::tags(),
			'templateTypes'  => PostTypes::template_types(),
			'locationTypes'  => PostTypes::location_types(),
			'conditionRules' => array_map(
				static function ( $r ) {
					return array( 'label' => $r['label'], 'group' => $r['group'], 'ids' => $r['ids'] );
				},
				Conditions::rules()
			),
			'caps'           => array(
				'unfilteredHtml' => current_user_can( 'unfiltered_html' ),
				'manageDesign'   => current_user_can( 'edit_theme_options' ),
				'templates'      => RestApi::can_manage_templates(),
			),
		);
	}

	/**
	 * Editor bootstrap payload.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private function bootstrap( \WP_Post $post ): array {
		$back = PostTypes::TEMPLATE === $post->post_type ? admin_url( 'admin.php?page=' . self::MENU_SLUG ) : admin_url( 'edit.php?post_type=' . $post->post_type );
		return array_merge(
			self::shared_config(),
			array(
				'postId'  => (int) $post->ID,
				'post'    => RestApi::post_info( $post ),
				'backUrl' => $back,
				'wpEditUrl' => PostTypes::TEMPLATE === $post->post_type ? '' : (string) get_edit_post_link( $post->ID, 'raw' ),
				'user'    => array(
					'id'   => get_current_user_id(),
					'name' => wp_get_current_user()->display_name,
				),
			)
		);
	}

	/**
	 * Editor root element.
	 */
	public function render_editor(): void {
		echo '<div id="avb-editor-root" class="avb-editor-root"><div class="avb-boot"><div class="avb-boot-spinner" aria-hidden="true"></div><p>' . esc_html__( 'Loading the editor…', 'advercio-visual-builder' ) . '</p></div></div>';
		echo '<noscript>' . esc_html__( 'The builder requires JavaScript.', 'advercio-visual-builder' ) . '</noscript>';
	}

	/**
	 * Load the Theme Builder / templates app.
	 */
	public function load_app(): void {
		add_action(
			'admin_enqueue_scripts',
			static function () {
				wp_enqueue_style( 'avb-admin', AVB_URL . 'assets/admin.css', array(), AVB_VERSION );
				wp_enqueue_script( 'avb-admin', AVB_URL . 'assets/admin.js', array( 'react', 'react-dom', 'wp-i18n' ), AVB_VERSION, true );
				wp_set_script_translations( 'avb-admin', 'advercio-visual-builder', AVB_DIR . 'languages' );
				$config              = self::shared_config();
				$config['newPageUrl'] = add_query_arg( '_wpnonce', wp_create_nonce( 'avb_new_page' ), admin_url( 'admin.php?action=avb_new_page' ) );
				unset( $config['widgets'] );
				wp_add_inline_script( 'avb-admin', 'window.avbAdminConfig = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
			}
		);
	}

	/**
	 * Theme Builder app root.
	 */
	public function render_app(): void {
		echo '<div class="wrap"><div id="avb-admin-root"><p>' . esc_html__( 'Loading…', 'advercio-visual-builder' ) . '</p></div></div>';
	}

	/**
	 * "Edit with Advercio" row action.
	 *
	 * @param array<string, string> $actions Actions.
	 * @param \WP_Post              $post    Post.
	 * @return array<string, string>
	 */
	public function row_action( $actions, $post ) {
		if ( $post instanceof \WP_Post && RestApi::supported_type( $post->post_type ) && current_user_can( 'edit_post', $post->ID ) && 'trash' !== $post->post_status ) {
			$url                 = Repository::is_enabled( $post->ID ) ? self::editor_url( $post->ID ) : self::enable_url( $post->ID );
			$actions['avb_edit'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Edit with Advercio', 'advercio-visual-builder' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Post state label in lists.
	 *
	 * @param array<string, string> $states States.
	 * @param \WP_Post              $post   Post.
	 * @return array<string, string>
	 */
	public function post_state( $states, $post ) {
		if ( $post instanceof \WP_Post && Repository::is_enabled( $post->ID ) ) {
			$states['avb'] = __( 'Advercio', 'advercio-visual-builder' );
		}
		return $states;
	}

	/**
	 * Admin bar link on the frontend.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 */
	public function admin_bar( $bar ): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$id = (int) get_queried_object_id();
		if ( $id && Repository::is_enabled( $id ) && current_user_can( 'edit_post', $id ) ) {
			$bar->add_node(
				array(
					'id'    => 'avb-edit',
					'title' => esc_html__( 'Edit with Advercio', 'advercio-visual-builder' ),
					'href'  => self::editor_url( $id ),
				)
			);
		}
	}

	/**
	 * Create a new builder page and open the editor.
	 */
	public function new_page(): void {
		check_admin_referer( 'avb_new_page' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to create pages.', 'advercio-visual-builder' ), 403 );
		}
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => __( 'New page', 'advercio-visual-builder' ) ), true );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		Repository::save( (int) $id, Document::empty( 'page' ) );
		wp_safe_redirect( self::editor_url( (int) $id ) );
		exit;
	}

	/**
	 * Enable the builder on an existing post (keeping its content as a Text widget) and open it.
	 */
	public function enable_and_edit(): void {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'avb_enable_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to edit this item.', 'advercio-visual-builder' ), 403 );
		}
		if ( ! Repository::load( $id ) ) {
			$doc     = Document::empty( 'page' );
			$content = (string) get_post_field( 'post_content', $id );
			if ( '' !== trim( $content ) ) {
				// Never discard existing content: wrap it in a Text widget inside a boxed container.
				$doc['elements'] = array(
					array(
						'id'       => Document::new_id(),
						'type'     => 'container',
						'props'    => array( 'contentWidth' => 'boxed' ),
						'style'    => array( 'desktop' => array( 'display' => 'flex', 'flexDirection' => 'column', 'padding' => '40px 20px' ) ),
						'children' => array(
							array(
								'id'    => Document::new_id(),
								'type'  => 'text',
								'props' => array( 'content' => wp_kses_post( wpautop( do_blocks( $content ) ) ) ),
								'style' => array(),
							),
						),
					),
				);
			}
			$sanitizer = new \Advercio\VisualBuilder\Document\Sanitizer();
			Repository::save( $id, $sanitizer->document( $doc ) );
		} else {
			update_post_meta( $id, Repository::META_ENABLED, '1' );
		}
		wp_safe_redirect( self::editor_url( $id ) );
		exit;
	}

	/**
	 * Button in the classic editor.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function classic_button( $post ): void {
		if ( ! $post instanceof \WP_Post || ! RestApi::supported_type( $post->post_type ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		$url = Repository::is_enabled( $post->ID ) ? self::editor_url( $post->ID ) : self::enable_url( $post->ID );
		echo '<p><a class="button button-primary button-hero" href="' . esc_url( $url ) . '">' . esc_html__( 'Edit with Advercio', 'advercio-visual-builder' ) . '</a></p>';
	}

	/**
	 * Button in the block editor (a small script adds a toolbar link).
	 */
	public function block_editor_button(): void {
		$post = get_post();
		if ( ! $post || ! RestApi::supported_type( $post->post_type ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$url = Repository::is_enabled( $post->ID ) ? self::editor_url( $post->ID ) : self::enable_url( $post->ID );
		wp_register_script( 'avb-block-editor', '', array( 'wp-dom-ready' ), AVB_VERSION, true );
		wp_enqueue_script( 'avb-block-editor' );
		wp_add_inline_script(
			'avb-block-editor',
			'wp.domReady(function(){var t=setInterval(function(){var bar=document.querySelector(".edit-post-header-toolbar,.editor-header__toolbar");if(!bar||document.getElementById("avb-gb-btn"))return;clearInterval(t);var a=document.createElement("a");a.id="avb-gb-btn";a.className="components-button is-primary";a.style.marginLeft="8px";a.href=' . wp_json_encode( $url ) . ';a.textContent=' . wp_json_encode( __( 'Edit with Advercio', 'advercio-visual-builder' ) ) . ';bar.appendChild(a);},400);setTimeout(function(){clearInterval(t)},15000);});'
		);
	}

	/**
	 * Submission details meta box.
	 */
	public function submission_meta_box(): void {
		add_meta_box(
			'avb-submission',
			__( 'Submitted data', 'advercio-visual-builder' ),
			static function ( $post ) {
				$fields = json_decode( (string) get_post_meta( $post->ID, '_avb_fields', true ), true );
				echo '<table class="widefat striped"><tbody>';
				foreach ( is_array( $fields ) ? $fields : array() as $f ) {
					$value = is_array( $f['value'] ?? null ) ? implode( ', ', $f['value'] ) : (string) ( $f['value'] ?? '' );
					echo '<tr><th scope="row">' . esc_html( (string) ( $f['label'] ?? '' ) ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
			},
			PostTypes::SUBMISSION,
			'normal'
		);
	}
}
