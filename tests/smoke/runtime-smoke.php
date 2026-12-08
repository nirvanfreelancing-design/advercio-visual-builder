<?php
/**
 * Runtime smoke test for PHP versions the PHPUnit suites cannot run on (PHPUnit 11
 * needs PHP 8.2). Loads a real WordPress, then exercises the plugin end to end
 * and fails on any PHP notice, warning or deprecation raised from plugin files:
 *
 *   - every registered widget renders with its default props (frontend and preview);
 *   - a document with every widget is saved through REST (POST /avb/v1/documents/{id}),
 *     loaded back and rendered through `the_content`, with its CSS compiled;
 *   - the render endpoint, settings, template list and the update checker are called.
 *
 * Usage: php tests/smoke/runtime-smoke.php /path/to/wp-load.php
 * Prints one line per check and exits 1 on the first failure.
 *
 * @package Advercio\VisualBuilder
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.PHP.DevelopmentFunctions

$wp_load = $argv[1] ?? '';
if ( ! is_file( $wp_load ) ) {
	fwrite( STDERR, "usage: php runtime-smoke.php /path/to/wp-load.php\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST']   = getenv( 'AVB_HTTP_HOST' ) ?: 'localhost'; // Multisite: the network's host:port.
$_SERVER['REQUEST_URI'] = '/';
require $wp_load;

$plugin_dir = wp_normalize_path( AVB_DIR );
$problems   = array();
set_error_handler(
	static function ( $errno, $message, $file ) use ( $plugin_dir, &$problems ) {
		$file = wp_normalize_path( (string) $file );
		// Only the plugin's own code; the bundled vendor library and core are not ours to fix.
		if ( 0 === strpos( $file, $plugin_dir ) && false === strpos( $file, '/vendor/' ) ) {
			$problems[] = "PHP error $errno: $message in $file";
		}
		return false;
	}
);

$checks = 0;
$fail   = static function ( string $what ) {
	fwrite( STDERR, "FAIL: $what\n" );
	exit( 1 );
};
$ok     = static function ( string $what ) use ( &$checks, &$problems, $fail ) {
	if ( $problems ) {
		$fail( $what . "\n  " . implode( "\n  ", $problems ) );
	}
	$checks++;
	echo "ok   $what\n";
};

echo 'PHP ', PHP_VERSION, ', WordPress ', get_bloginfo( 'version' ), ', ', ( defined( 'SQLITE_DB_DROPIN_VERSION' ) ? 'SQLite' : 'MySQL ' . $GLOBALS['wpdb']->db_server_info() ), "\n";

$admin = get_user_by( 'login', 'admin' );
if ( ! $admin ) {
	$fail( 'admin user missing' );
}
wp_set_current_user( $admin->ID );

// 1. Every widget renders with its default props.
$registry = \Advercio\VisualBuilder\Widgets\Registry::instance();
$widgets  = $registry->all();
if ( count( $widgets ) < 60 ) {
	$fail( 'expected 60+ widgets, found ' . count( $widgets ) );
}
$renderer = new \Advercio\VisualBuilder\Render\Renderer();
$elements = array();
$i        = 0;
foreach ( $widgets as $type => $widget ) {
	$id         = 'smk' . str_pad( (string) $i++, 5, '0', STR_PAD_LEFT );
	$elements[] = array(
		'id'       => $id,
		'type'     => $type,
		'props'    => array(),
		'style'    => array( 'desktop' => array( 'margin' => '4px' ), 'mobile' => array( 'margin' => '2px' ) ),
		'advanced' => array(),
		'children' => array(),
	);
	foreach ( array( 'frontend', 'preview' ) as $mode ) {
		$renderer->render_element( end( $elements ), $renderer->context( 0, 0, $mode ) );
	}
}
$ok( count( $widgets ) . ' widgets render with default props (frontend and preview)' );

// 2. Save a document with every widget through REST, as the editor does.
// Not `$page`: this file runs in global scope, and setup_postdata() sets the global $page (pagination).
$smoke_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'AVB runtime smoke' ) );
try {
	$doc = array(
		'schemaVersion' => 1,
		'type'          => 'page',
		'settings'      => array(),
		'elements'      => array(
			array(
				'id'       => 'smkroot0',
				'type'     => 'container',
				'props'    => array(),
				'style'    => array( 'desktop' => array( 'display' => 'grid', 'gap' => '10px' ) ),
				'advanced' => array(),
				'children' => $elements,
			),
		),
	);
	$req = new WP_REST_Request( 'POST', '/avb/v1/documents/' . $smoke_page );
	$req->set_header( 'Content-Type', 'application/json' );
	$req->set_body( (string) wp_json_encode( array( 'document' => $doc, 'status' => 'publish', 'force' => true ) ) );
	$res = rest_do_request( $req );
	if ( 200 !== $res->get_status() ) {
		$fail( 'REST save returned ' . $res->get_status() . ': ' . wp_json_encode( $res->get_data() ) );
	}
	$ok( 'REST save of a document with every widget' );

	$loaded = \Advercio\VisualBuilder\Document\Repository::load( $smoke_page );
	if ( ! $loaded || count( $loaded['elements'][0]['children'] ) !== count( $elements ) ) {
		$fail( 'document did not round-trip' );
	}
	$ok( 'document loads back with all elements' );

	// 3. Frontend render through the_content, plus compiled CSS.
	$GLOBALS['wp_query']     = new WP_Query( array( 'page_id' => $smoke_page ) );
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
	$GLOBALS['wp_query']->the_post();
	$html = apply_filters( 'the_content', get_post_field( 'post_content', $smoke_page ) );
	if ( false === strpos( $html, 'avb-el-smkroot0' ) ) {
		$fail( 'the_content did not render the builder document' );
	}
	$css = ( new \Advercio\VisualBuilder\Style\StyleCompiler() )->compile( $loaded['elements'] );
	if ( false === strpos( $css, '.avb-el-smkroot0' ) ) {
		$fail( 'style compiler produced no CSS for the root' );
	}
	\Advercio\VisualBuilder\Style\WidgetCss::responsive();
	wp_reset_postdata();
	$ok( 'frontend render through the_content and CSS compile' );

	// 4. Other REST endpoints the editor uses.
	foreach ( array( array( 'GET', '/avb/v1/settings', array() ), array( 'GET', '/avb/v1/templates', array() ), array( 'POST', '/avb/v1/render', array( 'elements' => array_slice( $elements, 0, 20 ), 'documentId' => $smoke_page, 'postId' => $smoke_page ) ) ) as $call ) {
		$r = new WP_REST_Request( $call[0], $call[1] );
		if ( $call[2] ) {
			$r->set_header( 'Content-Type', 'application/json' );
			$r->set_body( (string) wp_json_encode( $call[2] ) );
		}
		$out = rest_do_request( $r );
		if ( $out->get_status() >= 400 ) {
			$fail( "$call[0] $call[1] returned " . $out->get_status() . ': ' . wp_json_encode( $out->get_data() ) );
		}
	}
	$ok( 'settings, templates and render endpoints respond' );

	// 5. The update checker builds (no network: requests are short-circuited).
	add_filter( 'pre_http_request', static fn() => new WP_Error( 'offline', 'smoke test' ) );
	\Advercio\VisualBuilder\Updates\Updater::register();
	$ok( 'update checker registers' );
} finally {
	wp_delete_post( $smoke_page, true );
}

echo "$checks checks passed\n";
