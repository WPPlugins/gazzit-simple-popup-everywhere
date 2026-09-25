<?php
namespace gazzit_simplepopup;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Elementor widget that inserts one of our popups wherever it's dropped on a
 * page. It calls PublicClass::show_popup() directly (the same method that
 * powers the [gazzit-simplepopup] shortcode), so asset loading and markup
 * stay in a single place. Renders the real popup - not a placeholder - both
 * on the front end and inside the Elementor editor preview, so it's visible
 * while you work.
 *
 * Two kinds of per-placement override, neither touching the popup's own
 * saved settings:
 * - splash-close/delay/class: resolved server-side in show_popup(), since
 *   they affect behavior/content, not just CSS.
 * - width/background/background-curtain/margin/padding: applied via
 *   Elementor's native 'selectors' mechanism, purely client-side and with
 *   no AJAX round-trip, so dragging e.g. the width slider stays instant.
 */
class PopupWidget extends \Elementor\Widget_Base
{
    public function get_name()
    {
        return 'gazzit_simplepopup_widget';
    }

    public function get_title()
    {
        return esc_html__( 'Simple Popup', 'gazzit-simple-popup-everywhere' );
    }

    public function get_icon()
    {
        return 'eicon-lightbox';
    }

    public function get_categories()
    {
        return [ 'gazzit-simplepopup' ];
    }

    public function get_keywords()
    {
        return [ 'popup', 'modal', 'simple popup', 'lightbox' ];
    }

    /**
     * Hide this widget from the elements panel while editing a popup itself,
     * so a popup can never be nested inside another popup. The widget still
     * renders normally wherever it was already placed on other pages.
     *
     * @return bool
     */
    public function show_in_panel(): bool
    {
        $current_document = \Elementor\Plugin::$instance->documents->get_current();

        if ( $current_document && 'gazzit-simplepopup' === get_post_type( $current_document->get_main_id() ) ) {
            return false;
        }

        return true;
    }

    protected function register_controls()
    {
        $this->start_controls_section(
            'gazzit_simplepopup_widget_content',
            [
                'label' => esc_html__( 'Popup', 'gazzit-simple-popup-everywhere' ),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'popup_id',
            [
                'label' => esc_html__( 'Select popup', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_popup_options(),
                'default' => '',
                'label_block' => true,
                'description' => esc_html__( 'Pick which popup this widget displays here.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_overrides_notice',
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => esc_html__( "The fields below start blank, meaning this placement uses whatever is saved on the popup itself. Fill one in to override it for this placement only - the popup's own settings stay untouched.", 'gazzit-simple-popup-everywhere' ),
                'content_classes' => 'elementor-descriptor',
                'condition' => [ 'popup_id!' => '' ],
            ]
        );

        $this->add_control(
            'popup_splash_close',
            [
                'label' => esc_html__( 'Popup splash close', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    ''  => esc_html__( "— Use the popup's own setting —", 'gazzit-simple-popup-everywhere' ),
                    '1' => esc_html__( 'Yes', 'gazzit-simple-popup-everywhere' ),
                    '0' => esc_html__( 'No', 'gazzit-simple-popup-everywhere' ),
                ],
                'default' => '',
                'condition' => [ 'popup_id!' => '' ],
                'description' => esc_html__( 'If "Yes", clicking the dark overlay behind the popup closes it, for this placement only.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_delay',
            [
                'label' => esc_html__( 'Popup show delay (seconds)', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => esc_html__( "Use the popup's own setting", 'gazzit-simple-popup-everywhere' ),
                'default' => '',
                'condition' => [ 'popup_id!' => '' ],
                'description' => esc_html__( 'Seconds to wait after the page loads before showing the popup here. Leave empty to use the popup\'s own delay.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_class',
            [
                'label' => esc_html__( 'Popup class', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => esc_html__( "Use the popup's own setting", 'gazzit-simple-popup-everywhere' ),
                'default' => '',
                'condition' => [ 'popup_id!' => '' ],
                'description' => esc_html__( 'A custom CSS class to add just for this placement.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Build a ( post_id => post_title ) list of every published popup.
     *
     * @return array
     */
    protected function get_popup_options()
    {
        $options = [
            '' => esc_html__( '— Select a popup —', 'gazzit-simple-popup-everywhere' ),
        ];

        $popups = get_posts( [
            'post_type' => 'gazzit-simplepopup',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ] );

        foreach ( $popups as $popup ) {
            $options[ $popup->ID ] = $popup->post_title !== '' ? $popup->post_title : sprintf(
            /* translators: %d: popup ID */
                __( 'Popup #%d', 'gazzit-simple-popup-everywhere' ),
                $popup->ID
            );
        }

        return $options;
    }

    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $popup_id = isset( $settings['popup_id'] ) ? absint( $settings['popup_id'] ) : 0;
        $is_edit_mode = gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->editor->is_edit_mode();

        if ( ! $popup_id ) {
            if ( $is_edit_mode ) {
                echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Please select a popup to display.', 'gazzit-simple-popup-everywhere' ) . '</div>';
            }
            return;
        }

        // On the real front end, only show this widget's popup when the
        // current request is actually viewing a single post/page directly -
        // not when it's rendered as part of a multi-post loop (e.g. this
        // widget sits inside one specific post's own content, and the blog
        // listing page loops through several posts to show previews, which
        // would otherwise fire this widget once per post shown there - the
        // same issue the [gazzit-simplepopup] shortcode has via
        // show_popup_shortcode()). Skipped entirely while actively editing
        // in Elementor so the widget still previews normally no matter what
        // you're editing.
        if ( ! $is_edit_mode && ! is_singular() ) {
            return;
        }

        // Call the existing rendering logic directly via the single
        // PublicClass instance created at plugin bootstrap, rather than
        // building a shortcode string (fragile if the class override
        // contains quotes) or creating a second PublicClass instance
        // (which would re-register every one of its hooks a second time).
        $public_class = PublicClass::get_instance();
        if ( ! $public_class ) {
            return;
        }

        // The actual popup markup + its own JS is rendered here for real
        // (rather than a static placeholder), in both the front end and the
        // Elementor editor preview. That's what makes it "appear" while
        // editing: the popup's own show/hide script runs inside the editor
        // iframe exactly like it would on the live page.
        // Note: width/background/background_curtain/margin/padding are NOT
        // passed here - those 5 controls apply via their own 'selectors'
        // (see register_controls()) directly in the browser, not through
        // this PHP render.
        echo $public_class->show_popup( [
            'id'                  => $popup_id,
            'delay'               => isset( $settings['popup_delay'] ) ? $settings['popup_delay'] : '',
            'splash_close'        => isset( $settings['popup_splash_close'] ) ? $settings['popup_splash_close'] : '',
            'class'               => isset( $settings['popup_class'] ) ? $settings['popup_class'] : '',
        ] );
    }
}