<?php
/**
 * Regenerates tests/fixtures/style-parity.json from the PHP StyleCompiler,
 * running inside a real WordPress install (widget registry and properties).
 *
 *   AVB_WP_LOAD=/path/to/wp-load.php php scripts/generate-style-parity.php
 *
 * Only regenerate when an intended compiler change was reviewed: the TS
 * compiler is tested against this output and must match it byte for byte.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
$load = getenv( 'AVB_WP_LOAD' );
if ( ! $load || ! is_file( $load ) ) {
	fwrite( STDERR, "Set AVB_WP_LOAD to a WordPress wp-load.php with the plugin active.\n" );
	exit( 1 );
}
require $load;

$root  = dirname( __DIR__ );
$cases = json_decode( (string) file_get_contents( $root . '/tests/fixtures/style-parity.cases.json' ), true );
$out   = \Advercio\VisualBuilder\Style\Parity::build( $cases );
file_put_contents( $root . '/tests/fixtures/style-parity.json', wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
echo 'Wrote ' . count( $out['cases'] ) . " cases.\n";
