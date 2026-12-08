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
	 * Activation. On multisite with network activation, every existing site is
	 * set up; sites created later are set up by `setup_new_site()`.
	 *
	 * @param bool $network_wide Whether the plugin is being network-activated.
	 */
	public static function activate( $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}
			return;
		}
		self::activate_site();
	}

	/**
	 * Set up a site created while the plugin is network-active.
	 *
	 * @param \WP_Site $site New site.
	 */
	public static function setup_new_site( $site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active_for_network( plugin_basename( AVB_FILE ) ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::activate_site();
		restore_current_blog();
	}

	/**
	 * Set up the current site.
	 */
	private static function activate_site(): void {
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

	/**
	 * Uninstall for the current site: settings always go; builder data
	 * (document meta, templates, submissions) only when `$remove_data` is true.
	 * Page content is never deleted.
	 *
	 * @param bool $remove_data Also remove builder data.
	 */
	public static function uninstall_site( bool $remove_data ): void {
		delete_option( Settings::OPTION );
		delete_option( self::DB_OPTION );
		delete_option( 'avb_installed_version' );
		if ( ! $remove_data ) {
			return;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_avb_' ) . '%' ) );
		foreach ( get_posts( array( 'post_type' => array( PostTypes::TEMPLATE, PostTypes::SUBMISSION ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
}
