<?php
namespace gazzit_simplepopup;
if ( ! defined( 'ABSPATH' ) ) exit;
class AdminWelcome extends Abstract_Admin
{
    public $page_url = '';
    public $page_url_key = 'welcome';
    public static $static_page_url_key = 'welcome';

    function __construct(){
        parent::__construct();
        $this->view->url = $this->generateUrls();
    }

    function index()
    {
        echo esc_html($this->render('welcome.php'));
    }
}

?>