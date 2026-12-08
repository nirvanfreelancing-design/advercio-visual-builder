<?php
/**
 * Update integration through YahnisElsts Plugin Update Checker (when bundled).
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Updates;

defined( 'ABSPATH' ) || exit;

/**
 * Checks GitHub releases for updates. No tokens are embedded: private repositories
 * must provide one through the `AVB_UPDATE_TOKEN` constant defined in wp-config.php.
 */
final class Updater {

	public const DEFAULT_REPO = 'https://github.com/nirvanfreelancing-design/advercio-visual-builder/';

	/**
	 * Register the update checker.
	 */
	public static function register(): void {
		$found    = glob( AVB_DIR . 'vendor/yahnis-elsts/plugin-update-checker/load-v5p*.php' );
		$autoload = $found ? (string) end( $found ) : '';
		/**
		 * Filter whether automatic update checks are enabled.
		 *
		 * @param bool $enabled Enabled.
		 */
		if ( ! apply_filters( 'avb/updates/enabled', true ) || '' === $autoload || ! is_readable( $autoload ) ) {
			return;
		}
		require_once $autoload;
		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}
		/**
		 * Filter the repository URL used for updates.
		 *
		 * @param string $url Repository URL.
		 */
		$repo    = (string) apply_filters( 'avb/updates/repository', self::DEFAULT_REPO );
		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( $repo, AVB_FILE, 'advercio-visual-builder' );
		if ( method_exists( $checker, 'getVcsApi' ) ) {
			$api = $checker->getVcsApi();
			if ( method_exists( $api, 'enableReleaseAssets' ) ) {
				$api->enableReleaseAssets( '/advercio-visual-builder\.zip/' );
			}
		}
		if ( defined( 'AVB_UPDATE_TOKEN' ) && is_string( AVB_UPDATE_TOKEN ) && '' !== AVB_UPDATE_TOKEN && method_exists( $checker, 'setAuthentication' ) ) {
			$checker->setAuthentication( AVB_UPDATE_TOKEN );
		}
	}
}
