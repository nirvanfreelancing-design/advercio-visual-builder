<?php
/**
 * Test fixture: enqueues style.css like a typical classic theme.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'avb-classic-test', get_stylesheet_uri(), array(), '1.0.0' );
	}
);
