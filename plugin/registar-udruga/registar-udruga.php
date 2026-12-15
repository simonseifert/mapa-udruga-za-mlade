<?php
/**
 * Plugin Name:       Registar udruga za mlade
 * Description:       Javni registar udruga za mlade Grada Rijeke: karta, popis, filtri i profili, te uređivanje udruga u administraciji WordPressa.
 * Version:           0.1.11
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Medusa Technologies
 * License:           GPL-2.0-or-later
 * Text Domain:       registar-udruga
 */

defined( 'ABSPATH' ) || exit;

define( 'RUD_VERSION', '0.1.11' );
define( 'RUD_FILE', __FILE__ );
define( 'RUD_DIR', plugin_dir_path( __FILE__ ) );
define( 'RUD_URL', plugin_dir_url( __FILE__ ) );

require_once RUD_DIR . 'includes/model.php';
require_once RUD_DIR . 'includes/log.php';
require_once RUD_DIR . 'includes/security.php';
require_once RUD_DIR . 'includes/rest.php';
require_once RUD_DIR . 'includes/export.php';
require_once RUD_DIR . 'includes/uninstall-helper.php';
require_once RUD_DIR . 'includes/frontend.php';
require_once RUD_DIR . 'includes/preview.php';
require_once RUD_DIR . 'includes/basemap.php';
require_once RUD_DIR . 'includes/import.php';
if ( is_admin() ) {
	require_once RUD_DIR . 'includes/admin-edit.php';
	require_once RUD_DIR . 'includes/admin-pages.php';
	require_once RUD_DIR . 'includes/admin-polish.php';
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once RUD_DIR . 'includes/cli.php';
}

register_activation_hook( __FILE__, function () {
	RUD_Model::register();
	RUD_Frontend::rewrites();
	RUD_Model::install_roles();
	RUD_Log::install();
	RUD_Model::seed_terms();
	RUD_Log::schedule_cleanup();
	add_option( RUD_Preview::OPT, '1' ); // prva aktivacija: zatvoreni pregled, javno tek kad Grad uključi
	RUD_Preview::key();
	flush_rewrite_rules();
	update_option( 'rud_db_version', RUD_VERSION );
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( RUD_Log::CRON );
	flush_rewrite_rules();
} );
