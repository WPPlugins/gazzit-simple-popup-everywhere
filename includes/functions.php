<?php
if (!defined('ABSPATH')) exit;
function gazzit_simplepopupPluginLoadClass($className){
    require_once(GAZZIT_POPUP_CLASSES_DIR . $className);
}

function gazzit_simplepopupPluginLoadAdminClass($className){
    require_once(GAZZIT_POPUP_CLASSES_ADMIN_DIR.$className);
}

function gazzit_simplepopupPluginLoadInclude($include){
    require_once(GAZZIT_POPUP_INCLUDES_DIR.$include);
}

function gazzit_simplepopupIsElementorActive(){
    return did_action('elementor/loaded');
}

