/**
 * GazzIT Simple Popup Everywhere - front-end behavior.
 *
 * Each popup element carries its own settings as JSON in the
 * data-gsp-settings attribute (see popup.tpl.php).
 */
( function ( $ ) {
	'use strict';

	var instances = {};
	var lastFocused = null;

	/**
	 * While editing a popup directly in Elementor, the close-button preview
	 * is echoed at the end of <body>. Move it inside div.elementor-edit-area
	 * (the popup box preview) so it is positioned like the real one.
	 */
	( function () {
		function moveClosePreviewIntoEditArea() {
			var preview = document.querySelector( '.gazzit-simplepopup-close-preview' );
			var editArea = document.querySelector( 'div.elementor-edit-area' );
			if ( ! preview || ! editArea ) {
				return false;
			}
			if ( preview.parentNode !== editArea ) {
				editArea.appendChild( preview );
			}
			return true;
		}

		if ( ! document.querySelector( '.gazzit-simplepopup-close-preview' ) ) {
			return; // Not the Elementor editor canvas of a popup.
		}
		if ( moveClosePreviewIntoEditArea() ) {
			return;
		}
		var observer = new MutationObserver( function () {
			if ( moveClosePreviewIntoEditArea() ) {
				observer.disconnect();
			}
		} );
		observer.observe( document.body, { childList: true, subtree: true } );
		setTimeout( function () {
			observer.disconnect();
		}, 15000 );
	} )();

	function readSettings( $el ) {
		var settings = $el.attr( 'data-gsp-settings' );
		if ( ! settings ) {
			return {};
		}
		try {
			return JSON.parse( settings ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function storageKey( id ) {
		return 'gazzit_simplepopup_shown_' + id;
	}

	function wasAlreadyShown( id, durationSeconds ) {
		try {
			var stored = window.localStorage.getItem( storageKey( id ) );
			if ( ! stored ) {
				return false;
			}
			durationSeconds = parseInt( durationSeconds, 10 ) || 0;
			if ( durationSeconds <= 0 ) {
				return true; // "Forever".
			}
			var shownAt = parseInt( stored, 10 );
			return !! shownAt && ( Date.now() - shownAt ) < durationSeconds * 1000;
		} catch ( e ) {
			return false;
		}
	}

	function markAsShown( id ) {
		try {
			window.localStorage.setItem( storageKey( id ), String( Date.now() ) );
		} catch ( e ) {}
	}

	function clearShownState( id ) {
		try {
			window.localStorage.removeItem( storageKey( id ) );
		} catch ( e ) {}
	}

	/**
	 * Open a popup and move keyboard focus into it.
	 *
	 * @param {jQuery} $popup .gazzit_simplepopup element.
	 */
	/**
	 * Absolute mode: place the popup at the visitor's current scroll
	 * position (plus the top offset), so it opens on screen and then scrolls
	 * away with the page.
	 *
	 * @param {jQuery} $popup .gazzit_simplepopup element.
	 */
	function placeAbsolute( $popup ) {
		var settings = readSettings( $popup );
		if ( settings.positionMode !== 'absolute' ) {
			return;
		}
		var wrapper = $popup.get( 0 );
		var dialog = $popup.find( '.popup' ).get( 0 );
		if ( ! wrapper || ! dialog ) {
			return;
		}

		// Move the wrapper to the end of <body>, so no parent container
		// (overflow, transform) clips it and its top is the document's top.
		// Not inside the Elementor editor, which re-renders widgets in place.
		if ( ! settings.isEditorPreview && wrapper.parentNode !== document.body ) {
			document.body.appendChild( wrapper );
		}

		var offset = parseInt( settings.offsetTop, 10 );
		offset = isNaN( offset ) ? 20 : offset;
		if ( window.innerWidth <= 767 ) {
			// Same reduction as the small-screen CSS: min( offset, 10vh ).
			offset = Math.min( offset, Math.round( window.innerHeight * 0.1 ) );
		}

		var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
		var wrapperTop = wrapper.getBoundingClientRect().top + scrollTop;
		dialog.style.top = Math.max( 0, scrollTop + offset - wrapperTop ) + 'px';
	}

	function open( $popup ) {
		if ( ! $popup.length ) {
			return;
		}
		if ( ! $popup.is( ':visible' ) ) {
			lastFocused = document.activeElement;
		}
		$popup.show().addClass( 'is-open' );
		placeAbsolute( $popup );
		var dialog = $popup.find( '.popup' ).get( 0 );
		if ( dialog && ! readSettings( $popup ).isEditorPreview ) {
			dialog.focus( { preventScroll: true } );
		}
	}

	/**
	 * Close a popup and return focus to where it was.
	 *
	 * @param {jQuery} $popup .gazzit_simplepopup element.
	 */
	function close( $popup ) {
		$popup.hide().removeClass( 'is-open' );
		if ( lastFocused && typeof lastFocused.focus === 'function' && document.body.contains( lastFocused ) ) {
			lastFocused.focus( { preventScroll: true } );
		}
		lastFocused = null;
	}

	function bind( $popup ) {
		var id = $popup.attr( 'rel' );
		if ( ! id || $popup.hasClass( 'binded' ) ) {
			return;
		}
		$popup.addClass( 'binded' );

		var settings = readSettings( $popup );
		instances[ id ] = { el: $popup, settings: settings };

		// The close button, plus anything inside the popup with the class
		// "gsp-close" (e.g. a "Got it" or "No thanks" button in the content).
		$popup.find( '.close, .gsp-close' ).on( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			close( $popup );
		} );

		if ( settings.splashClose === '1' ) {
			$popup.find( '.splash' ).on( 'click', function () {
				close( $popup );
			} );
		}

		// Inside the Elementor editor the popup only opens on demand
		// (see elementor-editor.js); "autoShow: no" popups only open via
		// window.gazzitSimplePopupShow() (e.g. a Pro click trigger).
		if ( settings.isEditorPreview || settings.autoShow === 'no' ) {
			return;
		}

		if ( settings.showOnce ) {
			if ( wasAlreadyShown( id, settings.showOnceDuration ) ) {
				return;
			}
		} else {
			// Clear any stale timestamp from an earlier "once" period.
			clearShownState( id );
		}

		var doShow = function () {
			open( $popup );
			if ( settings.showOnce ) {
				markAsShown( id );
			}
		};

		var delay = parseInt( settings.appearDelay, 10 ) || 0;
		if ( delay > 0 ) {
			setTimeout( doShow, delay * 1000 );
		} else {
			doShow();
		}
	}

	function bindAll( context ) {
		var $context = context ? $( context ) : $( document );
		$context.find( '.gazzit_simplepopup' ).addBack( '.gazzit_simplepopup' ).each( function () {
			bind( $( this ) );
		} );
	}

	/**
	 * Show a popup now, regardless of its delay/closed state. Used by the
	 * Elementor editor (parent window) and the Pro click triggers.
	 *
	 * @param {string|number} popupId
	 */
	window.gazzitSimplePopupShow = function ( popupId ) {
		open( $( '.gazzit_simplepopup_' + parseInt( popupId, 10 ) ).first() );
	};

	/**
	 * Hide every popup (used by the Elementor editor).
	 */
	window.gazzitSimplePopupHideAll = function () {
		$( '.gazzit_simplepopup' ).hide().removeClass( 'is-open' );
	};

	/**
	 * Update the Elementor close-button preview without rebuilding HTML.
	 *
	 * @param {Object} settings {type, text, icon, position}
	 */
	window.gazzitSimplePopupUpdateClosePreview = function ( settings ) {
		var el = document.querySelector( '.gazzit-simplepopup-close-preview' );
		if ( ! el || ! settings ) {
			return;
		}
		var type = 'icon' === settings.type ? 'icon' : 'text';
		el.setAttribute( 'data-close-type', type );
		el.setAttribute( 'data-close-position', 'left' === settings.position ? 'left' : 'right' );

		var textEl = el.querySelector( '.gsp-close-text' );
		if ( textEl ) {
			textEl.textContent = settings.text || textEl.getAttribute( 'data-default-text' ) || '';
		}

		el.className = el.className.replace( /\bgsp-icon-[a-z0-9-]+\b/g, '' ).trim();
		if ( type === 'icon' && settings.icon ) {
			el.classList.add( 'gsp-icon-' + String( settings.icon ).replace( /[^a-z0-9-]/gi, '' ) );
		}
	};

	// Escape closes the top-most open popup.
	$( document ).on( 'keydown', function ( event ) {
		if ( event.key !== 'Escape' && event.key !== 'Esc' ) {
			return;
		}
		var $open = $( '.gazzit_simplepopup.is-open:visible' ).last();
		if ( $open.length ) {
			close( $open );
		}
	} );

	$( function () {
		bindAll();
	} );

	// The Elementor widget can (re)render after document ready, both on the
	// front end and in the editor's live preview.
	$( window ).on( 'elementor/frontend/init', function () {
		if ( typeof elementorFrontend === 'undefined' || ! elementorFrontend.hooks ) {
			return;
		}
		elementorFrontend.hooks.addAction( 'frontend/element_ready/gazzit_simplepopup_widget.default', function ( $scope ) {
			bindAll( $scope );
		} );
	} );
} )( jQuery );
