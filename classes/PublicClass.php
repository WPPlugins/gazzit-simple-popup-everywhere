<?php
namespace gazzit_simplepopup;
if ( ! defined( 'ABSPATH' ) ) exit;
class PublicClass extends abstractPublic
{
    /**
     * IDs of popups that were actually rendered on the current front-end
     * request (via shortcode or site-wide display), so we can offer quick
     * edit links for them in the admin bar.
     *
     * @var int[]
     */
    protected $displayed_popup_ids = array();

    /**
     * The single instance created during plugin bootstrap. Exposed so other
     * code (e.g. PopupWidget) can call show_popup() directly instead of
     * either creating a second instance (which would re-register every hook
     * a second time) or round-tripping through do_shortcode() string building.
     *
     * @var self|null
     */
    protected static $instance;

    function __construct(){

        self::$instance = $this;

        add_action( 'init', [$this, 'add_post_type'] );
        add_action( 'init', [$this, 'create_taxonomy'], 0 );
        parent::__construct();
        $this->registerActions();
    }

    /**
     * @return self|null
     */
    public static function get_instance() {
        return self::$instance;
    }

    function add_post_type() {
        register_post_type( 'gazzit-simplepopup',
                array(
                        'labels' => array(
                                'name'               => __( 'Simple Popups', 'gazzit-simple-popup-everywhere' ),
                                'singular_name'      => __( 'Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'add_new'            => __( 'Add Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'add_new_item'       => __( 'Add Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'edit_item'          => __( 'Edit Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'new_item'           => __( 'New Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'view_item'          => __( 'View Simple Popup', 'gazzit-simple-popup-everywhere' ),
                                'search_items'       => __( 'Search Simple Popups', 'gazzit-simple-popup-everywhere' ),
                                'not_found'          => __( 'No simple popups found', 'gazzit-simple-popup-everywhere' ),
                                'not_found_in_trash' => __( 'No simple popups found in Trash', 'gazzit-simple-popup-everywhere' ),
                                'all_items'          => __( 'All Simple Popups', 'gazzit-simple-popup-everywhere' ),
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

        add_filter( 'elementor/utils/get_public_post_types', [$this, 'add_cpt_to_elementor_option'], 10, 1 );
        add_filter( 'body_class', [$this, 'addExtraBodyClasses'] );
        add_filter( 'elementor/frontend/builder_config_data', [$this, 'builder_config_data'], 10, 2 );
        // Elementor Pro document type registration hook
        add_filter( 'elementor/documents/get_types', [$this, 'register_elementor_document_type'] );

        add_action( 'wp_enqueue_scripts', [$this, 'elementorPreviewStyles'], 99 );
        add_action( 'wp_enqueue_scripts', [$this , 'preview_hook_css'], 100);
        add_action( 'wp_enqueue_scripts', [$this, 'loadAssets'] );
        add_action( 'wp_footer', [$this, 'render_close_button_preview'] );
        add_action( 'wp_footer', [$this, 'footer_popup']);
        add_action( 'admin_bar_menu', [$this, 'add_admin_bar_popup_links'], 100 );

        add_shortcode(GAZZIT_POPUP_SHORTCODE, [$this, 'show_popup_shortcode']);

        add_action( 'elementor/elements/categories_registered', [$this, 'register_elementor_category'] );
        add_action( 'elementor/widgets/register', [$this, 'register_elementor_widget'] );
        add_action( 'elementor/editor/before_enqueue_scripts', [$this, 'enqueue_elementor_editor_script'] );
    }

    /**
     * Loads a small script that only runs inside the Elementor EDITOR itself
     * (the parent window, not the preview iframe) - see elementor-editor.js
     * for what it does and why.
     */
    function enqueue_elementor_editor_script() {
        wp_enqueue_script(
                'gazzit_simplepopup_elementor_editor',
                GAZZIT_POPUP_PLUGIN_URL . 'templates/default/js/elementor-editor.js',
                [ 'jquery', 'elementor-editor' ],
                GAZZIT_POPUP_VERSION,
                true
        );
    }

    function builder_config_data ( $data, $post_id ) {
        if ( get_post_type( $post_id ) === 'gazzit-simplepopup' ) {
            if ( ! isset( $data['elementorPostOptions'] ) || is_null( $data['elementorPostOptions'] ) ) {
                //$data['elementorPostOptions'] = array();
            }
        }
        return $data;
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
            // GAZZIT_POPUP_PLUGIN_URL (the plugin's own root URL) is used
            // directly here rather than plugins_url() + __FILE__/dirname(),
            // since this file (classes/PublicClass.php) and the target CSS
            // (admin/assets/css/elementor_preview.css) sit in different
            // subfolders - there's no single dirname() trick that resolves
            // correctly for both at once without being fragile.
            wp_enqueue_style('gazzit_simplepopup_elementor_preview', GAZZIT_POPUP_PLUGIN_URL . 'admin/assets/css/elementor_preview.css',[],GAZZIT_POPUP_VERSION);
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

    /**
     * While editing a popup directly in Elementor, its close button never
     * actually renders on the canvas - popup.tpl.php (which builds the real
     * .close button) only runs when the popup is displayed somewhere via
     * show_popup()/footer_popup(), never when you're just editing the
     * popup's own post. This injects a preview-only close button into the
     * canvas so you can see and style it while working, with every text/
     * icon variant pre-rendered but hidden - switching between them (and
     * updating colors) is handled entirely via CSS classes/selectors, not
     * by rebuilding the HTML, so it can update live without a reload (see
     * elementor-editor.js and window.gazzitSimplePopupUpdateClosePreview()
     * in public_global.js).
     */
    function render_close_button_preview() {
        if ( ! $this->isElemetorPreview() ) {
            return;
        }

        $post_id = get_the_ID();
        if ( ! $post_id || 'gazzit-simplepopup' !== get_post_type( $post_id ) ) {
            return;
        }

        $close_type = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_type', true );
        $close_type = $close_type ? $close_type : 'text';
        $close_text = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_text', true );
        $close_text = $close_text ? $close_text : __( 'Close', 'gazzit-simple-popup-everywhere' );
        $close_icon = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_icon', true );
        $close_position = get_post_meta( $post_id, 'settings_gazzit_simplepopup_close_position', true );
        $close_position = $close_position ? $close_position : 'right';

        $gazzit_simplepopup_close_icons = gazzit_simplepopupGetCloseIcons();
        $icon_class = ( 'icon' === $close_type && $close_icon && isset( $gazzit_simplepopup_close_icons[ $close_icon ] ) )
                ? ' gsp-icon-' . sanitize_html_class( $close_icon )
                : '';

        // Per-icon "show the matching one" rules, generated here rather than
        // hardcoded in a stylesheet, since the icon set is filterable
        // (gazzit_simplepopup_close_icons) and can't be known in advance.
        $icon_css = '';
        foreach ( $gazzit_simplepopup_close_icons as $slug => $icon ) {
            $safe_slug = sanitize_html_class( $slug );
            $icon_css .= ".gazzit-simplepopup-close-preview.gsp-icon-{$safe_slug} .gsp-close-icon[data-icon=\"{$safe_slug}\"] { display: inline-flex; }";
        }
        ?>
        <style>
            .gazzit-simplepopup-close-preview {
                position: absolute;
                top: 10px;
                right: var(--gsp-close-h, 10px);
                z-index: 999999;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 26px;
                height: 26px;
                padding: 0 10px;
                box-sizing: border-box;
                border-radius: 5px;
                background: transparent;
                color: #000000;
                font-family: sans-serif;
                font-size: 13px;
                font-weight: 500;
                line-height: 1;
                pointer-events: none;
                transition: background-color 0.15s ease, color 0.15s ease;
            }
            /* Position: left swaps which edge the horizontal-offset
               variable applies to. Toggled live by elementor-editor.js
               whenever the "Close button position" field changes. */
            .gazzit-simplepopup-close-preview[data-close-position="left"] {
                right: auto;
                left: var(--gsp-close-h, 10px);
            }
            .gazzit-simplepopup-close-preview .gsp-close-text { display: none; }
            .gazzit-simplepopup-close-preview[data-close-type="text"] .gsp-close-text { display: inline; }
            .gazzit-simplepopup-close-preview .gsp-close-icon { display: none; }
            .gazzit-simplepopup-close-preview .gsp-close-icon svg { display: block; width: 1.1em; height: 1.1em; }
            <?php echo $icon_css; ?>
        </style>
        <div class="gazzit-simplepopup-close-preview<?php echo esc_attr( $icon_class ); ?>" data-close-type="<?php echo esc_attr( $close_type ); ?>" data-close-position="<?php echo esc_attr( $close_position ); ?>">
            <span class="gsp-close-text"><?php echo esc_html( $close_text ); ?></span>
            <?php foreach ( $gazzit_simplepopup_close_icons as $slug => $icon ) : ?>
                <span class="gsp-close-icon" data-icon="<?php echo esc_attr( $slug ); ?>"><?php echo $icon['svg']; ?></span>
            <?php endforeach; ?>
        </div>
        <?php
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

    /**
     * Render a single popup. Accepts optional per-placement overrides - e.g.
     * from PopupWidget - that apply only to this specific render and never
     * modify the popup's own saved settings. Leaving an override empty means
     * "use whatever is saved on the popup".
     *
     * Note: visual settings (width/background/background_curtain/margin/
     * padding) are NOT handled here - PopupWidget applies those itself via
     * Elementor's native 'selectors' mechanism, entirely client-side with no
     * AJAX round-trip, since routing them through a full PHP re-render on
     * every drag/keystroke was what made the live preview feel sluggish.
     *
     * @param array $atts {
     *     @type int    $id           Popup post ID. Required.
     *     @type string $delay        Optional override, in seconds.
     *     @type string $splash_close Optional override, '1' or '0'.
     *     @type string $class        Optional override, a CSS class.
     * }
     */
    /**
     * Shortcode callback for [gazzit-simplepopup]. A shortcode dropped into
     * a post's own content runs through the_content() filter processing
     * for THAT post - which many themes also call in a loop on archive/blog
     * listing pages to show previews of multiple posts at once (rather
     * than the_excerpt(), which doesn't process shortcodes). Without this
     * check, a popup embedded in one post's content would fire once per
     * post shown on the listing page, not just when actually viewing that
     * post.
     *
     * is_singular() is true only when viewing an actual single post/page
     * directly, so this only suppresses the SHORTCODE path on listing/
     * archive pages. It deliberately does NOT gate show_popup() itself -
     * the "Simple Popup" Elementor widget calls that directly (see
     * PopupWidget::render()), so dropping the widget into an Elementor
     * Theme Builder archive/loop-item template still shows it there, since
     * that's an explicit placement rather than content being looped as an
     * excerpt.
     */
    function show_popup_shortcode($atts){
        if ( ! is_singular() ) {
            return '';
        }
        return $this->show_popup($atts);
    }

    function show_popup($atts){
        $this->loadAssets();

        $atts = shortcode_atts(
                [
                        'id'           => 0,
                        'delay'        => '',
                        'splash_close' => '',
                        'class'        => '',
                ],
                $atts,
                GAZZIT_POPUP_SHORTCODE
        );

        $post_id = absint( $atts['id'] );
        if ( ! $post_id ) {
            return '';
        }

        $post = get_post($post_id);
        if ( ! $post ) {
            return '';
        }
        $this->setPostAssets($post);
        $this->view->post = $post;
        $this->view->overrides = [
                'delay'        => '' !== $atts['delay'] ? absint( $atts['delay'] ) : '',
                'splash_close' => '' !== $atts['splash_close'] ? (string) absint( $atts['splash_close'] ) : '',
                'class'        => '' !== $atts['class'] ? sanitize_html_class( $atts['class'] ) : '',
        ];
        $this->displayed_popup_ids[ $post_id ] = $post_id;
        // Not wrapped in wp_kses_post() here: the template embeds its own
        // <script>/<style> tags (needed so they survive Elementor's
        // render_widget AJAX fragment responses - see popup.tpl.php), which
        // wp_kses_post() would strip. The genuinely untrusted bits (the
        // popup's own post_content / Elementor builder content) are already
        // sanitized individually inside the template.
        return $this->view->render('popup.tpl.php');
    }

    /**
     * Query the popups configured to appear site-wide (position = website).
     * Shared between footer_popup() (which outputs them) and
     * add_admin_bar_popup_links() (which needs to know about them before
     * wp_footer has run, since the admin bar is rendered earlier).
     *
     * @return \WP_Post[]
     */
    protected function get_website_popups() {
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

        return $the_query->have_posts() ? $the_query->posts : [];
    }

    function footer_popup(){
        if(!$this->isElemetorPreview()) {
            $this->loadAssets();
            $posts = $this->get_website_popups();
            foreach($posts as $post) {
                $this->view->post = $post;
                // Site-wide popups always use their own saved settings -
                // never leftover overrides from an unrelated show_popup() call.
                $this->view->overrides = [];
                $this->setPostAssets($post);
                $html = $this->view->render('popup.tpl.php');
                // See show_popup() - not wrapped in wp_kses_post() here for
                // the same reason (it would strip the template's own inline
                // <script>/<style> tags).
                echo $html;
                $this->displayed_popup_ids[ $post->ID ] = $post->ID;
            }
        }
        return '';
    }

    /**
     * Add a submenu to the admin bar linking straight to the editor
     * (Elementor or the standard WP editor) for every popup that was
     * actually displayed on the current front-end page.
     *
     * @param \WP_Admin_Bar $wp_admin_bar
     */
    function add_admin_bar_popup_links( $wp_admin_bar ) {

        if ( is_admin() || ! is_admin_bar_showing() || ! current_user_can( 'edit_posts' ) ) {
            return;
        }

        // Site-wide popups are queried directly here rather than relying on
        // footer_popup() having already run: the admin bar is rendered on
        // wp_footer at priority 0, while footer_popup() runs at the default
        // priority 10, i.e. after the admin bar has already been built.
        foreach ( $this->get_website_popups() as $post ) {
            $this->displayed_popup_ids[ $post->ID ] = $post->ID;
        }

        if ( empty( $this->displayed_popup_ids ) ) {
            return;
        }

        $wp_admin_bar->add_node( [
                'id'    => 'gazzit-simplepopup-edit',
                'title' => $this->get_admin_bar_icon_svg() . esc_html__( 'Edit Simple Popups', 'gazzit-simple-popup-everywhere' ),
                'href'  => false,
        ] );

        $added_any = false;

        foreach ( $this->displayed_popup_ids as $popup_id ) {

            if ( ! current_user_can( 'edit_post', $popup_id ) ) {
                continue;
            }

            $post = get_post( $popup_id );
            if ( ! $post ) {
                continue;
            }

            $edit_url = $this->get_popup_edit_url( $popup_id );
            if ( ! $edit_url ) {
                continue;
            }

            $title = $post->post_title !== '' ? $post->post_title : sprintf(
            /* translators: %d: popup ID */
                    __( 'Popup #%d', 'gazzit-simple-popup-everywhere' ),
                    $popup_id
            );

            $wp_admin_bar->add_node( [
                    'id'     => 'gazzit-simplepopup-edit-' . $popup_id,
                    'parent' => 'gazzit-simplepopup-edit',
                    'title'  => esc_html( $title ),
                    'href'   => esc_url( $edit_url ),
            ] );

            $added_any = true;
        }

        // Nothing the current user is allowed to edit: remove the empty parent node.
        if ( ! $added_any ) {
            $wp_admin_bar->remove_node( 'gazzit-simplepopup-edit' );
        }
    }

    /**
     * The same icon used for the plugin's main admin menu item
     * (see AdminClass::admin_menu()), inlined as raw SVG rather than a
     * base64 <img> so its stroke="currentColor" inherits the admin bar's
     * text color instead of staying a fixed color.
     *
     * @return string
     */
    protected function get_admin_bar_icon_svg() {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px;vertical-align:text-bottom;margin-right:4px;"><rect x="2" y="5" width="11" height="9" rx="1.5"></rect><line x1="5" y1="8" x2="10" y2="8" stroke-width="1.5"></line><line x1="5" y1="11" x2="8" y2="11" stroke-width="1.5"></line><path d="M16 3l1.5 1.5M17.5 14.5L16 16M13 9h2m-2 9h2" stroke-width="1.5"></path></svg>';
    }

    /**
     * Register a dedicated Elementor element category for this plugin,
     * so the popup widget doesn't just get dumped into "General".
     *
     * @param \Elementor\Elements_Manager $elements_manager
     */
    function register_elementor_category( $elements_manager ) {
        $elements_manager->add_category(
                'gazzit-simplepopup',
                [
                        'title' => esc_html__( 'Simple Popups', 'gazzit-simple-popup-everywhere' ),
                        'icon' => 'eicon-lightbox',
                ]
        );
    }

    /**
     * Register the "Simple Popup" Elementor widget. The widget class is
     * loaded lazily right here, rather than at plugin init, since it
     * extends \Elementor\Widget_Base, which is only guaranteed to exist
     * once Elementor itself has fired this hook.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager
     */
    function register_elementor_widget( $widgets_manager ) {
        gazzit_simplepopupPluginLoadClass( 'PopupWidget.php' );
        $widgets_manager->register( new PopupWidget() );
    }

    /**
     * Get the correct edit URL for a popup: the Elementor editor if the
     * popup was built with Elementor, otherwise the standard WP editor.
     *
     * @param int $popup_id
     * @return string|false
     */
    protected function get_popup_edit_url( $popup_id ) {

        if ( gazzit_simplepopupIsElementorActive() ) {
            $document = \Elementor\Plugin::$instance->documents->get( $popup_id );
            if ( $document && $document->is_built_with_elementor() ) {
                return $document->get_edit_url();
            }
        }

        return get_edit_post_link( $popup_id, 'raw' );
    }


    /**
     * Take care of anything that needs all plugins to be loaded
     */
    public function loadAssets() {
        wp_enqueue_script("jquery");
        wp_enqueue_script("jquery-serialize-object");
        $gazzit_simplepopup_script_handle = $this->view->loadScripts('public_global.js');
        if ( $gazzit_simplepopup_script_handle ) {
            // Note: like wp_add_inline_script(), this only actually prints
            // during a normal wp_head()/wp_footer() page load - it would
            // NOT survive being reached only via Elementor's render_widget
            // AJAX call (see popup.tpl.php for why). Not an issue today
            // since setLoader() - the only place this string is used - is
            // currently dead code, but worth knowing if it's ever wired up
            // from a context that can be AJAX-only.
            wp_localize_script( $gazzit_simplepopup_script_handle, 'gazzitSimplePopupL10n', array(
                    'loading' => __( 'Loading...', 'gazzit-simple-popup-everywhere' ),
            ) );
        }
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