<?php
/**
 * Created by PhpStorm.
 * User: Vitek
 * Date: 07.12.2015
 * Time: 14:40
 */

namespace gazzit_simplepopup;
if ( ! defined( 'ABSPATH' ) ) exit;
class Abstract_Admin extends abstractPublic{

    protected $_global_template = 'global.tpl.php';

    function __construct()
    {

        parent::__construct();
        //$this->addMetaBox();
        $this->includeLists();

        $this->view->setIsAdmin(true);
        $this->view->page_url = $this->page_url = $this->getPage($this->page_url_key);
        $this->view->_pages = $this->getPage();

        $this->addCssJsAdmin();

    }




    public function includeLists(){
        $dir = dirname(__FILE__).'/lists/';
        $files = scandir($dir);
        foreach($files as $file){
            if($file == '..' || $file == '.'){ continue; }
            require_once($dir.$file);
        }
    }

    public function addCssJsAdmin(){
        wp_enqueue_style('gazzit_simplepopup_admin', plugins_url('assets/css/admin.css?va='.wp_rand(9999,999999), dirname(__FILE__) ),[],GAZZIT_POPUP_VERSION, true);
        wp_enqueue_script('gazzit_simplepopup_admin', plugins_url('assets/js/admin.js?va='.wp_rand(9999,999999), dirname(__FILE__) ),[],GAZZIT_POPUP_VERSION, true);
    }



    function generateRandomString($length = 10, $string_param = false /*lover, upper, digit*/) {
        switch ($string_param) {
            case 'lover':
                $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
                break;
            case 'upper':
                $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
                break;
            case 'digit':
                $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
                break;
            default:
                $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
                break;
        }
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[wp_rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    public function setGlobalTemplate($tpl){
        $this->_global_template = $tpl;
    }

    public function render($filename){
        $this->view->_global_content = $this->view->render($filename);
        return $this->view->render($this->_global_template);
    }
} 