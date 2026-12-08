#!/usr/bin/env bash
# Creates a throwaway WordPress + SQLite site for integration and e2e tests.
#   scripts/setup-wp-sqlite.sh <target-dir> [wp-version]
# Then: php -S 127.0.0.1:8889 -t <target-dir>
#       AVB_WP_LOAD=<target-dir>/wp-load.php vendor/bin/phpunit --testsuite integration
# Test-only credentials (admin/admin); never use this for a real site.
# MySQL/MariaDB instead of SQLite: AVB_DB=mysql with DB_HOST, DB_NAME, DB_USER, DB_PASSWORD
# (an empty database the script may install into).
# Multisite (subdirectory network, MySQL/MariaDB only): AVB_MULTISITE=1. The plugin is
# network-activated and a second site is created at /site2/. Run PHPUnit with
# AVB_HTTP_HOST=<host:port of the site URL> so WordPress finds the network.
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
AVB_DB="${AVB_DB:-sqlite}"
if [ "$AVB_DB" = "mysql" ]; then
  : "${DB_HOST:?DB_HOST is required for AVB_DB=mysql}" "${DB_NAME:?}" "${DB_USER:?}" "${DB_PASSWORD?}"
  DB_DEFINES="define( 'DB_NAME', '$DB_NAME' ); define( 'DB_USER', '$DB_USER' ); define( 'DB_PASSWORD', '$DB_PASSWORD' ); define( 'DB_HOST', '$DB_HOST' );"
else
  if [ -n "$SQLITE_SOURCE_DIR" ]; then
    cp -R "$SQLITE_SOURCE_DIR" "$DIR/wp-content/plugins/sqlite-database-integration"
  else
    curl -fsSL "https://downloads.wordpress.org/plugin/sqlite-database-integration.zip" -o "$TMP/sqlite.zip"
    unzip -q "$TMP/sqlite.zip" -d "$DIR/wp-content/plugins/"
  fi
  sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#${DIR}/wp-content/plugins/sqlite-database-integration#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
    "$DIR/wp-content/plugins/sqlite-database-integration/db.copy" > "$DIR/wp-content/db.php"
  mkdir -p "$DIR/wp-content/database"
  DB_DEFINES="define( 'DB_NAME', 'wp' ); define( 'DB_USER', 'u' ); define( 'DB_PASSWORD', 'p' ); define( 'DB_HOST', 'localhost' ); define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', '.ht.sqlite' );"
fi
rm -rf "$TMP"

cat > "$DIR/wp-config.php" <<PHP
<?php
$DB_DEFINES
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
PHP
cat >> "$DIR/wp-config.php" <<'PHP'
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
# A minimal classic theme for the classic-theme e2e test (WordPress no longer ships one).
ln -sfn "$PLUGIN_DIR/tests/e2e/fixtures/themes/avb-classic-test" "$DIR/wp-content/themes/avb-classic-test"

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
global $wpdb;
echo "WordPress ", get_bloginfo( "version" ), " + ", ( defined( "DB_ENGINE" ) || defined( "SQLITE_DB_DROPIN_VERSION" ) ) ? "SQLite" : "MySQL " . $wpdb->db_server_info(), " ready on PHP ", PHP_VERSION, ", theme ", get_stylesheet(), ", plugin active.\n";
' "$DIR"

if [ "${AVB_MULTISITE:-0}" = "1" ]; then
  [ "$AVB_DB" = "mysql" ] || { echo "AVB_MULTISITE=1 needs AVB_DB=mysql" >&2; exit 1; }
  HOSTPORT="$(php -r '$u = parse_url( $argv[1] ); echo $u["host"], isset( $u["port"] ) ? ":" . $u["port"] : "";' "$URL")"
  php -d display_errors=stderr -r '
define( "WP_INSTALLING_NETWORK", true );
$_SERVER["HTTP_HOST"] = $argv[2];
require $argv[1] . "/wp-load.php";
require_once ABSPATH . "wp-admin/includes/upgrade.php";
require_once ABSPATH . "wp-admin/includes/network.php";
global $wpdb;
foreach ( $wpdb->tables( "ms_global" ) as $table => $prefixed ) { $wpdb->$table = $prefixed; }
install_network();
$r = populate_network( 1, $argv[2], "admin@example.com", "AVB Test Network", "/", false );
if ( is_wp_error( $r ) ) { fwrite( STDERR, $r->get_error_message() . "\n" ); exit( 1 ); }
' "$DIR" "$HOSTPORT"
  # Multisite constants go before wp-settings.php is loaded.
  php -r '
$f = $argv[1] . "/wp-config.php";
$c = file_get_contents( $f );
$ms = "define( \"WP_ALLOW_MULTISITE\", true ); define( \"MULTISITE\", true ); define( \"SUBDOMAIN_INSTALL\", false );\n"
	. "define( \"DOMAIN_CURRENT_SITE\", \"" . $argv[2] . "\" ); define( \"PATH_CURRENT_SITE\", \"/\" ); define( \"SITE_ID_CURRENT_SITE\", 1 ); define( \"BLOG_ID_CURRENT_SITE\", 1 );\n";
$anchor = "if ( ! defined( \x27ABSPATH\x27 ) )";
if ( false === strpos( $c, $anchor ) ) { fwrite( STDERR, "wp-config.php: ABSPATH line not found\n" ); exit( 1 ); }
file_put_contents( $f, str_replace( $anchor, $ms . $anchor, $c ) );
' "$DIR" "$HOSTPORT"
  php -d display_errors=stderr -r '
$_SERVER["HTTP_HOST"] = $argv[2]; $_SERVER["REMOTE_ADDR"] = "127.0.0.1";
require $argv[1] . "/wp-load.php";
require_once ABSPATH . "wp-admin/includes/plugin.php";
deactivate_plugins( "advercio-visual-builder/advercio-visual-builder.php" );
$r = activate_plugin( "advercio-visual-builder/advercio-visual-builder.php", "", true );
if ( is_wp_error( $r ) ) { fwrite( STDERR, $r->get_error_message() . "\n" ); exit( 1 ); }
$site = wp_insert_site( array( "domain" => $argv[2], "path" => "/site2/", "title" => "AVB Site 2", "user_id" => 1 ) );
if ( is_wp_error( $site ) ) { fwrite( STDERR, $site->get_error_message() . "\n" ); exit( 1 ); }
echo "Multisite network ready: ", count( get_sites() ), " sites, plugin network-active: ", is_plugin_active_for_network( "advercio-visual-builder/advercio-visual-builder.php" ) ? "yes" : "no", ".\n";
' "$DIR" "$HOSTPORT"
fi
