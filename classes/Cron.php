<?php
namespace gazzit_simplepopup;
if ( ! defined( 'ABSPATH' ) ) exit;
class Cron extends abstractPublic
{
    function __construct(){
        parent::__construct();
        $this->registerActions();
    }

    function registerActions(){
        add_action('wp_ajax_gazzit_simplepopup_cron_job', array($this, 'cronStart'));
        add_action('wp_ajax_nopriv_gazzit_simplepopup_cron_job', array($this, 'cronStart'));
    }

    function init(){

    }

    public function loadClasses(){
        //WPSCLoadClass('checker');
    }

    public function cronStart(){
        $this->loadClasses();
        echo 'Start cron';
    }
}

?>