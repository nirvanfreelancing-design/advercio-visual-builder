<?php
/**
 * Plugin bootstrap.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder;

use Advercio\VisualBuilder\Admin\Admin;
use Advercio\VisualBuilder\Core\Installer;
use Advercio\VisualBuilder\Core\PostTypes;
use Advercio\VisualBuilder\Document\Repository;
use Advercio\VisualBuilder\Forms\FormHandler;
use Advercio\VisualBuilder\Render\Frontend;
use Advercio\VisualBuilder\Rest\RestApi;
use Advercio\VisualBuilder\ThemeBuilder\Integration;
use Advercio\VisualBuilder\Updates\Updater;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the modules together.
 */
final class Plugin {

	/**
	 * Boot the plugin.
	 */
	public static function boot(): void {
		static $booted = false;
		if ( $booted ) {
			return;
		}
		$booted = true;

		self::load_textdomain();

		add_action( 'init', array( PostTypes::class, 'register' ) );
		add_action( 'init', array( Installer::class, 'upgrade' ), 20 );
		Repository::register_hooks();
		add_action( 'rest_api_init', array( RestApi::class, 'register' ) );
		Frontend::instance()->register();
		Integration::instance()->register();
		FormHandler::register();
		if ( is_admin() ) {
			Admin::instance()->register();
		}
		Updater::register();

		/**
		 * Fires when Advercio Visual Builder has loaded.
		 */
		do_action( 'avb/loaded' );
	}

	/**
	 * Register the plugin's `languages/` folder for PHP translations. Files in
	 * wp-content/languages/plugins/ still take precedence.
	 */
	public static function load_textdomain(): bool {
		return load_plugin_textdomain( 'advercio-visual-builder', false, dirname( plugin_basename( AVB_FILE ) ) . '/languages' );
	}
}
