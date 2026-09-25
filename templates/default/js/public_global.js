/**
 * Created by User2 on 20.02.2017.
 */
var gazzitPopupGlobalObj = [];

/**
 * While editing a popup directly in Elementor, PublicClass::
 * render_close_button_preview() appends the close-button preview to the end
 * of <body> (since it's just echoed on wp_footer). That leaves it fixed to
 * the viewport, disconnected from the actual popup box being previewed
 * (div.elementor-edit-area, the same container Elementor already uses to
 * preview the popup's own width/background). Move it inside that container
 * so it's positioned relative to the popup box itself, like the real close
 * button would be. Retries via MutationObserver since div.elementor-edit-area
 * can render after this script runs.
 */
(function () {
    function moveClosePreviewIntoEditArea() {
        var preview = document.querySelector('.gazzit-simplepopup-close-preview');
        var editArea = document.querySelector('div.elementor-edit-area');
        if (!preview || !editArea) {
            return false;
        }
        if (preview.parentNode !== editArea) {
            editArea.appendChild(preview);
        }
        return true;
    }

    if (moveClosePreviewIntoEditArea()) {
        return;
    }

    document.addEventListener('DOMContentLoaded', moveClosePreviewIntoEditArea);

    var gazzitClosePreviewObserver = new MutationObserver(function () {
        if (moveClosePreviewIntoEditArea()) {
            gazzitClosePreviewObserver.disconnect();
        }
    });
    if (document.body) {
        gazzitClosePreviewObserver.observe(document.body, { childList: true, subtree: true });
        // On a normal front-end page (not the Elementor editor), the
        // preview element never exists at all, so this would otherwise
        // watch the whole document forever for nothing. Give up after 15s.
        setTimeout( function () {
            gazzitClosePreviewObserver.disconnect();
        }, 15000 );
    }
})();

/**
 * Force a specific popup to become visible right now, regardless of its
 * appearDelay/closed state. Exposed on window so it can be called from
 * outside this iframe - specifically, from the Elementor editor's own JS
 * (running in the parent window) via elementor.$preview[0].contentWindow,
 * when the user opens the "Simple Popup" widget's settings panel. That lets
 * a popup the user already closed while testing come back on click, without
 * needing to change any setting first.
 *
 * @param {string|number} popupId
 */
window.gazzitSimplePopupShow = function (popupId) {
    var $popup = jQuery('.gazzit_simplepopup_' + popupId);
    if ($popup.length) {
        $popup.show();
    }
};

/**
 * Hide every currently-visible popup. Exposed on window for the same
 * cross-iframe reason as gazzitSimplePopupShow() above - called from the
 * Elementor editor when the user switches to editing a different widget, so
 * a popup shown for the "Simple Popup" widget doesn't stay covering the
 * canvas while working on something else.
 */
window.gazzitSimplePopupHideAll = function () {
    jQuery('.gazzit_simplepopup').hide();
};

/**
 * Update the close-button preview injected by
 * PublicClass::render_close_button_preview() while editing a popup directly
 * in Elementor. Only toggles CSS classes/attributes/text content on the
 * pre-rendered preview element (every icon variant already exists in the
 * DOM, hidden) - never rebuilds HTML, so there's no need to duplicate the
 * icon SVG markup here.
 *
 * @param {Object} settings {type: 'text'|'icon', text: string, icon: string, position: 'left'|'right'}
 */
window.gazzitSimplePopupUpdateClosePreview = function (settings) {
    var el = document.querySelector('.gazzit-simplepopup-close-preview');
    if (!el || !settings) {
        return;
    }

    var type = 'icon' === settings.type ? 'icon' : 'text';
    el.setAttribute('data-close-type', type);
    el.setAttribute('data-close-position', 'left' === settings.position ? 'left' : 'right');

    var textEl = el.querySelector('.gsp-close-text');
    if (textEl) {
        textEl.textContent = settings.text || 'Close';
    }

    // Drop any previously-applied icon-selection class before (maybe)
    // adding the current one.
    el.className = el.className.replace(/\bgsp-icon-[a-z0-9-]+\b/g, '').trim();
    if (type === 'icon' && settings.icon) {
        el.classList.add('gsp-icon-' + settings.icon);
    }
};

(function($) {
    var gazzitPopupGlobal = function (id, options) {
        var self = this;
        self.ID = id;
        self.POPUP = false;
        self.SPLASH = false;
        self.APPEAR_TIMER = false;
        self.default = {

        };
        self.options = {};
        self.setOptions = function(options){
            self.options = self.default;
            options = options ? options : [];
            $.each(options, function(index, data){
                self.options[index] = data;
            });
        };
        self.setOptions(options);
        self.getOption = function(name) {
            if(typeof(self.options[name]) === 'undefined'){
                return false;
            }else{
                return self.options[name]
            }
        };
        self.setLoader = function(element){
            var loadingText = (typeof gazzitSimplePopupL10n !== 'undefined' && gazzitSimplePopupL10n.loading) ? gazzitSimplePopupL10n.loading : 'Loading...';
            element.prepend('<div class="splash"><div class="loader">' + loadingText + '</div></div>')
        };

        self.getPopup = function(){
            if(!self.POPUP) {
                self.POPUP = $('.gazzit_simplepopup_' + self.ID + '');
            }
            return self.POPUP;
        };
        self.getSplash = function(){
            if(!self.SPLASH) {
                self.SPLASH = self.getPopup().find('.splash');
            }
            return self.SPLASH;
        };

        self.bindPopupOne = function () {
            self.bindAppers();
            self.bindSpalsh();
            self.bindClose();
        };
        self.bindSpalsh = function(){
            var splashClose = self.getOption('splashClose');
            // splashClose arrives from PHP as the literal string '0' or '1'.
            // A plain if(splashClose) would treat the string '0' as truthy
            // (only '' is falsy in JS), so compare explicitly instead.
            if(splashClose === '1' || splashClose === 1){
                self.getSplash().on('click', function(){
                    self.getPopup().hide();
                })
            }
        };
        self.getStorageKey = function(){
            return 'gazzit_simplepopup_shown_' + self.ID;
        };
        self.wasAlreadyShown = function(){
            try {
                if (!window.localStorage) {
                    return false;
                }
                var stored = window.localStorage.getItem(self.getStorageKey());
                if (!stored) {
                    return false;
                }
                var durationSeconds = parseInt(self.getOption('showOnceDuration'), 10) || 0;
                if (durationSeconds <= 0) {
                    // 0 = "forever" - once shown, never show again.
                    return true;
                }
                var shownAt = parseInt(stored, 10);
                if (!shownAt) {
                    return false;
                }
                return (Date.now() - shownAt) < (durationSeconds * 1000);
            } catch (e) {
                return false;
            }
        };
        self.markAsShown = function(){
            try {
                if (window.localStorage) {
                    window.localStorage.setItem(self.getStorageKey(), String(Date.now()));
                }
            } catch (e) {}
        };
        self.clearShownState = function(){
            try {
                if (window.localStorage) {
                    window.localStorage.removeItem(self.getStorageKey());
                }
            } catch (e) {}
        };
        self.bindAppers = function(){
            if (self.getOption('isEditorPreview')) {
                // Inside the Elementor editor, don't auto-show on load - only
                // show when explicitly triggered (selecting this widget's
                // panel calls window.gazzitSimplePopupShow(), see
                // elementor-editor.js).
                return;
            }
            if (self.getOption('showOnce')) {
                if (self.wasAlreadyShown()) {
                    // "Once per visitor": this browser has already seen this
                    // popup before (tracked via localStorage), so skip it
                    // this time. A cleared browser/private mode resets this.
                    return;
                }
            } else {
                // "Every time": proactively clear any leftover "already
                // shown" timestamp from an earlier "Once per visitor"
                // period, so that if this popup is switched back to "once"
                // later, visitors get a fresh start instead of an old,
                // stale timestamp silently making them skip it again.
                self.clearShownState();
            }
            var doShow = function(){
                self.getPopup().show();
                if (self.getOption('showOnce')) {
                    self.markAsShown();
                }
            };
            var appearDelay = self.getOption('appearDelay');
            if(appearDelay > 0){
                self.APPEAR_TIMER = setTimeout(doShow, appearDelay*1000);
            }else{
                doShow();
            }
        };
        self.bindClose = function(){
            self.getPopup().find('.close').on('click', function(event){
                event.preventDefault();
                event.stopPropagation();
                self.getPopup().hide();
            })
        };

        self.init = function () {
            self.getPopup().addClass('binded');
            self.bindPopupOne();
        };
        self.init();
    };



    /**
     * Bind every not-yet-bound .gazzit_simplepopup element found within the
     * given context (defaults to the whole document). Safe to call more than
     * once - already-bound elements carry the "binded" class and are skipped.
     *
     * @param {jQuery|Element|undefined} context
     */
    function gazzitSimplePopupBindAll(context) {
        var $context = context ? $(context) : $(document);

        if(typeof(simplePopupSettingsGlobal) !== 'undefined') {
            $.each(simplePopupSettingsGlobal, function (popup_id, options) {
                if ($('.gazzit_simplepopup_' + popup_id).length && !$('.gazzit_simplepopup_' + popup_id).hasClass('binded')) {
                    gazzitPopupGlobalObj[popup_id] = new gazzitPopupGlobal(popup_id, options);
                }
            });
        }

        $context.find('.gazzit_simplepopup:not(.binded)').addBack('.gazzit_simplepopup:not(.binded)').each(function(){
            var options = {};
            var popup_id = $(this).attr('rel');
            gazzitPopupGlobalObj[popup_id] = new gazzitPopupGlobal(popup_id, options);
        });
    }

    $(document).ready(function () {
        gazzitSimplePopupBindAll();
    });

    // The "Simple Popup" Elementor widget can render (and re-render) its
    // popup after document.ready has already fired - e.g. every time
    // Elementor live-updates its preview in the editor as a panel setting
    // changes, which swaps in a fresh, never-yet-bound DOM node via AJAX.
    // frontend/element_ready fires for every such (re)render, both on the
    // real front end and inside the editor, so re-run the same binding logic
    // scoped to just that widget's markup.
    $(window).on('elementor/frontend/init', function() {
        if (typeof elementorFrontend === 'undefined' || !elementorFrontend.hooks) {
            return;
        }
        elementorFrontend.hooks.addAction('frontend/element_ready/gazzit_simplepopup_widget.default', function($scope) {
            gazzitSimplePopupBindAll($scope);
        });
    });
})( jQuery );