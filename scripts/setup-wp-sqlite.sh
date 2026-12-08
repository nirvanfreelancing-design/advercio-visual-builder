#!/usr/bin/env bash
# Creates a throwaway WordPress + SQLite site for integration and e2e tests.
#   scripts/setup-wp-sqlite.sh <target-dir> [wp-version]
# Then: php -S 127.0.0.1:8889 -t <target-dir>
#       AVB_WP_LOAD=<target-dir>/wp-load.php vendor/bin/phpunit --testsuite integration
# Test-only credentials (admin/admin); never use this for a real site.
set -euo pipefail

DIR="${1:?usage: setup-wp-sqlite.sh <target-dir> [wp-version]}"
WP_VERSION="${2:-6.8.2}"
# Optional local sources (offline machines): WP_SOURCE_DIR=<extracted wordpress>, SQLITE_SOURCE_DIR=<plugin dir>.
WP_SOURCE_DIR="${WP_SOURCE_DIR:-}"
SQLITE_SOURCE_DIR="${SQLITE_SOURCE_DIR:-}"
URL="${AVB_E2E_BASE_URL:-http://127.0.0.1:8889}"
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"

mkdir -p "$DIR"
TMP="$(mktemp -d)"
if [ -n "$WP_SOURCE_DIR" ]; then
  cp -R "$WP_SOURCE_DIR/." "$DIR/"
  rm -rf "$DIR/wp-config.php" "$DIR/wp-content/database" "$DIR/wp-content/db.php" "$DIR/wp-content/debug.log" "$DIR/wp-content/uploads" "$DIR/wp-content/plugins"
  mkdir -p "$DIR/wp-content/plugins"
else
  curl -fsSL "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" -o "$TMP/wp.tgz"
  tar -xzf "$TMP/wp.tgz" -C "$TMP"
  cp -R "$TMP/wordpress/." "$DIR/"
fi
if [ -n "$SQLITE_SOURCE_DIR" ]; then
  cp -R "$SQLITE_SOURCE_DIR" "$DIR/wp-content/plugins/sqlite-database-integration"
else
  curl -fsSL "https://downloads.wordpress.org/plugin/sqlite-database-integration.zip" -o "$TMP/sqlite.zip"
  unzip -q "$TMP/sqlite.zip" -d "$DIR/wp-content/plugins/"
fi
sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#${DIR}/wp-content/plugins/sqlite-database-integration#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
  "$DIR/wp-content/plugins/sqlite-database-integration/db.copy" > "$DIR/wp-content/db.php"
mkdir -p "$DIR/wp-content/database"
rm -rf "$TMP"

cat > "$DIR/wp-config.php" <<'PHP'
<?php
define( 'DB_NAME', 'wp' ); define( 'DB_USER', 'u' ); define( 'DB_PASSWORD', 'p' ); define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', '.ht.sqlite' );
$table_prefix = 'wp_';
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as $k ) {
	define( $k, 'test-only-' . $k );
}
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );
define( 'FS_METHOD', 'direct' ); define( 'AUTOMATIC_UPDATER_DISABLED', true ); define( 'WP_HTTP_BLOCK_EXTERNAL', true );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
PHP

ln -sfn "$PLUGIN_DIR" "$DIR/wp-content/plugins/advercio-visual-builder"

php -d display_errors=stderr -r '
define( "WP_INSTALLING", true );
$_SERVER["HTTP_HOST"] = parse_url( $argv[2], PHP_URL_HOST ) . ":" . parse_url( $argv[2], PHP_URL_PORT );
require $argv[1] . "/wp-load.php";
require_once ABSPATH . "wp-admin/includes/upgrade.php";
add_filter( "pre_wp_mail", "__return_true" );
wp_install( "AVB Test", "admin", "admin@example.com", true, "", "admin" );
update_option( "siteurl", $argv[2] ); update_option( "home", $argv[2] );
update_option( "permalink_structure", "" );
' "$DIR" "$URL"

php -r '
require $argv[1] . "/wp-load.php";
require_once ABSPATH . "wp-admin/includes/plugin.php";
$r = activate_plugin( "advercio-visual-builder/advercio-visual-builder.php" );
if ( is_wp_error( $r ) ) { fwrite( STDERR, $r->get_error_message() . "\n" ); exit( 1 ); }
echo "WordPress ", get_bloginfo( "version" ), " + SQLite ready, theme ", get_stylesheet(), ", plugin active.\n";
' "$DIR"
