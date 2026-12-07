<?php
/**
 * Plugin Name:       GazzIT Simple Popup Everywhere
 * Plugin URI:        https://spe.gazzit.nl
 * Description:       Lightweight popup builder for the WordPress Block Editor and Elementor. Show popups site-wide or anywhere via a shortcode or an Elementor widget.
 * Version:           1.8.1
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            GazzIT
 * Author URI:        https://www.gazzit.nl
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gazzit-simple-popup-everywhere
 * Domain Path:       /languages
 *
 * @package GazzIT_Simple_Popup_Everywhere
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'GAZZIT_POPUP_VERSION' ) ) {
	return;
}

define( 'GAZZIT_POPUP_VERSION', '1.8.1' );
define( 'GAZZIT_POPUP_PLUGIN_FILE', __FILE__ );
define( 'GAZZIT_POPUP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GAZZIT_POPUP_PLUGIN_MAIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'GAZZIT_POPUP_PLUGIN_ID', 'gazzit-simple-popup-everywhere' );
define( 'GAZZIT_POPUP_CLASSES_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'classes/' );
define( 'GAZZIT_POPUP_INCLUDES_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'includes/' );
define( 'GAZZIT_POPUP_ADMIN_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'admin/' );
define( 'GAZZIT_POPUP_SHORTCODE', 'gazzit-simplepopup' );
define( 'GAZZIT_POPUP_POST_TYPE', 'gazzit-simplepopup' );

require_once GAZZIT_POPUP_INCLUDES_DIR . 'functions.php';
require_once GAZZIT_POPUP_INCLUDES_DIR . 'View.php';
require_once GAZZIT_POPUP_CLASSES_DIR . 'abstractPublic.php';
require_once GAZZIT_POPUP_CLASSES_DIR . 'PublicClass.php';

/**
 * Register the post type and flush rewrite rules on activation.
 */
function gazzit_simplepopup_activate() {
	\gazzit_simplepopup\PublicClass::register_content_types();
	flush_rewrite_rules();
	update_option( 'gazzit_simplepopup_version', GAZZIT_POPUP_VERSION, false );
}

/**
 * Flush rewrite rules on deactivation.
 */
function gazzit_simplepopup_deactivate() {
	flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'gazzit_simplepopup_activate' );
register_deactivation_hook( __FILE__, 'gazzit_simplepopup_deactivate' );

/**
 * Main plugin bootstrap.
 */
final class gazzit_simplepopup_Init {

	/**
	 * Singleton instance.
	 *
	 * @var gazzit_simplepopup_Init|null
	 */
	protected static $instance = null;

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'init', array( $this, 'maybe_upgrade' ), 20 );

		$public = new \gazzit_simplepopup\PublicClass();
		$public->init();

		if ( is_admin() ) {
			require_once GAZZIT_POPUP_ADMIN_DIR . 'AdminClass.php';
			$admin = new \gazzit_simplepopup\AdminClass();
			$admin->init();

			require_once GAZZIT_POPUP_ADMIN_DIR . 'EditorPreview.php';
			$editor_preview = new \gazzit_simplepopup\EditorPreview();
			$editor_preview->init();
		}
	}

	/**
	 * Get the singleton instance.
	 *
	 * @return gazzit_simplepopup_Init
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Load bundled translations. Translations from translate.wordpress.org
	 * (wp-content/languages/plugins) still take precedence.
	 */
	public function load_textdomain() {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The plugin ships its own translations in /languages.
		load_plugin_textdomain( 'gazzit-simple-popup-everywhere', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/**
	 * Run one-off upgrade tasks after the plugin is updated in place
	 * (activation hooks don't fire on updates).
	 */
	public function maybe_upgrade() {
		if ( get_option( 'gazzit_simplepopup_version' ) === GAZZIT_POPUP_VERSION ) {
			return;
		}
		// 1.5.0 changed the post type's archive/rewrite settings.
		flush_rewrite_rules();
		update_option( 'gazzit_simplepopup_version', GAZZIT_POPUP_VERSION, false );
	}
}

/**
 * Access the plugin bootstrap instance.
 *
 * @return gazzit_simplepopup_Init
 */
function gazzit_simplepopup_Instance() {
	return gazzit_simplepopup_Init::instance();
}

gazzit_simplepopup_Instance();
