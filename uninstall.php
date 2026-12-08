<?php
/**
 * Uninstall: removes plugin settings only when the user opted in via the
 * `AVB_REMOVE_ALL_DATA` constant. Page content is never deleted.
 *
 * @package Advercio\VisualBuilder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'avb_settings' );
delete_option( 'avb_db_version' );
delete_option( 'avb_installed_version' );

if ( defined( 'AVB_REMOVE_ALL_DATA' ) && AVB_REMOVE_ALL_DATA ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_avb_' ) . '%' ) );
	foreach ( get_posts( array( 'post_type' => array( 'avb_template', 'avb_submission' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $avb_id ) {
		wp_delete_post( $avb_id, true );
	}
}
