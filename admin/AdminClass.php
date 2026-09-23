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
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        add_filter('parent_file', array($this, 'highlightTaxoSubMenu'));

        $this->addMetaBox();
    }

    /**
     * Load admin.css (and admin.js) only on the popup's own edit screen,
     * where the "Simple popup settings" metabox lives.
     *
     * @param string $hook
     */
    public function enqueue_admin_assets( $hook ) {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || 'gazzit-simplepopup' !== $screen->post_type ) {
            return;
        }

        // plugins_url() already applies dirname() internally to its second
        // argument, so __FILE__ (not dirname(__FILE__)) is what correctly
        // resolves to this file's own "admin/" folder.
        wp_enqueue_style( 'gazzit_simplepopup_admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), GAZZIT_POPUP_VERSION );
        wp_enqueue_script( 'gazzit_simplepopup_admin', plugins_url( 'assets/js/admin.js', __FILE__ ), array(), GAZZIT_POPUP_VERSION, true );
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
        add_action('add_meta_boxes', [$this, 'settings_add_post_meta_boxes'], 10, 2);
        add_action('save_post', [$this, 'settings_save_post_class_meta'], 10, 2);
    }

    function settings_add_post_meta_boxes( $post_type = '', $post = null )
    {
        if ( ! $post ) {
            global $post;
        }

        // If this popup was built with Elementor, its settings live in the
        // Elementor document panel instead (see register_document_controls()),
        // so the classic Gutenberg-side metabox is no longer needed here.
        if (
                $post
                && gazzit_simplepopupIsElementorActive()
                && \Elementor\Plugin::$instance->documents->get( $post->ID )
                && \Elementor\Plugin::$instance->documents->get( $post->ID )->is_built_with_elementor()
        ) {
            return;
        }

        add_meta_box(
                'settings-post-class',      // Unique ID
                esc_html__('Simple popup settings', 'gazzit-simple-popup-everywhere'),    // Title
                [$this, 'settings_post_class_meta_box'],   // Callback function
                'gazzit-simplepopup',         // Admin page (or post type)
                'side',         // Context
                'default'         // Priority
        );
    }

    /**
     * Output a small "?" help badge with a CSS-only hover/focus tooltip.
     * Meant to sit right after a field's label text.
     *
     * @param string $text
     */
    private function tooltip( $text ) {
        printf(
                '<span class="gazzit-simplepopup-tooltip" tabindex="0" data-tooltip="%s">?</span>',
                esc_attr( $text )
        );
    }

    function settings_post_class_meta_box($post)
    { ?>

        <?php wp_nonce_field(basename(__FILE__), 'settings_gazzit_simplepopup_class_nonce'); ?>

        <div class="gazzit-simplepopup-metabox">

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-style">
                    <span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
                    <?php esc_html_e( 'Popup style', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Choose a ready-made visual style for this popup, or add your own via your theme.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $style = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_style', true ); ?>
                <select class="widefat" name="settings-gazzit-simplepopup-style" id="settings-gazzit-simplepopup-style">
                    <option value="" <?php selected( $style, '' ); ?>><?php esc_html_e( 'None (plugin default)', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <?php foreach ( gazzit_simplepopupGetStylePresets() as $gazzit_simplepopup_style_slug => $gazzit_simplepopup_style_preset ) : ?>
                        <option value="<?php echo esc_attr( $gazzit_simplepopup_style_slug ); ?>" <?php selected( $style, $gazzit_simplepopup_style_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_style_preset['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    <?php esc_html_e( "Pick a ready-made look, or add your own by placing a CSS file in your active theme's /gazzit-simplepopup/popup-styles/ folder.", 'gazzit-simple-popup-everywhere' ); ?>
                    <br/>
                    <?php
                    echo wp_kses(
                            sprintf(
                            /* translators: %1$s: example filename, %2$s: example CSS selector, both wrapped in <code> */
                                    __( 'The filename becomes the style\'s slug: a file named %1$s must use %2$s as its selector prefix (targeting .popup, .close and/or .splash inside it) - a mismatched prefix is the most common reason a custom style silently does nothing.', 'gazzit-simple-popup-everywhere' ),
                                    '<code>bold-border-black.css</code>',
                                    '<code>.gazzit_simplepopup.popup-style-bold-border-black</code>'
                            ),
                            array( 'code' => array() )
                    );
                    ?>
                </p>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-class">
                    <span class="dashicons dashicons-tag" aria-hidden="true"></span>
                    <?php esc_html_e( 'Popup class', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Add a custom CSS class to target this popup with your own styles.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <input class="widefat" type="text" name="settings-gazzit-simplepopup-class" id="settings-gazzit-simplepopup-class"
                       value="<?php echo esc_attr( get_post_meta( $post->ID, 'settings_gazzit_simplepopup_class', true ) ); ?>"/>
                <p class="description"><?php esc_html_e( 'Optional extra CSS class for custom styling.', 'gazzit-simple-popup-everywhere' ); ?></p>
            </div>

            <hr class="gazzit-simplepopup-divider"/>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-position">
                    <span class="dashicons dashicons-align-center" aria-hidden="true"></span>
                    <?php esc_html_e( 'Popup position', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( '"Default" only shows this popup where you place it (shortcode or widget). "Through website" makes it appear automatically on every page.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $position = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_position', true ) ?>
                <select class="widefat" name="settings-gazzit-simplepopup-position" id="settings-gazzit-simplepopup-position">
                    <option value="default" <?php selected( $position, 'default' ) ?>><?php esc_html_e( 'Default', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="website" <?php selected( $position, 'website' ) ?>><?php esc_html_e( 'Through website', 'gazzit-simple-popup-everywhere' ); ?></option>
                </select>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-show-frequency">
                    <span class="dashicons dashicons-visibility" aria-hidden="true"></span>
                    <?php esc_html_e( 'Show popup', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Control how often this popup is shown to the same visitor.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $show_frequency = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_show_frequency', true ); ?>
                <select class="widefat" name="settings-gazzit-simplepopup-show-frequency" id="settings-gazzit-simplepopup-show-frequency">
                    <option value="always" <?php selected( $show_frequency, 'always' ); ?>><?php esc_html_e( 'Every time (on every page load)', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="once" <?php selected( $show_frequency, 'once' ); ?>><?php esc_html_e( 'Once per visitor', 'gazzit-simple-popup-everywhere' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( "\"Once per visitor\" remembers in the visitor's browser (localStorage) that they've already seen it, so it won't show again on later visits from the same browser. Clearing browser data resets it.", 'gazzit-simple-popup-everywhere' ); ?></p>
            </div>

            <div class="gazzit-simplepopup-field gazzit-simplepopup-once-option" data-show-frequency="once">
                <label for="settings-gazzit-simplepopup-show-once-duration">
                    <span class="dashicons dashicons-backup" aria-hidden="true"></span>
                    <?php esc_html_e( 'Remember for', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'How long "Once per visitor" is remembered before the popup is allowed to show again.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php
                $show_once_duration = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_show_once_duration', true );
                $show_once_duration = $show_once_duration ? $show_once_duration : 'month';
                ?>
                <select class="widefat" name="settings-gazzit-simplepopup-show-once-duration" id="settings-gazzit-simplepopup-show-once-duration">
                    <option value="day" <?php selected( $show_once_duration, 'day' ); ?>><?php esc_html_e( 'A day', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="week" <?php selected( $show_once_duration, 'week' ); ?>><?php esc_html_e( 'A week', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="month" <?php selected( $show_once_duration, 'month' ); ?>><?php esc_html_e( 'A month', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="year" <?php selected( $show_once_duration, 'year' ); ?>><?php esc_html_e( 'A year', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="forever" <?php selected( $show_once_duration, 'forever' ); ?>><?php esc_html_e( 'Forever', 'gazzit-simple-popup-everywhere' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'After this much time passes, the popup will be allowed to show again to the same visitor.', 'gazzit-simple-popup-everywhere' ); ?></p>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-splash-close">
                    <span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
                    <?php esc_html_e( 'Popup splash close', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'If "Yes", clicking the dark overlay behind the popup closes it.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $splash_close = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_splash_close', true ) ?>
                <select class="widefat" name="settings-gazzit-simplepopup-splash-close" id="settings-gazzit-simplepopup-splash-close">
                    <option value="1" <?php selected( $splash_close, '1' ) ?>><?php esc_html_e( 'Yes', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="0" <?php selected( $splash_close, '0' ) ?>><?php esc_html_e( 'No', 'gazzit-simple-popup-everywhere' ); ?></option>
                </select>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-delay">
                    <span class="dashicons dashicons-clock" aria-hidden="true"></span>
                    <?php esc_html_e( 'Popup show delay (seconds)', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Seconds to wait after the page loads before showing the popup. "Default" shows it immediately.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $delay = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_delay', true ) ?>
                <select class="widefat" name="settings-gazzit-simplepopup-delay" id="settings-gazzit-simplepopup-delay">
                    <option value="" <?php selected( $delay, '' ) ?>><?php esc_html_e( 'Default', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <?php for ( $i = 0; $i < 100; $i++ ) { ?>
                        <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $delay, $i ) ?>><?php echo esc_html( $i ); ?></option>
                    <?php } ?>
                </select>
            </div>

            <hr class="gazzit-simplepopup-divider"/>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-close-type">
                    <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                    <?php esc_html_e( 'Close button', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Choose whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_type = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_type', true ); ?>
                <select class="widefat" name="settings-gazzit-simplepopup-close-type" id="settings-gazzit-simplepopup-close-type">
                    <option value="text" <?php selected( $close_type, 'text' ); ?>><?php esc_html_e( 'Text', 'gazzit-simple-popup-everywhere' ); ?></option>
                    <option value="icon" <?php selected( $close_type, 'icon' ); ?>><?php esc_html_e( 'Icon', 'gazzit-simple-popup-everywhere' ); ?></option>
                </select>
            </div>

            <div class="gazzit-simplepopup-field gazzit-simplepopup-close-option" data-close-type="text">
                <label for="settings-gazzit-simplepopup-close-text">
                    <?php esc_html_e( 'Close button text', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Custom text for the close button. Leave empty to use "Close".', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_text = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_text', true ); ?>
                <input class="widefat" type="text" name="settings-gazzit-simplepopup-close-text" id="settings-gazzit-simplepopup-close-text"
                       placeholder="<?php esc_attr_e( 'Close', 'gazzit-simple-popup-everywhere' ); ?>"
                       value="<?php echo esc_attr( $close_text ); ?>"/>
            </div>

            <div class="gazzit-simplepopup-field gazzit-simplepopup-close-option" data-close-type="icon">
                <label for="settings-gazzit-simplepopup-close-icon">
                    <?php esc_html_e( 'Close button icon', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Pick one of the built-in icons for the close button.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_icon = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_icon', true ); ?>
                <select class="widefat" name="settings-gazzit-simplepopup-close-icon" id="settings-gazzit-simplepopup-close-icon">
                    <?php foreach ( gazzit_simplepopupGetCloseIcons() as $gazzit_simplepopup_icon_slug => $gazzit_simplepopup_icon ) : ?>
                        <option value="<?php echo esc_attr( $gazzit_simplepopup_icon_slug ); ?>" <?php selected( $close_icon, $gazzit_simplepopup_icon_slug ); ?>><?php echo esc_html( $gazzit_simplepopup_icon['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>
    <?php }


    function elementor_after_saved_elementor_data( $post_id, $editor_data ) {

        // Only relevant for our popup CPT.
        if ( 'gazzit-simplepopup' !== get_post_type( $post_id ) ) {
            return;
        }

        if ( ! gazzit_simplepopupIsElementorActive() ) {
            return;
        }

        $page_settings_manager = \Elementor\Core\Settings\Manager::get_settings_managers( 'page' );
        $page_settings_model   = $page_settings_manager->get_model( $post_id );

        $position     = $page_settings_model->get_settings( 'gazzit_simplepopup_position' );
        $show_frequency = $page_settings_model->get_settings( 'gazzit_simplepopup_show_frequency' );
        $show_once_duration = $page_settings_model->get_settings( 'gazzit_simplepopup_show_once_duration' );
        $splash_close = $page_settings_model->get_settings( 'gazzit_simplepopup_splash_close' );
        $delay        = $page_settings_model->get_settings( 'gazzit_simplepopup_delay' );
        $class        = $page_settings_model->get_settings( 'gazzit_simplepopup_class' );
        $close_type   = $page_settings_model->get_settings( 'gazzit_simplepopup_close_type' );
        $close_text   = $page_settings_model->get_settings( 'gazzit_simplepopup_close_text' );
        $close_icon   = $page_settings_model->get_settings( 'gazzit_simplepopup_close_icon' );

        // Mirror the Elementor panel values into the same post meta keys used
        // by the classic metabox and read by popup_tpl.php, so both editors
        // stay in sync regardless of which one was used most recently.
        if ( null !== $position ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_position', sanitize_text_field( $position ) );
        }
        if ( null !== $show_frequency && in_array( $show_frequency, array( 'always', 'once' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_show_frequency', sanitize_key( $show_frequency ) );
        }
        if ( null !== $show_once_duration && in_array( $show_once_duration, array( 'day', 'week', 'month', 'year', 'forever' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_show_once_duration', sanitize_key( $show_once_duration ) );
        }
        if ( null !== $splash_close ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_splash_close', absint( $splash_close ) );
        }
        if ( null !== $delay ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_delay', absint( $delay ) );
        }
        if ( null !== $class ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_class', sanitize_html_class( $class ) );
        }
        if ( null !== $close_type && in_array( $close_type, array( 'text', 'icon' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_type', sanitize_key( $close_type ) );
        }
        if ( null !== $close_text ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_text', sanitize_text_field( $close_text ) );
        }
        if ( null !== $close_icon && ( '' === $close_icon || array_key_exists( $close_icon, gazzit_simplepopupGetCloseIcons() ) ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_icon', sanitize_key( $close_icon ) );
        }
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

        $style = sanitize_key(wp_unslash(isset($_POST['settings-gazzit-simplepopup-style']) ? $_POST['settings-gazzit-simplepopup-style'] : ''));
        if ( '' !== $style && ! array_key_exists( $style, gazzit_simplepopupGetStylePresets() ) ) {
            // Not a known preset (bundled or theme-provided) - fall back to "none" rather than saving an invalid slug.
            $style = '';
        }
        $position     = sanitize_text_field(wp_unslash(isset($_POST['settings-gazzit-simplepopup-position']) ? $_POST['settings-gazzit-simplepopup-position'] : ''));
        $delay        = absint(wp_unslash(isset($_POST['settings-gazzit-simplepopup-delay']) ? $_POST['settings-gazzit-simplepopup-delay'] : 0));
        $class        = sanitize_html_class(wp_unslash(isset($_POST['settings-gazzit-simplepopup-class']) ? $_POST['settings-gazzit-simplepopup-class'] : ''));
        $splash_close = absint(wp_unslash(isset($_POST['settings-gazzit-simplepopup-splash-close']) ? $_POST['settings-gazzit-simplepopup-splash-close'] : 0));

        $show_frequency = sanitize_key(wp_unslash(isset($_POST['settings-gazzit-simplepopup-show-frequency']) ? $_POST['settings-gazzit-simplepopup-show-frequency'] : 'always'));
        if ( ! in_array( $show_frequency, array( 'always', 'once' ), true ) ) {
            $show_frequency = 'always';
        }
        $show_once_duration = sanitize_key(wp_unslash(isset($_POST['settings-gazzit-simplepopup-show-once-duration']) ? $_POST['settings-gazzit-simplepopup-show-once-duration'] : 'month'));
        if ( ! in_array( $show_once_duration, array( 'day', 'week', 'month', 'year', 'forever' ), true ) ) {
            $show_once_duration = 'month';
        }

        $close_type = sanitize_key(wp_unslash(isset($_POST['settings-gazzit-simplepopup-close-type']) ? $_POST['settings-gazzit-simplepopup-close-type'] : 'text'));
        if ( ! in_array( $close_type, array( 'text', 'icon' ), true ) ) {
            $close_type = 'text';
        }
        $close_text = sanitize_text_field(wp_unslash(isset($_POST['settings-gazzit-simplepopup-close-text']) ? $_POST['settings-gazzit-simplepopup-close-text'] : ''));
        $close_icon = sanitize_key(wp_unslash(isset($_POST['settings-gazzit-simplepopup-close-icon']) ? $_POST['settings-gazzit-simplepopup-close-icon'] : ''));
        if ( '' !== $close_icon && ! array_key_exists( $close_icon, gazzit_simplepopupGetCloseIcons() ) ) {
            $close_icon = '';
        }

        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_style', $style);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_position', $position);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_delay', $delay);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_class', $class);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_splash_close', $splash_close);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_show_frequency', $show_frequency);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_show_once_duration', $show_once_duration);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_type', $close_type);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_text', $close_text);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_icon', $close_icon);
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
                        'page_title' => __('Add Simple Popup', 'gazzit-simple-popup-everywhere'),
                        'menu_title' => __('Add Simple Popup', 'gazzit-simple-popup-everywhere'),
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
            add_action( 'wp_insert_post', function( $post_id, $post, $update ) {
                if ( $post->post_type === 'gazzit-simplepopup' && ! $update ) {
                    update_post_meta( $post_id, '_wp_page_template', 'elementor_canvas' );
                }
            }, 10, 3 );
        }

    }

    function register_document_controls( $document ) {

        if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase || ! $document::get_property( 'has_elements' ) ) {
            return;
        }

        // These controls are specific to our popup CPT; without this check
        // they would previously show up on every Elementor-editable page/post.
        $popup_id = $document->get_main_id();
        if ( 'gazzit-simplepopup' !== get_post_type( $popup_id ) ) {
            return;
        }

        $document->start_controls_section(
                'gazzit_simplepopup_settings',
                [
                        'label' => esc_html__( 'Popup settings', 'gazzit-simple-popup-everywhere' ),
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
                        'description' => esc_html__( 'Sets how wide the popup box appears.', 'gazzit-simple-popup-everywhere' ),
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
                        'description' => esc_html__( 'Background color of the popup box itself.', 'gazzit-simple-popup-everywhere' ),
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
                        'description' => esc_html__( 'Color of the dark overlay behind the popup. Use the opacity slider in the color picker for a semi-transparent curtain.', 'gazzit-simple-popup-everywhere' ),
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
                        'description' => esc_html__( 'Extra space around the outside of the popup box.', 'gazzit-simple-popup-everywhere' ),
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
                        'description' => esc_html__( 'Space between the popup box\'s edge and its content.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        // Behavior settings shared with the classic (Gutenberg) metabox.
        // Reading the current post meta as the control's default keeps
        // whatever was last set in the other editor visible here too.
        $current_position       = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_position', true );
        $current_show_frequency = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_show_frequency', true );
        $current_show_once_duration = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_show_once_duration', true );
        $current_splash_close = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_splash_close', true );
        $current_delay        = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_delay', true );
        $current_class        = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_class', true );
        $current_close_type   = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_close_type', true );
        $current_close_text   = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_close_text', true );
        $current_close_icon   = get_post_meta( $popup_id, 'settings_gazzit_simplepopup_close_icon', true );

        $document->add_control(
                'gazzit_simplepopup_class',
                [
                        'label' => esc_html__( 'Popup class', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::TEXT,
                        'default' => $current_class ? $current_class : '',
                        'description' => esc_html__( 'Add a custom CSS class to target this popup with your own styles.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_position',
                [
                        'label' => esc_html__( 'Popup position', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                'default' => esc_html__( 'Default', 'gazzit-simple-popup-everywhere' ),
                                'website' => esc_html__( 'Through website', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => $current_position ? $current_position : 'default',
                        'description' => esc_html__( '"Default" only shows this popup where you place it (shortcode or widget). "Through website" makes it appear automatically on every page.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_show_frequency',
                [
                        'label' => esc_html__( 'Show popup', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                'always' => esc_html__( 'Every time (on every page load)', 'gazzit-simple-popup-everywhere' ),
                                'once'   => esc_html__( 'Once per visitor', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => $current_show_frequency ? $current_show_frequency : 'always',
                        'description' => esc_html__( "\"Once per visitor\" uses the visitor's browser storage to remember they've already seen it.", 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_show_once_duration',
                [
                        'label' => esc_html__( 'Remember for', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                'day'     => esc_html__( 'A day', 'gazzit-simple-popup-everywhere' ),
                                'week'    => esc_html__( 'A week', 'gazzit-simple-popup-everywhere' ),
                                'month'   => esc_html__( 'A month', 'gazzit-simple-popup-everywhere' ),
                                'year'    => esc_html__( 'A year', 'gazzit-simple-popup-everywhere' ),
                                'forever' => esc_html__( 'Forever', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => $current_show_once_duration ? $current_show_once_duration : 'month',
                        'condition' => [ 'gazzit_simplepopup_show_frequency' => 'once' ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_splash_close',
                [
                        'label' => esc_html__( 'Popup splash close', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                '1' => esc_html__( 'Yes', 'gazzit-simple-popup-everywhere' ),
                                '0' => esc_html__( 'No', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => ( '' !== $current_splash_close ) ? (string) absint( $current_splash_close ) : '1',
                        'description' => esc_html__( 'If "Yes", clicking the dark overlay behind the popup closes it.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_delay',
                [
                        'label' => esc_html__( 'Popup show delay (seconds)', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::NUMBER,
                        'min' => 0,
                        'max' => 99,
                        'step' => 1,
                        'default' => ( '' !== $current_delay ) ? absint( $current_delay ) : 0,
                        'description' => esc_html__( 'Seconds to wait after the page loads before showing the popup. 0 shows it immediately.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_type',
                [
                        'label' => esc_html__( 'Close button', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                'text' => esc_html__( 'Text', 'gazzit-simple-popup-everywhere' ),
                                'icon' => esc_html__( 'Icon', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => $current_close_type ? $current_close_type : 'text',
                        'description' => esc_html__( 'Choose whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_text',
                [
                        'label' => esc_html__( 'Close button text', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::TEXT,
                        'placeholder' => esc_html__( 'Close', 'gazzit-simple-popup-everywhere' ),
                        'default' => $current_close_text ? $current_close_text : '',
                        'condition' => [ 'gazzit_simplepopup_close_type' => 'text' ],
                        'description' => esc_html__( 'Custom text for the close button. Leave empty to use "Close".', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $gazzit_simplepopup_close_icon_options = [];
        foreach ( gazzit_simplepopupGetCloseIcons() as $gazzit_simplepopup_icon_slug => $gazzit_simplepopup_icon ) {
            $gazzit_simplepopup_close_icon_options[ $gazzit_simplepopup_icon_slug ] = $gazzit_simplepopup_icon['label'];
        }

        $document->add_control(
                'gazzit_simplepopup_close_icon',
                [
                        'label' => esc_html__( 'Close button icon', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => $gazzit_simplepopup_close_icon_options,
                        'default' => $current_close_icon ? $current_close_icon : '',
                        'condition' => [ 'gazzit_simplepopup_close_type' => 'icon' ],
                        'description' => esc_html__( 'Pick one of the built-in icons for the close button.', 'gazzit-simple-popup-everywhere' ),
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