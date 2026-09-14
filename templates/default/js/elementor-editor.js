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
});