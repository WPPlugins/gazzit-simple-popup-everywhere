<?php
/**
 * Created by PhpStorm.
 * User: User2
 * Date: 28.03.2019
 * Time: 16:02
 */

namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) exit;
class AdminClass
{

    public $view;

    function __construct()
    {
        gazzit_simplepopupPluginLoadAdminClass('abstract_admin.php');
        $this->view = new View();
        $this->view->setIsAdmin(true);


    }

    public function init()
    {
        //return; // TODO Open Admin
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_menu', array($this, 'admin_menu'));

        add_filter('parent_file', array($this, 'highlightTaxoSubMenu'));

        $this->addMetaBox();
    }



    function addExtraBodyClasses( $classes ) {
        global $post;
        if($post->post_type == 'gazzit_simplepopup') {
            array_push( $classes, 'gazzit_simplepopup' );
            if ($this->isElemetorPreview()) {
                array_push($classes, 'gazzit_simplepopup_elementor_preview');
            }
        }
        return $classes;
    }


    function addMetaBox()
    {
        add_action('load-post.php', [$this, 'settings_post_meta_boxes_setup']);
        add_action('load-post-new.php', [$this, 'settings_post_meta_boxes_setup']);
    }

    function settings_post_meta_boxes_setup()
    {
        add_action('add_meta_boxes', [$this, 'settings_add_post_meta_boxes']);
        add_action('save_post', [$this, 'settings_save_post_class_meta'], 10, 2);
    }

    function settings_add_post_meta_boxes()
    {
        add_meta_box(
            'settings-post-class',      // Unique ID
            esc_html__('Simple popup settings', 'gazzit-simple-popup-everywhere'),    // Title
            [$this, 'settings_post_class_meta_box'],   // Callback function
            'gazzit-simplepopup',         // Admin page (or post type)
            'side',         // Context
            'default'         // Priority
        );
    }

    function settings_post_class_meta_box($post)
    { ?>

        <?php wp_nonce_field(basename(__FILE__), 'settings_gazzit_simplepopup_class_nonce'); ?>

        <p>
            <label for="settings-gazzit-simplepopup-style"><?php esc_html_e("Popup style", 'gazzit-simple-popup-everywhere'); ?></label>
            <br/>
            <input class="widefat" type="text" name="settings-gazzit-simplepopup-style" id="settings-gazzit-simplepopup-style"
                   value="<?php echo esc_attr(get_post_meta($post->ID, 'settings_gazzit_simplepopup_style', true)); ?>"/>
        </p>
        <p>
            <label for="settings-gazzit-simplepopup-class"><?php esc_html_e("Popup class", 'gazzit-simple-popup-everywhere'); ?></label>
            <br/>
            <input class="widefat" type="text" name="settings-gazzit-simplepopup-class" id="settings-gazzit-simplepopup-class"
                   value="<?php echo esc_attr(get_post_meta($post->ID, 'settings_gazzit_simplepopup_class', true)); ?>"/>
        </p>
        <p>
            <label for="settings-gazzit-simplepopup-position"><?php esc_html_e("Popup position", 'gazzit-simple-popup-everywhere'); ?></label>
            <br/><?php $position = get_post_meta($post->ID, 'settings_gazzit_simplepopup_position', true) ?>
            <select class="widefat" type="text" name="settings-gazzit-simplepopup-position" id="settings-gazzit-simplepopup-position">
                <option value="default" <?php selected($position, 'default')?> ><?php esc_html_e("Default", 'gazzit-simple-popup-everywhere'); ?></option>
                <option value="website" <?php selected($position, 'website')?> ><?php esc_html_e("Through website", 'gazzit-simple-popup-everywhere'); ?></option>
            </select>
        </p>
        <p>
            <label for="settings-gazzit-simplepopup-splash-close"><?php esc_html_e("Popup splash close", 'gazzit-simple-popup-everywhere'); ?></label>
            <br/><?php $splash_close = get_post_meta($post->ID, 'settings_gazzit_simplepopup_splash_close', true) ?>
            <select class="widefat" type="text" name="settings-gazzit-simplepopup-splash-close" id="settings-gazzit-simplepopup-splash-close">
                <option value="1" <?php selected($splash_close, '1')?> ><?php esc_html_e("Yes", 'gazzit-simple-popup-everywhere'); ?></option>
                <option value="0" <?php selected($splash_close, '0')?> ><?php esc_html_e("No", 'gazzit-simple-popup-everywhere'); ?></option>
            </select>
        </p>
        <p>
            <label for="settings-gazzit-simplepopup-delay"><?php esc_html_e("Popup show delay(seconds)", 'gazzit-simple-popup-everywhere'); ?></label>
            <br/><?php $delay = get_post_meta($post->ID, 'settings_gazzit_simplepopup_delay', true) ?>
            <select class="widefat" type="text" name="settings-gazzit-simplepopup-delay" id="settings-gazzit-simplepopup-delay">
                <option value="" <?php selected($delay, '')?> ><?php esc_attr_e("Default", 'gazzit-simple-popup-everywhere'); ?></option>
                <?php for($i=0;$i<100;$i++){?>
                <option value="<?php echo esc_attr($i);?>" <?php selected($delay, $i) ?> ><?php echo esc_html($i); ?></option>
                <?php } ?>
            </select>
        </p>
    <?php }


    function elementor_after_saved_elementor_data( $post_id, $editor_data ) {

        //sunchronize elementor data
        

    }

    /* Save the meta box’s post metadata. */
    function settings_save_post_class_meta($post_id, $post)
    {
        /* Verify the nonce before proceeding. */
        $nonce = '';
        if(isset($_POST['settings_gazzit_simplepopup_class_nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_POST['settings_gazzit_simplepopup_class_nonce']));
        }
        if (!wp_verify_nonce($nonce, basename(__FILE__)))
            return $post_id;

        /* Get the post type object. */
        $post_type = get_post_type_object($post->post_type);

        /* Check if the current user has permission to edit the post. */
        if (!current_user_can($post_type->cap->edit_post, $post_id))
            return $post_id;

        $this->saveMetaDB($post_id, '_wp_page_template', 'elementor_canvas');

        $style        = sanitize_text_field(wp_unslash(isset($_POST['settings-gazzit-simplepopup-style']) ? $_POST['settings-gazzit-simplepopup-style'] : ''));
        $position     = sanitize_text_field(wp_unslash(isset($_POST['settings-gazzit-simplepopup-position']) ? $_POST['settings-gazzit-simplepopup-position'] : ''));
        $delay        = absint(wp_unslash(isset($_POST['settings-gazzit-simplepopup-delay']) ? $_POST['settings-gazzit-simplepopup-delay'] : 0));
        $class        = sanitize_html_class(wp_unslash(isset($_POST['settings-gazzit-simplepopup-class']) ? $_POST['settings-gazzit-simplepopup-class'] : ''));
        $splash_close = absint(wp_unslash(isset($_POST['settings-gazzit-simplepopup-splash-close']) ? $_POST['settings-gazzit-simplepopup-splash-close'] : 0));

        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_style', $style);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_position', $position);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_delay', $delay);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_class', $class);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_splash_close', $splash_close);
    }

    function saveMetaFromPost($post_id, $meta_key, $post_value) {
        $new_meta_value = $post_value;
        $this->saveMetaDB($post_id, $meta_key, $new_meta_value);
    }

    function saveMetaDB($post_id, $meta_key, $new_meta_value){
        /* Get the meta value of the custom field key. */
        $meta_value = get_post_meta($post_id, $meta_key, true);
        /* If a new meta value was added and there was no previous value, add it. */
        if ($new_meta_value && '' == $meta_value)
            add_post_meta($post_id, $meta_key, $new_meta_value, true);
        /* If the new meta value does not match the old value, update it. */
        elseif ($new_meta_value && $new_meta_value != $meta_value)
            update_post_meta($post_id, $meta_key, $new_meta_value);
        /* If there is no new meta value but an old value exists, delete it. */
        elseif ('' == $new_meta_value && $meta_value)
            delete_post_meta($post_id, $meta_key, $meta_value);
    }


    function highlightTaxoSubMenu($parent_file)
    {
        global $submenu_file, $current_screen, $pagenow;
        if ($current_screen->post_type == 'gazzit-simplepopup') {
            if ($pagenow == 'edit-tags.php' && $current_screen->taxonomy == 'gazzit-simplepopup-category') {
                $submenu_file = 'edit-tags.php?taxonomy=gazzit-simplepopup-category&post_type=gazzit-simplepopup';
            }
            $parent_file = 'gazzit_simplepopup_welcome';//your parent menu slug
        }
        return $parent_file;
    }

    /**
     * Get the submenu items
     *
     * @return array
     */
    public function get_submenu_items()
    {
        $sub_menu_items = array(

            /*array(
                'create_submenu' => false,
                'order' => 15,
                'icon' => 'separator',
            ),*/
            array(
                'page_title' => __('Add popup', 'gazzit-simple-popup-everywhere'),
                'menu_title' => __('Add popup', 'gazzit-simple-popup-everywhere'),
                'menu_slug' => 'post-new.php?post_type=gazzit-simplepopup',
                'function' => false,
                'icon' => 'admin-new',
                'create_submenu' => true,
                'order' => 10,
            ),
            array(
                'page_title' => __('Categories', 'gazzit-simple-popup-everywhere'),
                'menu_title' => __('Categories', 'gazzit-simple-popup-everywhere'),
                'menu_slug' => 'edit-tags.php?taxonomy=gazzit-simplepopup-category&post_type=gazzit-simplepopup',
                'function' => false,
                'icon' => 'admin-tag',
                'create_submenu' => true,
                'order' => 10,
            ),

        );

        $sub_menu_items = apply_filters('gazzit_simplepopup_sub_menu_items', $sub_menu_items);

        return $sub_menu_items;
    }

    public function admin_init()
    {
        $taxonomy = 'gazzit-simplepopup';
        //add_filter( 'manage_' . $taxonomy . '_custom_column', [$this, 'shortcode_taxonomy_rows'],15, 3 );
        add_filter('manage_edit-' . $taxonomy . '_columns', [$this, 'shortcode_taxonomy_columns']);
        add_action('manage_' . $taxonomy . '_posts_custom_column', [$this, 'shortcode_taxonomy_rows'], 10, 2);
        if(gazzit_simplepopupIsElementorActive()) {
            add_action('elementor/documents/register_controls', [$this, 'register_document_controls']);
            add_action('elementor/editor/after_save', [$this, 'elementor_after_saved_elementor_data'], 10, 2 );
        }

    }

    function register_document_controls( $document ) {

        if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase || ! $document::get_property( 'has_elements' ) ) {
            return;
        }

        $document->start_controls_section(
            'gazzit_simplepopup_settings',
            [
                'label' => esc_html__( 'Popup style settings', 'gazzit-simple-popup-everywhere' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $document->add_control(
            'gazzit_simplepopup_width',
            [
                'label' => esc_html__( 'Popup width', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 300,
                        'max' => 2000,
                        'step' => 5,
                    ],
                    '%' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'size_units' => ['px', '%'],

                'default' => [
                    'unit' => 'px',
                    'size' => 600,
                ],
                'selectors' => [
                    '{{WRAPPER}} div.elementor-edit-area' => 'width: {{SIZE}}{{UNIT}}',
                ],
            ]
        );
        $document->add_control(
            'gazzit_simplepopup_background',
            [
                'label' => esc_html__( 'Popup background', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} div.elementor-edit-area' => 'background-color: {{VALUE}}',
                ],
            ]
        );
        $document->add_control(
            'gazzit_simplepopup_background_curtain',
            [
                'label' => esc_html__( 'Popup background curtain', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}}' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $document->add_control(
            'gazzit_simplepopup_margin',
            [
                'label' => esc_html__( 'Popup margin', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                'default' => [
                    'top' => 0,
                    'right' => 0,
                    'bottom' => 0,
                    'left' => 0,
                    'unit' => '%',
                    'isLinked' => true,
                ],
                'selectors' => [
                    '{{WRAPPER}} div.elementor-edit-area' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $document->add_control(
            'gazzit_simplepopup_padding',
            [
                'label' => esc_html__( 'Popup padding', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                'default' => [
                    'top' => 0,
                    'right' => 0,
                    'bottom' => 0,
                    'left' => 0,
                    'unit' => '%',
                    'isLinked' => true,
                ],

                'selectors' => [
                    '{{WRAPPER}} div.elementor-edit-area' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $document->end_controls_section();
        $document->remove_control('template');
    }


    public function admin_menu()
    {

        $capability_required = 'manage_options';

        $icon_svg = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSJjdXJyZW50Q29sb3IiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cmVjdCB4PSIyIiB5PSI1IiB3aWR0aD0iMTEiIGhlaWdodD0iOSIgcng9IjEuNSIgLz48bGluZSB4MT0iNSIgeTE9IjgiIHgyPSIxMCIgeTI9IjgiIHN0cm9rZS13aWR0aD0iMS41IiAvPjxsaW5lIHgxPSI1IiB5MT0iMTEiIHgyPSI4IiB5Mj0iMTEiIHN0cm9rZS13aWR0aD0iMS41IiAvPjxwYXRoIGQ9Ik0xNiAzbDEuNSAxLjVNMTcuNSAxNC41TDE2IDE2TTEzIDloMm0tMiA5aDIiIHN0cm9rZS13aWR0aD0iMS41IiAvPjwvc3ZnPg==';

        add_menu_page(__("Simple Popup", 'gazzit-simple-popup-everywhere'), __("Simple Popup", 'gazzit-simple-popup-everywhere'), $capability_required, "gazzit_simplepopup_welcome", array($this, "display_welcome"), $icon_svg);

        $sub_menu_items = $this->get_submenu_items();

        foreach ($sub_menu_items as $menu_item) {
            if ($menu_item['create_submenu']) {
                add_submenu_page('gazzit_simplepopup_welcome', $menu_item['page_title'], $menu_item['menu_title'], $capability_required, $menu_item['menu_slug'], $menu_item['function']);
            }
        }

        //add_submenu_page('gazzit_simplepopup_welcome', 'Page Title', 'Menu Title', $capability_required, 'edit-tags.php?taxonomy=gazzit_simplepopup&post_type=your_cpt_name', false);


    }

    function shortcode_taxonomy_columns($original_columns)
    {
        $new_columns['shortcode'] = esc_html__('Shortcode', 'gazzit-simple-popup-everywhere');
        return array_merge($original_columns, $new_columns);
    }

    function shortcode_taxonomy_rows($column_name, $post_id)
    {
        if ('shortcode' === $column_name) {
            echo '<input type="text" readonly="readonly" value="['.esc_attr(GAZZIT_POPUP_SHORTCODE).' id=' . esc_attr($post_id) . ']">';
        }
    }
}