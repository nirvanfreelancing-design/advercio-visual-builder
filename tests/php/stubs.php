<?php
/**
 * Minimal WordPress function stubs for the UNIT suite only.
 * They implement just enough behaviour for pure-logic classes; anything that
 * depends on real WordPress behaviour belongs in the integration suite.
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/avb-no-wp/' );
}
if ( ! defined( 'AVB_VERSION' ) ) {
	define( 'AVB_VERSION', '0.0.0-test' );
}

function __( $text, $domain = '' ) { return $text; } // phpcs:ignore
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); } // phpcs:ignore
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); } // phpcs:ignore
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); } // phpcs:ignore
function esc_url_raw( $url, $protocols = null ) { // phpcs:ignore
	$url = trim( (string) $url );
	return preg_match( '#^https?://[^\s"\'<>()]+$#i', $url ) ? $url : '';
}
function absint( $n ) { return abs( (int) $n ); } // phpcs:ignore
