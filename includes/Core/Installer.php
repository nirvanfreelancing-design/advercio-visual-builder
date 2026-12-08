<?php
/**
 * Activation / deactivation / upgrades.
 *
 * @package Advercio\VisualBuilder
 */

namespace Advercio\VisualBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Install routines.
 */
final class Installer {

	public const DB_OPTION = 'avb_db_version';
	public const DB_VERSION = 1;

	/**
	 * Activation.
	 */
	public static function activate(): void {
		PostTypes::register();
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults(), '', true );
		}
		self::upgrade();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation. Content is preserved (fallback HTML is stored in post_content).
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Run data upgrades when the stored DB version is older.
	 */
	public static function upgrade(): void {
		$current = (int) get_option( self::DB_OPTION, 0 );
		if ( $current >= self::DB_VERSION ) {
			return;
		}
		// Version 1: initial install. Future upgrades go here, one step per version.
		update_option( self::DB_OPTION, self::DB_VERSION, true );
		update_option( 'avb_installed_version', AVB_VERSION, false );
	}
}
