<?php
/**
 * Uninstall: removes the plugin's settings on every site. Builder data
 * (document meta, templates, form submissions) is removed only when the
 * `AVB_REMOVE_ALL_DATA` constant is true. Page content is never deleted.
 *
 * @package Advercio\VisualBuilder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/Autoloader.php';
\Advercio\VisualBuilder\Autoloader::register();

$avb_remove_data = defined( 'AVB_REMOVE_ALL_DATA' ) && AVB_REMOVE_ALL_DATA;

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $avb_site_id ) {
		switch_to_blog( (int) $avb_site_id );
		\Advercio\VisualBuilder\Core\Installer::uninstall_site( $avb_remove_data );
		restore_current_blog();
	}
} else {
	\Advercio\VisualBuilder\Core\Installer::uninstall_site( $avb_remove_data );
}
