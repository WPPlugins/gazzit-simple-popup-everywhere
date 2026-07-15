<?php

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) exit;
class abstractPublic
{
    public $page_url = '';
    public $page_url_key = '';

    public $view;


    public $wpdb;

    private $_pages = array(
        'welcome' => 'spopup_welcome',
        'popups' => 'spopup_popups',
        'settings' => 'spopup_settings',
    );

    function __construct()
    {
        global $wpdb;
        $this->view = new View();
        $this->view->setPluginTemplates();

        $this->wpdb = $wpdb;

        $this->setMessage();
        $this->setError();
    }

    public function getPage($page = false){
        if($page){
            return $this->_pages[$page];
        }else{
            return $this->_pages;
        }
    }
    public function generateUrls($args = array()){
        $args = array_merge(array('page' => $this->page_url), $args);
        return add_query_arg($args, admin_url( 'admin.php') );
    }

    public function generateUrlsAjax($args = array()){
        $args = array_merge(array('page' => $this->page_url), $args);
        return add_query_arg($args, admin_url( 'admin-ajax.php') );
    }

    public function makeMagicFromArray($arr){
        $obj = new Magic();
        if(self::isAjax()) {
            foreach ($arr as $k => $v) {
                $obj->{$k} =  self::strip_slashes_recursive($v);
            }
        }else{
            foreach ($arr as $k => $v) {
                $obj->{$k} = self::strip_slashes_recursive($v);
            }
        }
        return $obj;
    }
    public static function strip_slashes_recursive( $variable )
    {
        if ( is_string( $variable ) )
            return sanitize_text_field( $variable ) ;
        if ( is_array( $variable ) )
            foreach( $variable as $i => $value )
                $variable[ $i ] = self::strip_slashes_recursive( $value ) ;

        return $variable ;
    }

    public static function isAjax(){
        if(empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_X_REQUESTED_WITH']))) != 'xmlhttprequest')){
            return false;
        }
        return true;
    }

    public function setError( $error = false ) {
        $errors = is_array( $this->view->errors ) ? $this->view->errors : array();

        if ( ! empty( $_SESSION['gazzit_simplepopup_errors'] ) && is_array( $_SESSION['gazzit_simplepopup_errors'] ) ) {
            // Очищаем массив целиком (включая вложенные элементы)
            $session_errors = map_deep( $_SESSION['gazzit_simplepopup_errors'], 'sanitize_text_field' );
            foreach ( $session_errors as $err ) {
                $errors[] = $err;
            }
            unset( $_SESSION['gazzit_simplepopup_errors'] );
        }
        if ( $error ) {
            $errors[] = is_array( $error ) ? map_deep( $error, 'sanitize_text_field' ) : sanitize_text_field( $error );
        }
        $this->view->errors = $errors;
    }

    public function setMessage( $message = false ) {
        $messages = is_array( $this->view->messages ) ? $this->view->messages : array();

        if ( ! empty( $_SESSION['gazzit_simplepopup_messages'] ) && is_array( $_SESSION['gazzit_simplepopup_messages'] ) ) {
            // Рекурсивно очищаем вложенные массивы сообщений
            $session_messages = map_deep( $_SESSION['gazzit_simplepopup_messages'], 'sanitize_text_field' );
            foreach ( $session_messages as $msg ) {
                $messages[] = $msg;
            }
            unset( $_SESSION['gazzit_simplepopup_messages'] );
        }
        if ( $message ) {
            $messages[] = is_array( $message ) ? map_deep( $message, 'sanitize_text_field' ) : sanitize_text_field( $message );
        }
        $this->view->messages = $messages;
    }

    public function setErrorNextPage($error)
    {
        if(!isset($_SESSION['gazzit_simplepopup_errors'])){
            $_SESSION['gazzit_simplepopup_errors'] = array();
        }
        if($error){
            $_SESSION['gazzit_simplepopup_errors'][] = $error;
        }
    }

    public function setMessageNextPage($message = false)
    {
        if(!isset($_SESSION['gazzit_simplepopup_messages'])){
            $_SESSION['gazzit_simplepopup_messages'] = array();
        }
        if($message){
            $_SESSION['gazzit_simplepopup_messages'][] = $message;
        }
    }

    public function _redirect($url, $code = 302){
        wp_safe_redirect($url, $code);
        wp_die();
    }

    public function is_preview(  ) {
        $preview = false;
        if(class_exists('\Elementor\Utils')) {
            if ( isset( $_GET['preview'] ) ) {
                $preview = sanitize_text_field( wp_unslash( $_GET['preview'] ) );
            }
        }
        return 'true' === $preview ;
    }
    function isElemetorPreview(){
        $return = false;
        if ( ! function_exists( 'is_plugin_active' ) )
            require_once( ABSPATH . '/wp-admin/includes/plugin.php' );

        if ( is_plugin_active('elementor/elementor.php') ) {

            if(
                \Elementor\Plugin::$instance->preview->is_preview_mode()
                || \Elementor\Plugin::$instance->editor->is_edit_mode()
                || $this->is_preview()
            ){
                $return = true;
            }
        }
        return $return;
    }
}