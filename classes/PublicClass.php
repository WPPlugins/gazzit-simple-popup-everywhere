<?php
namespace gazzit_simplepopup;
if ( ! defined( 'ABSPATH' ) ) exit;
class PublicClass extends abstractPublic
{
    function __construct(){

        add_action( 'init', [$this, 'add_post_type'] );
        add_action( 'init', [$this, 'create_taxonomy'], 0 );
        parent::__construct();
        $this->registerActions();
    }

    function add_post_type() {
        register_post_type( 'gazzit-simplepopup',
                array(
                        'labels' => array(
                                'name' => __( 'Popups' , 'gazzit-simple-popup-everywhere'),
                                'singular_name' => __( 'Popup' , 'gazzit-simple-popup-everywhere')
                        ),
                        'public' => true,
                        'show_in_rest' => true,
                        'show_in_menu' =>  'gazzit_simplepopup_welcome',
                        'supports' => array('title', 'editor', 'thumbnail', 'elementor', 'custom-fields'),
                        'has_archive' => true,
                        'rewrite'   => array( 'slug' => 'gazzit-simplepopup' ),
                        'menu_position' => 5,
                        'menu_icon' => 'dashicons-feedback',
                    // 'taxonomies' => array('cuisines', 'post_tag') // this is IMPORTANT
                )
        );
    }
    // Add popup taxonomy
    function create_taxonomy() {
        register_taxonomy('gazzit-simplepopup-category','gazzit-simplepopup', array(
            'hierarchical' => true,
            'labels' => array(
                'name' => __( 'Categories', 'gazzit-simple-popup-everywhere' ),
                'singular_name' => __( 'Category', 'gazzit-simple-popup-everywhere' ),
                'menu_name' => __( 'Categories' , 'gazzit-simple-popup-everywhere'),
                'all_items' => __( 'All Categories', 'gazzit-simple-popup-everywhere' ),
                'edit_item' => __( 'Edit Category', 'gazzit-simple-popup-everywhere' ),
                'update_item' => __( 'Update Category', 'gazzit-simple-popup-everywhere' ),
                'add_new_item' => __( 'Add Category', 'gazzit-simple-popup-everywhere' ),
                'new_item_name' => __( 'New Category', 'gazzit-simple-popup-everywhere' ),
            ),
            'show_in_menu' =>  'gazzit_simplepopup_welcome',
            'show_ui' => true,
            'show_in_rest' => true,
            'show_admin_column' => true,
        ));
    }

    function registerActions()
    {
        add_filter( 'elementor/entity/get_supported_post_types', [$this, 'add_elementor_cpt_support'] );

        add_filter( 'option_elementor_cpt_support', [$this, 'add_cpt_to_elementor_option'], 10, 1 );
        add_filter( 'default_option_elementor_cpt_support', [$this, 'add_cpt_to_elementor_option'], 10, 1 );
        add_filter( 'body_class', [$this, 'addExtraBodyClasses'] );
        add_filter( 'elementor/frontend/builder_config_data', function( $data, $post_id ) {
            if ( get_post_type( $post_id ) === 'gazzit-simplepopup' ) {
                if ( ! isset( $data['elementorPostOptions'] ) || is_null( $data['elementorPostOptions'] ) ) {
                    $data['elementorPostOptions'] = array();
                }
            }
            return $data;
        }, 10, 2 );
        // Elementor Pro document type registration hook
        add_filter( 'elementor/documents/get_types', [$this, 'register_elementor_document_type'] );

        add_action( 'wp_enqueue_scripts', [$this, 'elementorPreviewStyles'], 99 );
        add_action( 'wp_enqueue_scripts', [$this , 'preview_hook_css'], 100);
        add_action( 'wp_footer', [$this, 'footer_popup']);

        add_shortcode(GAZZIT_POPUP_SHORTCODE, [$this, 'show_popup']);
    }

    function register_elementor_document_type( $document_types ) {
        if ( class_exists( '\Elementor\Core\DocumentTypes\Page' ) ) {
            $document_types['gazzit-simplepopup'] = \Elementor\Core\DocumentTypes\Page::get_class_full_name();
        }
        return $document_types;
    }

    function add_elementor_cpt_support( $post_types ) {
        if ( ! is_array( $post_types ) ) {
            $post_types = array();
        }
        if ( ! in_array( 'gazzit-simplepopup', $post_types, true ) ) {
            $post_types[] = 'gazzit-simplepopup';
        }
        return $post_types;
    }
    function add_cpt_to_elementor_option( $value ) {
        if ( ! is_array( $value ) ) {
            $value = array( 'page', 'post' );
        }
        if ( ! in_array( 'gazzit-simplepopup', $value, true ) ) {
            $value[] = 'gazzit-simplepopup';
        }
        return $value;
    }

    function elementorPreviewStyles(){
        if($this->isElemetorPreview()) {
            wp_enqueue_style('gazzit_simplepopup_elementor_preview', plugins_url('admin/assets/css/elementor_preview.css', dirname(__FILE__)),[],GAZZIT_POPUP_VERSION);
        }
    }

    function preview_hook_css() {
        if (!$this->isElemetorPreview()) { // if not a preview return
            return;
        }
        $page_id        = get_the_ID();
        $page_settings_manager = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' );
        $page_settings_model = $page_settings_manager->get_model( $page_id );
        $gazzit_simplepopup_background_curtain = $page_settings_model->get_settings( 'gazzit_simplepopup_background_curtain' );
        $gazzit_simplepopup_background = $page_settings_model->get_settings( 'gazzit_simplepopup_background' );
        $gazzit_simplepopup_width = $page_settings_model->get_settings( 'gazzit_simplepopup_width' );
        if($gazzit_simplepopup_width){
            $width = $gazzit_simplepopup_width['size'].$gazzit_simplepopup_width['unit'];
        }else{
            $width = '600px';
        }
        ob_start();
        ?>

        .gazzit_simplepopup_elementor_preview{
            background-color: <?php echo ($gazzit_simplepopup_background_curtain ? esc_html($gazzit_simplepopup_background_curtain) : 'rgba(0,0,0,0.5)'); ?>;
        }
        .gazzit_simplepopup_elementor_preview div.elementor-edit-area{
            z-index: 101;
            width: 30%;
            min-height: 25%;
            top: 15%;
            left: 50%;
            transform: translate(-50%, 0%);
            position: fixed;
            background: #fff;
            border: 1px #ccc solid;
            border-radius: 5px;
            background-color: <?php echo ($gazzit_simplepopup_background ? esc_html($gazzit_simplepopup_background) : 'rgba(0,0,0,0.5)'); ?>;
        }
        .gazzit_simplepopup_elementor_preview div.elementor-edit-area {
            width: <?php echo esc_html($width);?>;
        }
        <?php
        $custom_css = ob_get_contents();
        ob_end_clean();

        wp_add_inline_style( 'gazzit_simplepopup_elementor_preview', $custom_css );
    }


    function addExtraBodyClasses( $classes ) {
        global $post;
        if( isset($post->post_type) && $post->post_type == 'gazzit-simplepopup' ) {
            array_push( $classes, 'gazzit-simplepopup' );
            if ($this->isElemetorPreview()) {
                array_push($classes, 'gazzit_simplepopup_elementor_preview');
            }
        }
        return $classes;
    }



    public function setPostAssets($post){
        $this->view->loadScripts('public_style1.js');
        $this->view->loadStyles('public_style1.css');
    }

    function show_popup($atts){
        $this->loadAssets();
        $post_id = absint($atts['id']);
        $post_id = isset($atts['id']) ? absint($atts['id']) : 0;
        if ( ! $post_id ) {
            return '';
        }

        $post = get_post($post_id);
        if ( ! $post ) {
            return '';
        }
        $post = get_post($post_id);
        $this->setPostAssets($post);
        $this->view->post = $post;
        return wp_kses_post($this->view->render('popup.tpl.php'));
    }
    function footer_popup(){
        if(!$this->isElemetorPreview()) {
            $this->loadAssets();
            $args = [
                'post_type' => 'gazzit-simplepopup',
                'post_status' => ['publish'],
                'suppress_filters' => false,
                'numberposts' => 100,
                'orderby' => 'date',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                'meta_query'     => [
                    [
                        'key'      => 'settings_gazzit_simplepopup_position',
                        'value'    => 'website',
                    ]
                ]
            ];
            $the_query = new \WP_Query( $args );
            if ( $the_query->have_posts() ) {
                $posts = $the_query->posts;
                foreach($posts as $post) {
                    $this->view->post = $post;
                    $this->setPostAssets($post);
                    $html = $this->view->render('popup.tpl.php');
                    echo wp_kses_post($html);
                }
            }
        }
        return '';
    }


    /**
     * Take care of anything that needs all plugins to be loaded
     */
    public function loadAssets() {
        wp_enqueue_script("jquery");
        wp_enqueue_script("jquery-serialize-object");
        $this->view->loadScripts('public_global.js');
        $this->view->loadStyles('public_global.css');

    }

    function init(){
    }


    public function plugins_loaded() {

    }

    public function loadClasses(){

    }

    public function changeFilters(){

    }

}

?>