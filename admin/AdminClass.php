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

        wp_enqueue_style( 'wp-color-picker' );

        // plugins_url() already applies dirname() internally to its second
        // argument, so __FILE__ (not dirname(__FILE__)) is what correctly
        // resolves to this file's own "admin/" folder.
        wp_enqueue_style( 'gazzit_simplepopup_admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), GAZZIT_POPUP_VERSION );
        wp_enqueue_script( 'gazzit_simplepopup_admin', plugins_url( 'assets/js/admin.js', __FILE__ ), array( 'wp-color-picker' ), GAZZIT_POPUP_VERSION, true );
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

    /**
     * Sanitize a color value that may be a plain hex color OR an
     * rgb()/rgba() string. sanitize_hex_color() alone only accepts hex and
     * silently returns '' for anything else - but Elementor's COLOR control
     * has an opacity/alpha picker enabled by default, so it commonly hands
     * back "rgba(0,0,0,0.5)" rather than a hex value. Using only
     * sanitize_hex_color() here would quietly drop every semi-transparent
     * color a user picks.
     *
     * @param string $value
     * @return string
     */
    private function sanitize_css_color( $value ) {
        $value = trim( (string) $value );
        if ( '' === $value ) {
            return '';
        }
        // Standard 3/6-digit hex - the common, already-well-tested case.
        $hex = sanitize_hex_color( $value );
        if ( $hex ) {
            return $hex;
        }
        // 4-digit (#rgba) or 8-digit (#rrggbbaa) hex-with-alpha - another
        // format Elementor's alpha-enabled color picker can output, which
        // sanitize_hex_color() above doesn't recognize at all (WP core only
        // accepts plain 3/6-digit hex, no alpha digits).
        if ( preg_match( '/^#(?:[0-9a-fA-F]{4}|[0-9a-fA-F]{8})$/', $value ) ) {
            return $value;
        }
        if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)$/i', $value ) ) {
            return $value;
        }
        return '';
    }

    /**
     * Resolve an Elementor Global Color reference to its actual color
     * value. When a COLOR control is set to one of the site's Global
     * Colors (the little globe icon in the color picker) instead of a
     * literal color, Elementor doesn't store a value under the control's
     * own key at all - it stores a reference like
     * "globals/colors?id=secondary" under a separate '__globals__' key,
     * and the literal color lives in the active Kit's global color
     * palette. This looks that up so we can still mirror an actual usable
     * color value into our own (non-Elementor-aware) post meta.
     *
     * @param string $globals_ref e.g. "globals/colors?id=secondary"
     * @return string The resolved color, or '' if it couldn't be resolved.
     */
    private function resolve_elementor_global_color( $globals_ref ) {
        if ( ! is_string( $globals_ref ) || '' === $globals_ref || ! gazzit_simplepopupIsElementorActive() ) {
            return '';
        }

        $query = wp_parse_url( $globals_ref, PHP_URL_QUERY );
        if ( ! $query ) {
            return '';
        }
        parse_str( $query, $params );
        $id = isset( $params['id'] ) ? $params['id'] : '';
        if ( '' === $id ) {
            return '';
        }

        if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->kits_manager ) ) {
            return '';
        }

        $kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
        if ( ! $kit ) {
            return '';
        }

        foreach ( array( 'system_colors', 'custom_colors' ) as $group ) {
            $colors = $kit->get_settings( $group );
            if ( ! is_array( $colors ) ) {
                continue;
            }
            foreach ( $colors as $color_item ) {
                if ( isset( $color_item['_id'], $color_item['color'] ) && $color_item['_id'] === $id ) {
                    return $color_item['color'];
                }
            }
        }

        return '';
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

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-close-text-color">
                    <?php esc_html_e( 'Close button text color', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Applies to the close button label, and to the icon if "Icon" is selected above.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_text_color = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_text_color', true ); ?>
                <input type="text" class="gazzit-simplepopup-color-field" name="settings-gazzit-simplepopup-close-text-color" id="settings-gazzit-simplepopup-close-text-color"
                       value="<?php echo esc_attr( $close_text_color ); ?>" data-default-color="#000000"/>
                <p class="description"><?php esc_html_e( 'Default: black.', 'gazzit-simple-popup-everywhere' ); ?></p>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-close-bg-color">
                    <?php esc_html_e( 'Close button background color', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Background of the close button. Applies whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_bg_color = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_bg_color', true ); ?>
                <input type="text" class="gazzit-simplepopup-color-field" name="settings-gazzit-simplepopup-close-bg-color" id="settings-gazzit-simplepopup-close-bg-color"
                       value="<?php echo esc_attr( $close_bg_color ); ?>" data-default-color=""/>
                <p class="description"><?php esc_html_e( 'Default: transparent.', 'gazzit-simple-popup-everywhere' ); ?></p>
            </div>

            <div class="gazzit-simplepopup-field">
                <label for="settings-gazzit-simplepopup-close-border-radius">
                    <?php esc_html_e( 'Close button border radius', 'gazzit-simple-popup-everywhere' ); ?>
                    <?php $this->tooltip( __( 'Corner rounding of the close button, in pixels. Applies whether it shows text or an icon.', 'gazzit-simple-popup-everywhere' ) ); ?>
                </label>
                <?php $close_border_radius = get_post_meta( $post->ID, 'settings_gazzit_simplepopup_close_border_radius', true ); ?>
                <input type="number" min="0" max="50" step="1" name="settings-gazzit-simplepopup-close-border-radius" id="settings-gazzit-simplepopup-close-border-radius"
                       value="<?php echo esc_attr( $close_border_radius ); ?>" placeholder="5"/>
                <p class="description"><?php esc_html_e( 'Default: 5px.', 'gazzit-simple-popup-everywhere' ); ?></p>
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

        // Read directly from the raw post meta rather than through
        // \Elementor\Core\Settings\Manager's page-settings model. That
        // model can be instantiated earlier in the same request (e.g.
        // while register_document_controls() reads current values for
        // control defaults) and caches whatever it read at that point -
        // if this save hook then asks the SAME cached model instance for
        // settings, it can hand back that stale pre-save snapshot even
        // though the real save to the database has already finished.
        // Reading the meta key directly sidesteps that entirely.
        $page_settings = get_post_meta( $post_id, '_elementor_page_settings', true );
        if ( ! is_array( $page_settings ) ) {
            $page_settings = array();
        }

        $position           = array_key_exists( 'gazzit_simplepopup_position', $page_settings ) ? $page_settings['gazzit_simplepopup_position'] : null;
        $show_frequency     = array_key_exists( 'gazzit_simplepopup_show_frequency', $page_settings ) ? $page_settings['gazzit_simplepopup_show_frequency'] : null;
        $show_once_duration = array_key_exists( 'gazzit_simplepopup_show_once_duration', $page_settings ) ? $page_settings['gazzit_simplepopup_show_once_duration'] : null;
        $splash_close       = array_key_exists( 'gazzit_simplepopup_splash_close', $page_settings ) ? $page_settings['gazzit_simplepopup_splash_close'] : null;
        $delay              = array_key_exists( 'gazzit_simplepopup_delay', $page_settings ) ? $page_settings['gazzit_simplepopup_delay'] : null;
        $class              = array_key_exists( 'gazzit_simplepopup_class', $page_settings ) ? $page_settings['gazzit_simplepopup_class'] : null;
        $close_type         = array_key_exists( 'gazzit_simplepopup_close_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_type'] : null;
        $close_text         = array_key_exists( 'gazzit_simplepopup_close_text', $page_settings ) ? $page_settings['gazzit_simplepopup_close_text'] : null;
        $close_icon         = array_key_exists( 'gazzit_simplepopup_close_icon', $page_settings ) ? $page_settings['gazzit_simplepopup_close_icon'] : null;
        $close_border_radius_raw = array_key_exists( 'gazzit_simplepopup_close_border_radius', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_radius'] : null;
        $close_hover_border_radius_raw = array_key_exists( 'gazzit_simplepopup_close_hover_border_radius', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_radius'] : null;
        $close_border_type = array_key_exists( 'gazzit_simplepopup_close_border_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_type'] : null;
        $close_border_width_raw = array_key_exists( 'gazzit_simplepopup_close_border_width', $page_settings ) ? $page_settings['gazzit_simplepopup_close_border_width'] : null;
        $close_hover_border_type = array_key_exists( 'gazzit_simplepopup_close_hover_border_type', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_type'] : null;
        $close_hover_border_width_raw = array_key_exists( 'gazzit_simplepopup_close_hover_border_width', $page_settings ) ? $page_settings['gazzit_simplepopup_close_hover_border_width'] : null;
        $close_position     = array_key_exists( 'gazzit_simplepopup_close_position', $page_settings ) ? $page_settings['gazzit_simplepopup_close_position'] : null;
        $close_offset_v_raw = array_key_exists( 'gazzit_simplepopup_close_offset_vertical', $page_settings ) ? $page_settings['gazzit_simplepopup_close_offset_vertical'] : null;
        $close_offset_h_raw = array_key_exists( 'gazzit_simplepopup_close_offset_horizontal', $page_settings ) ? $page_settings['gazzit_simplepopup_close_offset_horizontal'] : null;
        $close_font_size_raw = array_key_exists( 'gazzit_simplepopup_close_font_size', $page_settings ) ? $page_settings['gazzit_simplepopup_close_font_size'] : null;

        // A COLOR control set to one of the site's Global Colors (the globe
        // icon in the picker) doesn't get a literal value under its own key
        // at all - Elementor stores a reference like
        // "globals/colors?id=secondary" under a separate '__globals__' key
        // instead. Prefer a literal value if present; otherwise resolve the
        // Global Color reference via the active Kit; otherwise leave it
        // null (untouched), same as any other field with nothing to sync.
        $gazzit_simplepopup_globals = isset( $page_settings['__globals__'] ) && is_array( $page_settings['__globals__'] ) ? $page_settings['__globals__'] : array();

        $close_text_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_text_color', $page_settings ) ) {
            $close_text_color = $page_settings['gazzit_simplepopup_close_text_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_text_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_text_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_text_color = $gazzit_simplepopup_resolved;
            }
        }

        $close_bg_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_bg_color', $page_settings ) ) {
            $close_bg_color = $page_settings['gazzit_simplepopup_close_bg_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_bg_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_bg_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_bg_color = $gazzit_simplepopup_resolved;
            }
        }

        $close_hover_text_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_hover_text_color', $page_settings ) ) {
            $close_hover_text_color = $page_settings['gazzit_simplepopup_close_hover_text_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_text_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_text_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_hover_text_color = $gazzit_simplepopup_resolved;
            }
        }

        $close_hover_bg_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_hover_bg_color', $page_settings ) ) {
            $close_hover_bg_color = $page_settings['gazzit_simplepopup_close_hover_bg_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_bg_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_bg_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_hover_bg_color = $gazzit_simplepopup_resolved;
            }
        }

        $close_border_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_border_color', $page_settings ) ) {
            $close_border_color = $page_settings['gazzit_simplepopup_close_border_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_border_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_border_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_border_color = $gazzit_simplepopup_resolved;
            }
        }

        $close_hover_border_color = null;
        if ( array_key_exists( 'gazzit_simplepopup_close_hover_border_color', $page_settings ) ) {
            $close_hover_border_color = $page_settings['gazzit_simplepopup_close_hover_border_color'];
        } elseif ( ! empty( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_border_color'] ) ) {
            $gazzit_simplepopup_resolved = $this->resolve_elementor_global_color( $gazzit_simplepopup_globals['gazzit_simplepopup_close_hover_border_color'] );
            if ( '' !== $gazzit_simplepopup_resolved ) {
                $close_hover_border_color = $gazzit_simplepopup_resolved;
            }
        }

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
        if ( null !== $close_text_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_text_color', $this->sanitize_css_color( $close_text_color ) );
        }
        if ( null !== $close_bg_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_bg_color', $this->sanitize_css_color( $close_bg_color ) );
        }
        if ( null !== $close_hover_text_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_text_color', $this->sanitize_css_color( $close_hover_text_color ) );
        }
        if ( null !== $close_hover_bg_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_bg_color', $this->sanitize_css_color( $close_hover_bg_color ) );
        }
        if ( null !== $close_border_radius_raw ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_radius', gazzit_simplepopupDimensionsToCss( $close_border_radius_raw ) );
        }
        if ( null !== $close_hover_border_radius_raw ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_radius', gazzit_simplepopupDimensionsToCss( $close_hover_border_radius_raw ) );
        }
        if ( null !== $close_border_type && in_array( $close_border_type, array( '', 'solid', 'double', 'dotted', 'dashed', 'groove' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_type', sanitize_key( $close_border_type ) );
        }
        if ( null !== $close_border_width_raw ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_width', gazzit_simplepopupDimensionsToCss( $close_border_width_raw ) );
        }
        if ( null !== $close_border_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_border_color', $this->sanitize_css_color( $close_border_color ) );
        }
        if ( null !== $close_hover_border_type && in_array( $close_hover_border_type, array( '', 'solid', 'double', 'dotted', 'dashed', 'groove' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_type', sanitize_key( $close_hover_border_type ) );
        }
        if ( null !== $close_hover_border_width_raw ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_width', gazzit_simplepopupDimensionsToCss( $close_hover_border_width_raw ) );
        }
        if ( null !== $close_hover_border_color ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_hover_border_color', $this->sanitize_css_color( $close_hover_border_color ) );
        }
        if ( null !== $close_position && in_array( $close_position, array( 'left', 'right' ), true ) ) {
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_position', sanitize_key( $close_position ) );
        }
        if ( null !== $close_offset_v_raw ) {
            $gazzit_simplepopup_offset_v = ( is_array( $close_offset_v_raw ) && isset( $close_offset_v_raw['size'] ) && '' !== $close_offset_v_raw['size'] ) ? absint( $close_offset_v_raw['size'] ) : '';
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_offset_vertical', $gazzit_simplepopup_offset_v );
        }
        if ( null !== $close_offset_h_raw ) {
            $gazzit_simplepopup_offset_h = ( is_array( $close_offset_h_raw ) && isset( $close_offset_h_raw['size'] ) && '' !== $close_offset_h_raw['size'] ) ? absint( $close_offset_h_raw['size'] ) : '';
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_offset_horizontal', $gazzit_simplepopup_offset_h );
        }
        if ( null !== $close_font_size_raw ) {
            $gazzit_simplepopup_font_size = ( is_array( $close_font_size_raw ) && isset( $close_font_size_raw['size'] ) && '' !== $close_font_size_raw['size'] ) ? absint( $close_font_size_raw['size'] ) : '';
            $this->saveMetaDB( $post_id, 'settings_gazzit_simplepopup_close_font_size', $gazzit_simplepopup_font_size );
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
        $close_text_color = $this->sanitize_css_color(wp_unslash(isset($_POST['settings-gazzit-simplepopup-close-text-color']) ? $_POST['settings-gazzit-simplepopup-close-text-color'] : ''));
        $close_text_color = $close_text_color ? $close_text_color : '';
        $close_bg_color = $this->sanitize_css_color(wp_unslash(isset($_POST['settings-gazzit-simplepopup-close-bg-color']) ? $_POST['settings-gazzit-simplepopup-close-bg-color'] : ''));
        $close_bg_color = $close_bg_color ? $close_bg_color : '';
        $close_border_radius_number = wp_unslash( isset( $_POST['settings-gazzit-simplepopup-close-border-radius'] ) ? $_POST['settings-gazzit-simplepopup-close-border-radius'] : '' );
        $close_border_radius_number = ( '' !== $close_border_radius_number && is_numeric( $close_border_radius_number ) ) ? min( 50, max( 0, absint( $close_border_radius_number ) ) ) : '';
        // Stored as a CSS shorthand string (e.g. "5px 5px 5px 5px"), same
        // format Elementor's own 4-corner DIMENSIONS control produces, so
        // popup_tpl.php only ever has one shape to deal with regardless of
        // which editor last saved it.
        $close_border_radius = ( '' !== $close_border_radius_number )
                ? "{$close_border_radius_number}px {$close_border_radius_number}px {$close_border_radius_number}px {$close_border_radius_number}px"
                : '';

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
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_text_color', $close_text_color);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_bg_color', $close_bg_color);
        $this->saveMetaFromPost($post_id, 'settings_gazzit_simplepopup_close_border_radius', $close_border_radius);

        // Also mirror these values directly into Elementor's OWN settings
        // storage (_elementor_page_settings), not just our own meta keys.
        // Without this, a popup that was only ever configured via this
        // classic metabox would show blank fields the first time someone
        // opens it in Elementor - our document controls no longer read
        // post meta for their 'default' (that dynamic-default approach is
        // exactly what caused values to silently fail to save on a second
        // in-session edit - see register_document_controls()), so without
        // an explicit entry here, Elementor has genuinely nothing to show.
        // Writing it directly here keeps both editors showing the same
        // values from the very first time either one is opened.
        if ( gazzit_simplepopupIsElementorActive() ) {
            $elementor_page_settings = get_post_meta( $post_id, '_elementor_page_settings', true );
            if ( ! is_array( $elementor_page_settings ) ) {
                $elementor_page_settings = array();
            }

            $elementor_page_settings['gazzit_simplepopup_position']           = $position;
            $elementor_page_settings['gazzit_simplepopup_show_frequency']     = $show_frequency;
            $elementor_page_settings['gazzit_simplepopup_show_once_duration'] = $show_once_duration;
            $elementor_page_settings['gazzit_simplepopup_splash_close']       = (string) $splash_close;
            $elementor_page_settings['gazzit_simplepopup_delay']              = $delay;
            $elementor_page_settings['gazzit_simplepopup_class']              = $class;
            $elementor_page_settings['gazzit_simplepopup_close_type']         = $close_type;
            $elementor_page_settings['gazzit_simplepopup_close_text']         = $close_text;
            $elementor_page_settings['gazzit_simplepopup_close_icon']         = $close_icon;
            $elementor_page_settings['gazzit_simplepopup_close_text_color']   = $close_text_color;
            $elementor_page_settings['gazzit_simplepopup_close_bg_color']     = $close_bg_color;
            // Elementor's DIMENSIONS control expects an array shape (one
            // value per corner) rather than the single shorthand string our
            // own meta uses - apply the same number to all four corners.
            $elementor_page_settings['gazzit_simplepopup_close_border_radius'] = ( '' !== $close_border_radius_number ) ? array(
                    'unit' => 'px',
                    'top' => $close_border_radius_number,
                    'right' => $close_border_radius_number,
                    'bottom' => $close_border_radius_number,
                    'left' => $close_border_radius_number,
                    'isLinked' => true,
            ) : '';

            update_post_meta( $post_id, '_elementor_page_settings', $elementor_page_settings );
        }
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
                'gazzit_simplepopup_general_settings',
                [
                        'label' => esc_html__( 'Popup settings', 'gazzit-simple-popup-everywhere' ),
                        'tab' => \Elementor\Controls_Manager::TAB_SETTINGS,
                ]
        );

        // Behavior settings shared with the classic (Gutenberg) metabox.
        //
        // IMPORTANT: these defaults are intentionally FIXED, not read from
        // post meta. Elementor's editor caches "what counts as the default"
        // in the browser once, when the panel first loads, and on every
        // save it omits sending a value that matches that cached default
        // (an optimization - no need to explicitly store what's already
        // the default). If the default were computed from post meta (as it
        // used to be here), it would shift on every save - so a value that
        // legitimately differed from last session's default could exactly
        // match THIS session's (now-different) default and silently never
        // get sent to the server at all, even though the user explicitly
        // picked it. Concretely: set to "once", save (fine, since it
        // differs from the original default) -> our sync hook writes
        // "once" into post meta -> without reloading, set back to
        // "always" -> but by now the *server* computes default="once"
        // (from that very meta write), while the *browser* is still using
        // its original page-load default="always" - so "always" LOOKS
        // like "back to default" to the browser and never gets sent,
        // leaving the stale "once" in place. A fixed default never moves,
        // so client and server always agree on the same baseline for the
        // whole session and no legitimately-picked value is ever mistaken
        // for "unchanged from default".
        //
        // The classic metabox's save handler mirrors these values directly
        // into _elementor_page_settings (see settings_save_post_class_meta()),
        // so a popup configured there shows correctly here too, on first
        // open - without needing to lean on the control's own 'default' for
        // that, which is what caused the original bug.
        $document->add_control(
                'gazzit_simplepopup_class',
                [
                        'label' => esc_html__( 'Popup class', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::TEXT,
                        'default' => '',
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
                        'default' => '',
                        'description' => esc_html__( '"Default" only shows this popup where you place it (shortcode or widget). "Through website" makes it appear automatically on every page.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_show_frequency',
                [
                        'label' => esc_html__( 'Show popup', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                    // 'once' listed first so it shows as the visually-selected
                    // option when untouched (default stays '' - see the note
                    // above).
                        'options' => [
                                'once'   => esc_html__( 'Once per visitor', 'gazzit-simple-popup-everywhere' ),
                                'always' => esc_html__( 'Every time (on every page load)', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'description' => esc_html__( "\"Once per visitor\" uses the visitor's browser storage to remember they've already seen it.", 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_show_once_duration',
                [
                        'label' => esc_html__( 'Remember for', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                    // 'month' listed first for the same reason as above.
                        'options' => [
                                'month'   => esc_html__( 'A month', 'gazzit-simple-popup-everywhere' ),
                                'day'     => esc_html__( 'A day', 'gazzit-simple-popup-everywhere' ),
                                'week'    => esc_html__( 'A week', 'gazzit-simple-popup-everywhere' ),
                                'year'    => esc_html__( 'A year', 'gazzit-simple-popup-everywhere' ),
                                'forever' => esc_html__( 'Forever', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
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
                        'default' => '',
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
                    // NUMBER controls have no options list to reorder (unlike
                    // the SELECT fields above), so this is a real default value,
                    // not a safe sentinel. Setting delay to exactly 3 twice in a
                    // row without reloading the editor could theoretically hit
                    // the same "matches default, Elementor won't resend it"
                    // omission bug described above - narrow and unlikely, but
                    // real. Flag if this is ever hit in practice.
                        'default' => 3,
                        'description' => esc_html__( 'Seconds to wait after the page loads before showing the popup. 0 shows it immediately.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_type',
                [
                        'label' => esc_html__( 'Close button', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                    // 'icon' listed first for the same reason as show_frequency above.
                        'options' => [
                                'icon' => esc_html__( 'Icon', 'gazzit-simple-popup-everywhere' ),
                                'text' => esc_html__( 'Text', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'description' => esc_html__( 'Choose whether the close button shows text or an icon.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_text',
                [
                        'label' => esc_html__( 'Close button text', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::TEXT,
                        'placeholder' => esc_html__( 'Close', 'gazzit-simple-popup-everywhere' ),
                        'default' => '',
                        'condition' => [ 'gazzit_simplepopup_close_type' => 'text' ],
                        'description' => esc_html__( 'Custom text for the close button. Leave empty to use "Close".', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        // Build the icon options with 'circle-x' (X in circle) moved to the
        // front, so it's the visually-selected option by default - same
        // first-option trick as the other SELECT fields above.
        $gazzit_simplepopup_close_icon_options = [];
        $gazzit_simplepopup_all_close_icons = gazzit_simplepopupGetCloseIcons();
        if ( isset( $gazzit_simplepopup_all_close_icons['circle-x'] ) ) {
            $gazzit_simplepopup_close_icon_options['circle-x'] = $gazzit_simplepopup_all_close_icons['circle-x']['label'];
        }
        foreach ( $gazzit_simplepopup_all_close_icons as $gazzit_simplepopup_icon_slug => $gazzit_simplepopup_icon ) {
            if ( 'circle-x' === $gazzit_simplepopup_icon_slug ) {
                continue;
            }
            $gazzit_simplepopup_close_icon_options[ $gazzit_simplepopup_icon_slug ] = $gazzit_simplepopup_icon['label'];
        }

        $document->add_control(
                'gazzit_simplepopup_close_icon',
                [
                        'label' => esc_html__( 'Close button icon', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => $gazzit_simplepopup_close_icon_options,
                        'default' => '',
                        'condition' => [ 'gazzit_simplepopup_close_type' => 'icon' ],
                        'description' => esc_html__( 'Pick one of the built-in icons for the close button.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->end_controls_section();

        // Visual settings (width/background/margin/padding) below.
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

        $document->add_control(
                'gazzit_simplepopup_border_type',
                [
                        'label' => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                    // 'none' is a real, distinct option value (not the empty
                    // string) so explicitly choosing it is never mistaken for
                    // "field untouched" - see the note on the behavior controls
                    // above about why a value matching the control's own fixed
                    // default can silently fail to save.
                        'options' => [
                                'none'   => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
                                'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
                                'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
                                'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
                                'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
                                'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} div.elementor-edit-area' => 'border-style: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Border style around the popup box. Leave unset to keep the plugin\'s own default border.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_border_width',
                [
                        'label' => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', 'em', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} div.elementor-edit-area' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_border_type' => [ 'solid', 'double', 'dotted', 'dashed', 'groove' ] ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_border_color',
                [
                        'label' => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} div.elementor-edit-area' => 'border-color: {{VALUE}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_border_type' => [ 'solid', 'double', 'dotted', 'dashed', 'groove' ] ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_border_radius',
                [
                        'label' => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} div.elementor-edit-area' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Corner rounding of the popup box itself.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->end_controls_section();

        // Close button appearance (position, offset, colors, border radius
        // for Normal and Hover) lives under the Style tab - it's presentation,
        // not content/behavior, so it belongs alongside the other visual
        // controls rather than in the General section above.
        $document->start_controls_section(
                'gazzit_simplepopup_close_button_style',
                [
                        'label' => esc_html__( 'Close button style', 'gazzit-simple-popup-everywhere' ),
                        'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_position',
                [
                        'label' => esc_html__( 'Close button position', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                'right' => esc_html__( 'Right', 'gazzit-simple-popup-everywhere' ),
                                'left'  => esc_html__( 'Left', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'description' => esc_html__( 'Which side of the popup the close button sits on. Default: right.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_offset_vertical',
                [
                        'label' => esc_html__( 'Vertical offset', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => [ 'px' ],
                        'range' => [ 'px' => [ 'min' => 0, 'max' => 100, 'step' => 1 ] ],
                        'default' => [ 'unit' => 'px', 'size' => 10 ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'top: {{SIZE}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Distance from the top edge. Default: 10px.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_offset_horizontal',
                [
                        'label' => esc_html__( 'Horizontal offset', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => [ 'px' ],
                        'range' => [ 'px' => [ 'min' => 0, 'max' => 100, 'step' => 1 ] ],
                        'default' => [ 'unit' => 'px', 'size' => 10 ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => '--gsp-close-h: {{SIZE}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Distance from the left/right edge (whichever side is chosen above). Default: 10px.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_font_size',
                [
                        'label' => esc_html__( 'Font size', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => [ 'px' ],
                        'range' => [ 'px' => [ 'min' => 8, 'max' => 40, 'step' => 1 ] ],
                        'default' => [ 'unit' => 'px', 'size' => 13 ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'font-size: {{SIZE}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Size of the close button text. Default: 13px.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->start_controls_tabs( 'gazzit_simplepopup_close_style_tabs' );

        $document->start_controls_tab(
                'gazzit_simplepopup_close_style_normal',
                [ 'label' => esc_html__( 'Normal', 'gazzit-simple-popup-everywhere' ) ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_text_color',
                [
                        'label' => esc_html__( 'Text Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'color: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Applies to the label, and to the icon if "Icon" is selected in Popup settings. Default: black.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_bg_color',
                [
                        'label' => esc_html__( 'Background Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'background-color: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Default: transparent.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_border_type',
                [
                        'label' => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                ''       => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
                                'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
                                'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
                                'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
                                'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
                                'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-style: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Default: none.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_border_width',
                [
                        'label' => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', 'em', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_close_border_type!' => '' ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_border_color',
                [
                        'label' => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-color: {{VALUE}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_close_border_type!' => '' ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_border_radius',
                [
                        'label' => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Default: 5px on every corner.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->end_controls_tab();

        $document->start_controls_tab(
                'gazzit_simplepopup_close_style_hover',
                [ 'label' => esc_html__( 'Hover', 'gazzit-simple-popup-everywhere' ) ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_text_color',
                [
                        'label' => esc_html__( 'Text Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'color: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Leave empty to keep the Normal-state color on hover.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_bg_color',
                [
                        'label' => esc_html__( 'Background Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'background-color: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Leave empty to keep the Normal-state background on hover.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_border_type',
                [
                        'label' => esc_html__( 'Border Type', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'options' => [
                                ''       => esc_html__( 'None', 'gazzit-simple-popup-everywhere' ),
                                'solid'  => esc_html__( 'Solid', 'gazzit-simple-popup-everywhere' ),
                                'double' => esc_html__( 'Double', 'gazzit-simple-popup-everywhere' ),
                                'dotted' => esc_html__( 'Dotted', 'gazzit-simple-popup-everywhere' ),
                                'dashed' => esc_html__( 'Dashed', 'gazzit-simple-popup-everywhere' ),
                                'groove' => esc_html__( 'Groove', 'gazzit-simple-popup-everywhere' ),
                        ],
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-style: {{VALUE}};',
                        ],
                        'description' => esc_html__( 'Leave unset to keep the Normal-state border type on hover.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_border_width',
                [
                        'label' => esc_html__( 'Border Width', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', 'em', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_close_hover_border_type!' => '' ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_border_color',
                [
                        'label' => esc_html__( 'Border Color', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'default' => '',
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-color: {{VALUE}};',
                        ],
                        'condition' => [ 'gazzit_simplepopup_close_hover_border_type!' => '' ],
                ]
        );

        $document->add_control(
                'gazzit_simplepopup_close_hover_border_radius',
                [
                        'label' => esc_html__( 'Border Radius', 'gazzit-simple-popup-everywhere' ),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => [ 'px', '%' ],
                        'selectors' => [
                                '{{WRAPPER}} .gazzit-simplepopup-close-preview:hover' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ],
                        'description' => esc_html__( 'Leave empty to keep the Normal-state radius on hover.', 'gazzit-simple-popup-everywhere' ),
                ]
        );

        $document->end_controls_tab();
        $document->end_controls_tabs();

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