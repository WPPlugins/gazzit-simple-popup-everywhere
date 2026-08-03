<?php
/*
 *

 * Plugin Name: GazzIT Simple Popup Everywhere
 * Plugin URI: http://simple-popup.gazzit.nl
 * Description: GazzIT Simple Popup Everywhere
 * Author: GazzIT
 * Author URI: http://www.gazzit.nl
 * Version: 1.0.1
 * Text Domain: gazzit-simple-popup-everywhere
 * Copyright: © 2012 GazzitB.V. (email : info@gazzit.nl)
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
*/

if (!defined('ABSPATH')) die('No direct access allowed');


/**
 * Flush rewrite rules on plugin activation.
 */
function gazzit_simplepopupActivationPluginActionBus()
{

    $public_class = new \gazzit_simplepopup\PublicClass();
    $public_class->add_post_type();
    flush_rewrite_rules();
}

function gazzit_simplepopupDeActivationPluginActionBus()
{
    flush_rewrite_rules();
}

register_activation_hook(__FILE__, 'gazzit_simplepopupActivationPluginActionBus');
register_deactivation_hook(__FILE__, 'gazzit_simplepopupDeActivationPluginActionBus');


if (!class_exists('gazzit_simplepopup_Init')) {

    define('GAZZIT_POPUP_DS', DIRECTORY_SEPARATOR);

    define('GAZZIT_POPUP_PLUGIN_URL', plugin_dir_url(__FILE__));
    define('GAZZIT_POPUP_PLUGIN_MAIN_PATH', plugin_dir_path(__FILE__));

    $gazzit_simplepopup_path_arr = explode(GAZZIT_POPUP_DS, trim(plugin_dir_url(__FILE__), GAZZIT_POPUP_DS));
    define('GAZZIT_POPUP_PLUGIN_FOLDER_NAME', end($gazzit_simplepopup_path_arr));
    define('GAZZIT_POPUP_PLUGIN_ID', GAZZIT_POPUP_PLUGIN_FOLDER_NAME);
    define('GAZZIT_POPUP_CLASSES_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'classes' . GAZZIT_POPUP_DS);
    define('GAZZIT_POPUP_INCLUDES_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'includes' . GAZZIT_POPUP_DS);
    define('GAZZIT_POPUP_ADMIN_DIR', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'admin' . GAZZIT_POPUP_DS);
    define('GAZZIT_POPUP_CLASSES_ADMIN_DIR', GAZZIT_POPUP_ADMIN_DIR . 'classes' . GAZZIT_POPUP_DS);
    define('GAZZIT_POPUP_TMP', GAZZIT_POPUP_PLUGIN_MAIN_PATH . 'tmp' . GAZZIT_POPUP_DS);
    define('GAZZIT_POPUP_SHORTCODE', 'gazzit-simplepopup');

    include GAZZIT_POPUP_INCLUDES_DIR . 'functions.php';

    define('GAZZIT_POPUP_VERSION', '1.0.1');

    class gazzit_simplepopup_Init
    {

        protected static $_instance = null;

        /**
         * Class constructor
         */
        public function __construct()
        {

            add_action('plugins_loaded', array($this, 'plugins_loaded'), 1);

            $this->loadClasses();


            require_once GAZZIT_POPUP_CLASSES_DIR . 'PublicClass.php';
            $admin = new \gazzit_simplepopup\PublicClass();
            $admin->init();
            if (
            is_admin()
            ) {
                require_once GAZZIT_POPUP_ADMIN_DIR . 'AdminClass.php';
                $admin = new \gazzit_simplepopup\AdminClass();
                $admin->init();
            }

            $this->registerCronJob();

        }

        public function registerCronJob()
        {
            gazzit_simplepopupPluginLoadClass('Cron.php');
            new \gazzit_simplepopup\Cron();
        }

        public function loadClasses()
        {
            gazzit_simplepopupPluginLoadInclude('Exception.php');
            gazzit_simplepopupPluginLoadInclude('Magic.php');
            gazzit_simplepopupPluginLoadInclude('Registry.php');
            gazzit_simplepopupPluginLoadInclude('View.php');
            gazzit_simplepopupPluginLoadClass('abstractPublic.php');
        }

        public static function instance()
        {
            if (empty(self::$_instance)) {
                self::$_instance = new self();
            }
            return self::$_instance;
        }

        public function plugins_loaded()
        {

            // load defaults
            gazzit_simplepopup_Instance()->set_default_options();

            // Loads the language file.
            //load_plugin_textdomain('gazzit-simple-popup-everywhere', false, dirname(plugin_basename(__FILE__)) . '/languages/');
        }

        /**
         * @return null
         */
        public function set_default_options()
        {

        }
    }

    function gazzit_simplepopup_Instance()
    {
        return gazzit_simplepopup_Init::instance();
    }

    gazzit_simplepopup_Instance();
}




