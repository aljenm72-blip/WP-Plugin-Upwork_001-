<?php
/**
 * Shortcode and front-end asset enqueue for Bund Quote Tool.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bund_Tool_Shortcode {

	const SHORTCODE = 'collapsible_bund_tool';

	public static function register() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
	}

	public static function render( $atts ) {
		$GLOBALS['chatoyer_bund_tool_used'] = true;
		self::enqueue_assets();
		$bund_icon_path = CHATOYER_BUND_TOOL_PLUGIN_DIR . 'assets/images/bund_icon.png';
		$bund_icon_url  = file_exists( $bund_icon_path ) ? CHATOYER_BUND_TOOL_PLUGIN_URL . 'assets/images/bund_icon.png' : '';
		ob_start();
		include CHATOYER_BUND_TOOL_PLUGIN_DIR . 'templates/tool-markup.php';
		return ob_get_clean();
	}

	/**
	 * Enqueue CSS and JS for the bund tool (same as THE_FINAL.html inline styles/scripts).
	 * Called when the shortcode renders so assets load even though wp_enqueue_scripts runs before content.
	 */
	public static function enqueue_assets() {
		$ver = CHATOYER_BUND_TOOL_VERSION;
		$url = CHATOYER_BUND_TOOL_PLUGIN_URL;
		wp_enqueue_style(
			'chatoyer-bund-tool',
			$url . 'assets/css/bund-tool.css',
			array(),
			$ver
		);
		wp_enqueue_script(
			'chatoyer-bund-tool',
			$url . 'assets/js/bund-tool.js',
			array(),
			$ver,
			true
		);
		wp_localize_script( 'chatoyer-bund-tool', 'chatoyerBundTool', array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( Bund_Tool_Ajax::ACTION ),
			'chemicalDataUrl' => $url . 'assets/chemicalData.json',
			'bundIconUrl'     => $url . 'assets/images/bund_icon.png',
		) );
	}

	public static function maybe_enqueue() {
		if ( ! empty( $GLOBALS['chatoyer_bund_tool_used'] ) ) {
			self::enqueue_assets();
		}
	}
}
