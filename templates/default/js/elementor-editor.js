/**
 * Runs only inside the Elementor EDITOR (parent window, not the preview
 * iframe). Whenever the currently-open settings panel switches to a widget:
 * - if it's our "Simple Popup" widget, force its popup to show inside the
 *   preview iframe (covers the case where it was already closed via its own
 *   close button/splash click while testing, which would otherwise leave it
 *   hidden until some setting was changed);
 * - if it's any OTHER widget, hide any currently-visible popup, so it
 *   doesn't keep covering the canvas while working on something else.
 */
jQuery(window).on('elementor:init', function () {
    if (typeof elementor === 'undefined' || !elementor.hooks) {
        return;
    }

    elementor.hooks.addAction('panel/open_editor/widget', function (panel, model) {
        var previewWindow = elementor.$preview && elementor.$preview[0] ? elementor.$preview[0].contentWindow : null;
        if (!previewWindow) {
            return;
        }

        var widgetType = model ? model.get('widgetType') : null;

        if ('gazzit_simplepopup_widget' !== widgetType) {
            if (typeof previewWindow.gazzitSimplePopupHideAll === 'function') {
                previewWindow.gazzitSimplePopupHideAll();
            }
            return;
        }

        var settings = model.get('settings');
        var popupId = settings ? settings.get('popup_id') : null;

        if (!popupId) {
            return;
        }

        if (typeof previewWindow.gazzitSimplePopupShow !== 'function') {
            // eslint-disable-next-line no-console
            console.warn('gazzit-simplepopup: gazzitSimplePopupShow() not reachable yet.');
            return;
        }

        previewWindow.gazzitSimplePopupShow(popupId);
    });

    // While editing a popup's OWN document (not through the widget), keep
    // the injected close-button preview (see
    // PublicClass::render_close_button_preview()) in sync as the close
    // button's own type/text/icon settings change, with no reload needed.
    // Colors update instantly on their own via each control's 'selectors'
    // (see register_document_controls()) - only content/type switching
    // needs this explicit listener, since a CSS selector can't swap which
    // pre-rendered element is shown.
    elementor.on('document:loaded', function () {
        if (!elementor.settings || !elementor.settings.page || !elementor.settings.page.model) {
            return;
        }

        var model = elementor.settings.page.model;

        var updateClosePreview = function () {
            var previewWindow = elementor.$preview && elementor.$preview[0] ? elementor.$preview[0].contentWindow : null;
            if (!previewWindow || typeof previewWindow.gazzitSimplePopupUpdateClosePreview !== 'function') {
                return;
            }
            previewWindow.gazzitSimplePopupUpdateClosePreview({
                type: model.get('gazzit_simplepopup_close_type'),
                text: model.get('gazzit_simplepopup_close_text'),
                icon: model.get('gazzit_simplepopup_close_icon'),
                position: model.get('gazzit_simplepopup_close_position')
            });
        };

        model.on(
            'change:gazzit_simplepopup_close_type change:gazzit_simplepopup_close_text change:gazzit_simplepopup_close_icon change:gazzit_simplepopup_close_position',
            updateClosePreview
        );

        // Sync once right away too, in case the model's current values
        // differ from whatever PHP rendered as the initial preview state.
        updateClosePreview();
    });

    // Fallback for making "Popup settings" the first, pre-expanded section
    // under the document's Settings tab. The PHP-side 'position' argument
    // on start_controls_section() (see register_document_controls()) is the
    // "correct" documented way to do this, but I can't confirm its exact
    // target id matches this Elementor version without live access - this
    // reorders/expands via the DOM directly as a guaranteed fallback if
    // that doesn't take effect. The selectors below (data-section,
    // .elementor-panel-heading/-content) are my best understanding of
    // Elementor's panel markup, not something I've verified live either -
    // if this silently does nothing, the panel's actual structure differs
    // and needs to be confirmed via DOM inspection.
    elementor.on('panel:init', function () {
        elementor.hooks.addAction('panel/open_editor/document/settings', function () {
            setTimeout(function () {
                var $ourHeading = jQuery('.elementor-panel-heading[data-section="gazzit_simplepopup_general_settings"]');
                if (!$ourHeading.length) {
                    return;
                }
                var $ourContent = $ourHeading.next('.elementor-panel-heading-content, .elementor-panel-content');
                var $container = $ourHeading.parent();

                // Move our heading (and its content block, if it's a
                // separate sibling rather than nested inside the heading)
                // to be first among their siblings.
                $ourHeading.prependTo($container);
                if ($ourContent.length) {
                    $ourContent.insertAfter($ourHeading);
                }

                // Expand it if it isn't already (Elementor toggles an
                // "active"/"opened" class on click; clicking again would
                // close it, so only click when it looks collapsed).
                if (!$ourHeading.hasClass('elementor-active') && !$ourHeading.hasClass('elementor-open')) {
                    $ourHeading.trigger('click');
                }
            }, 50);
        });
    });
});