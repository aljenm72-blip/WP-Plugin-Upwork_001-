<?php
/**
 * Plugin Name: Chatoyer Collapsible Bund Quote Tool
 * Description: Single-page quote configurator for made-to-measure Collapsible Bunds. Use shortcode [collapsible_bund_tool]. Submissions stored in custom table; view in Bund Quote Requests admin.
 * Version: 1.0.0
 * Author: Aljen M.
 * Text Domain: chatoyer-bund-tool
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CHATOYER_BUND_TOOL_VERSION', '1.0.0' );
define( 'CHATOYER_BUND_TOOL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHATOYER_BUND_TOOL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CHATOYER_BUND_TOOL_PLUGIN_DIR . 'includes/class-bund-tool-db.php';
require_once CHATOYER_BUND_TOOL_PLUGIN_DIR . 'includes/class-bund-tool-ajax.php';
require_once CHATOYER_BUND_TOOL_PLUGIN_DIR . 'includes/class-bund-tool-admin.php';
require_once CHATOYER_BUND_TOOL_PLUGIN_DIR . 'includes/class-bund-tool-shortcode.php';
require_once CHATOYER_BUND_TOOL_PLUGIN_DIR . 'includes/class-bund-tool-setup.php';

register_activation_hook( __FILE__, function() {
	Bund_Tool_DB::create_table();
	Bund_Tool_Setup::on_activation();
	update_option( 'chatoyer_bund_tool_sales_setup_done', 1 );
} );

add_action( 'admin_init', function() {
	if ( get_option( 'chatoyer_bund_tool_sales_setup_done' ) ) {
		return;
	}
	Bund_Tool_Setup::on_activation();
	update_option( 'chatoyer_bund_tool_sales_setup_done', 1 );
}, 5 );

add_action( 'init', function() {
	Bund_Tool_Shortcode::register();
	Bund_Tool_Ajax::register();
	if ( is_admin() ) {
		Bund_Tool_Admin::register();
	}
} );
