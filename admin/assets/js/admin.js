/**
 * Created by User2 on 16.12.2020.
 */
(function () {
    /**
     * Wire up a select -> "show only the matching option block" toggle.
     * Safe to call repeatedly - does nothing once a given select has
     * already been bound (marked via a data attribute).
     *
     * @param {string} selectId
     * @param {string} optionSelector
     * @param {string} dataAttr
     * @return {boolean} true if the select was found (and is now bound)
     */
    function setupToggle(selectId, optionSelector, dataAttr) {
        var select = document.getElementById(selectId);
        if (!select) {
            return false;
        }
        if (select.dataset.gazzitToggleBound) {
            return true;
        }
        select.dataset.gazzitToggleBound = '1';

        var toggle = function () {
            document.querySelectorAll(optionSelector).forEach(function (el) {
                el.style.display = (el.getAttribute(dataAttr) === select.value) ? '' : 'none';
            });
        };

        select.addEventListener('change', toggle);
        toggle();
        return true;
    }

    /**
     * Initialize WordPress's built-in color picker on our color fields.
     * Safe to call repeatedly - skips fields already initialized.
     *
     * @return {boolean} true once at least the picker library was ready
     *                    (even if there were no fields to initialize yet).
     */
    function setupColorPickers() {
        if (typeof jQuery === 'undefined' || !jQuery.fn || !jQuery.fn.wpColorPicker) {
            return false;
        }
        jQuery('.gazzit-simplepopup-color-field').each(function () {
            var $field = jQuery(this);
            if ($field.data('gazzitColorPickerBound')) {
                return;
            }
            $field.data('gazzitColorPickerBound', true);
            $field.wpColorPicker();
        });
        return true;
    }

    /**
     * Show only the position select of the chosen mode, and only the offset
     * fields that apply to the chosen position.
     *
     * @return {boolean} true if the fields were found (and are now bound)
     */
    function setupLayout() {
        var mode = document.getElementById('settings-gazzit-simplepopup-position-mode');
        var fixed = document.getElementById('settings-gazzit-simplepopup-position-fixed');
        var absolute = document.getElementById('settings-gazzit-simplepopup-position-absolute');
        if (!mode || !fixed || !absolute) {
            return false;
        }
        if (mode.dataset.gazzitToggleBound) {
            return true;
        }
        mode.dataset.gazzitToggleBound = '1';

        var usedOffsets = function () {
            if (mode.value === 'absolute') {
                var used = ['top'];
                if (absolute.value === 'left' || absolute.value === 'right') {
                    used.push(absolute.value);
                }
                return used;
            }
            return fixed.value === 'center' ? [] : fixed.value.split('-');
        };

        var toggle = function () {
            document.querySelectorAll('.gazzit-simplepopup-mode-option').forEach(function (el) {
                el.style.display = (el.getAttribute('data-position-mode') === mode.value) ? '' : 'none';
            });
            var used = usedOffsets();
            document.querySelectorAll('.gazzit-simplepopup-offset-option').forEach(function (el) {
                el.style.display = (used.indexOf(el.getAttribute('data-offset')) !== -1) ? '' : 'none';
            });
            var note = document.querySelector('.gazzit-simplepopup-offset-note');
            if (note) {
                note.style.display = used.length ? '' : 'none';
            }
        };

        [mode, fixed, absolute].forEach(function (el) {
            el.addEventListener('change', toggle);
        });
        toggle();
        return true;
    }

    function setupAll() {
        var closeTypeFound = setupToggle(
            'settings-gazzit-simplepopup-close-type',
            '.gazzit-simplepopup-close-option',
            'data-close-type'
        );
        var showFrequencyFound = setupToggle(
            'settings-gazzit-simplepopup-show-frequency',
            '.gazzit-simplepopup-once-option',
            'data-show-frequency'
        );
        var overlayFound = setupToggle(
            'settings-gazzit-simplepopup-overlay',
            '.gazzit-simplepopup-overlay-option',
            'data-overlay'
        );
        var layoutFound = setupLayout();
        var colorPickersReady = setupColorPickers();
        return closeTypeFound && showFrequencyFound && overlayFound && layoutFound && colorPickersReady;
    }

    // Try immediately, in case the metabox is already in the DOM (classic
    // editor, or this script happened to run after it).
    if (setupAll()) {
        return;
    }

    // Fallback for a normal page load where the script just ran a bit early.
    document.addEventListener('DOMContentLoaded', setupAll);

    // The block editor (Gutenberg) can inject classic meta boxes into the
    // DOM after DOMContentLoaded has already fired - it mounts its own
    // interface first, fetches data over the REST API, then renders the
    // meta box area. Watch for that and bind as soon as the fields actually
    // appear, then stop watching.
    var observer = new MutationObserver(function () {
        if (setupAll()) {
            observer.disconnect();
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
})();