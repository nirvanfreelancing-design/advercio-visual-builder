<?php
/**
 * Plugin Name:       Advercio Visual Builder
 * Plugin URI:        https://github.com/nirvanfreelancing-design/advercio-visual-builder
 * Description:       A professional drag-and-drop visual website builder with a Theme Builder, reusable templates and news-focused widgets.
 * Version:           0.3.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Advercio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advercio-visual-builder
 * Domain Path:       /languages
 *
 * @package Advercio\VisualBuilder
 */

defined( 'ABSPATH' ) || exit;

define( 'AVB_VERSION', '0.3.0' );
define( 'AVB_FILE', __FILE__ );
define( 'AVB_DIR', plugin_dir_path( __FILE__ ) );
define( 'AVB_URL', plugin_dir_url( __FILE__ ) );
define( 'AVB_MIN_PHP', '7.4' );

if ( version_compare( PHP_VERSION, AVB_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Advercio Visual Builder requires PHP 7.4 or newer.', 'advercio-visual-builder' ) . '</p></div>';
		}
	);
	return;
}

require_once AVB_DIR . 'includes/Autoloader.php';
\Advercio\VisualBuilder\Autoloader::register();

register_activation_hook( __FILE__, array( \Advercio\VisualBuilder\Core\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Advercio\VisualBuilder\Core\Installer::class, 'deactivate' ) );
// Multisite: set up sites created while the plugin is network-active (after core creates their tables).
add_action( 'wp_initialize_site', array( \Advercio\VisualBuilder\Core\Installer::class, 'setup_new_site' ), 20 );

add_action( 'plugins_loaded', array( \Advercio\VisualBuilder\Plugin::class, 'boot' ) );
