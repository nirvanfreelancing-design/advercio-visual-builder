<?php
/**
 * PHPUnit bootstrap.
 *
 * When AVB_WP_LOAD points at a real WordPress wp-load.php, WordPress is loaded
 * (with this plugin active) and both suites run against it. Otherwise only
 * minimal stubs are defined and the integration suite skips itself.
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

$avb_wp_load = getenv( 'AVB_WP_LOAD' );
if ( $avb_wp_load && is_file( $avb_wp_load ) ) {
	define( 'AVB_TESTS_REAL_WP', true );
	// Run as a logged-out CLI request; tests switch users explicitly.
	// Multisite needs the network's host (AVB_HTTP_HOST, e.g. 127.0.0.1:8892).
	$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? ( getenv( 'AVB_HTTP_HOST' ) ?: 'localhost' );
	$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
	require_once $avb_wp_load;
	if ( ! class_exists( \Advercio\VisualBuilder\Plugin::class ) ) {
		fwrite( STDERR, "Advercio Visual Builder is not active in the WordPress at AVB_WP_LOAD.\n" );
		exit( 1 );
	}
	return;
}

define( 'AVB_TESTS_REAL_WP', false );
require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__, 2 ) . '/includes/Autoloader.php';
\Advercio\VisualBuilder\Autoloader::register();
