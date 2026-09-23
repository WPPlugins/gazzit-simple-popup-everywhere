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

        $this->start_controls_section(
            'gazzit_simplepopup_widget_style',
            [
                'label' => esc_html__( 'Popup visual settings', 'gazzit-simple-popup-everywhere' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [ 'popup_id!' => '' ],
            ]
        );

        $this->add_control(
            'popup_style_overrides_notice',
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => esc_html__( "Leave a field at its default/empty state to use the popup's own visual settings; set it to override just this placement. These apply instantly as you edit, with no delay.", 'gazzit-simple-popup-everywhere' ),
                'content_classes' => 'elementor-descriptor',
            ]
        );

        // Unlike splash-close/delay/class above, these five are applied via
        // Elementor's native 'selectors' mechanism (the same one virtually
        // every built-in Elementor style control uses) instead of our own
        // PHP override pipeline. That means the browser updates them
        // instantly as you drag/type, with no AJAX round-trip to the server -
        // dragging the width slider used to re-render the whole widget on
        // every step, which is what was causing the lag. Elementor also
        // already skips emitting a CSS rule when a field is left empty, which
        // gives us the same "blank = inherit the popup's own setting" result
        // for free.
        $this->add_control(
            'popup_width',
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
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .gazzit_simplepopup .popup' => 'width: {{SIZE}}{{UNIT}};',
                ],
                'description' => esc_html__( 'Overrides how wide the popup box appears, just for this placement.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_background',
            [
                'label' => esc_html__( 'Popup background', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .gazzit_simplepopup .popup' => 'background-color: {{VALUE}};',
                ],
                'description' => esc_html__( 'Overrides the background color of the popup box itself.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_background_curtain',
            [
                'label' => esc_html__( 'Popup background curtain', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .gazzit_simplepopup .splash' => 'background-color: {{VALUE}};',
                ],
                'description' => esc_html__( 'Overrides the dark overlay color behind the popup. Use the opacity slider in the color picker for a semi-transparent curtain.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_margin',
            [
                'label' => esc_html__( 'Popup margin', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                'selectors' => [
                    '{{WRAPPER}} .gazzit_simplepopup .popup' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'description' => esc_html__( 'Overrides the space around the outside of the popup box.', 'gazzit-simple-popup-everywhere' ),
            ]
        );

        $this->add_control(
            'popup_padding',
            [
                'label' => esc_html__( 'Popup padding', 'gazzit-simple-popup-everywhere' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
                'selectors' => [
                    '{{WRAPPER}} .gazzit_simplepopup .popup' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'description' => esc_html__( 'Overrides the space between the popup box\'s edge and its content.', 'gazzit-simple-popup-everywhere' ),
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

        if ( ! $popup_id ) {
            $is_edit_mode = gazzit_simplepopupIsElementorActive() && \Elementor\Plugin::$instance->editor->is_edit_mode();
            if ( $is_edit_mode ) {
                echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Please select a popup to display.', 'gazzit-simple-popup-everywhere' ) . '</div>';
            }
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