/**
 * GazzIT Simple Popup Everywhere - Block Editor popup view and preview.
 *
 * Styles the editing canvas like the popup itself (overlay, box, close
 * button, position and style preset), following the "Simple popup
 * settings" fields as they change, and adds "Preview popup", which opens
 * the site with the popup shown using the current, unsaved settings.
 */
( function ( wp ) {
	'use strict';

	var config = window.gazzitSimplePopupEditorPreview;
	if ( ! config || ! wp || ! wp.plugins || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var STORAGE_KEY = 'gazzitSimplePopupEditorView';
	var STYLE_ID = 'gazzit-simplepopup-editor-view';
	var PREFIX = 'settings-gazzit-simplepopup-';
	var R = '.gsp-ep.gsp-ep.gsp-ep';

	var BASE_CSS = [
		R + '{--gsp-overlay:rgba(0,0,0,.5);background-color:#f0f0f1;background-image:linear-gradient(var(--gsp-overlay),var(--gsp-overlay));min-height:100vh;box-sizing:border-box;padding-top:1px;padding-bottom:48px;}',
		R + '.gsp-ep-no-overlay{--gsp-overlay:transparent;}',
		R + ' .editor-visual-editor__post-title-wrapper{box-sizing:border-box;width:var(--gsp-width,600px);max-width:calc(100% - 32px);margin:12vh auto 8px !important;padding:0;}',
		R + ' .editor-visual-editor__post-title-wrapper .editor-post-title{display:inline-block;max-width:100%;margin:0;padding:3px 10px;border-radius:6px;background:rgba(255,255,255,.92);color:#1e1e1e;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;font-weight:600;line-height:1.4;letter-spacing:normal;text-transform:none;}',
		R + ' .is-root-container{position:relative;box-sizing:border-box;width:var(--gsp-width,600px);max-width:calc(100% - 32px);min-height:80px;margin:0 auto 40px;overflow:hidden;padding:var(--gsp-padding,24px);background-color:var(--gsp-bg,#fff);border:var(--gsp-border,1px solid #ccc);border-radius:var(--gsp-radius,5px);}',
		R + ' .is-root-container::after{content:var(--gsp-close-content,"Close");position:absolute;top:var(--gsp-close-top,10px);right:var(--gsp-close-side,10px);left:auto;display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:26px;padding:0 10px;box-sizing:border-box;border:none;border-radius:var(--gsp-close-radius,5px);background:var(--gsp-close-bg,transparent);color:var(--gsp-close-color,#000);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:var(--gsp-close-size,13px);font-weight:500;line-height:1;pointer-events:none;z-index:2;}',
		R + '.gsp-ep-close-left .is-root-container::after{left:var(--gsp-close-side,10px);right:auto;}',
		// Horizontal position.
		R + '.gsp-ep-h-left .editor-visual-editor__post-title-wrapper,' + R + '.gsp-ep-h-left .is-root-container{margin-left:var(--gsp-l,20px) !important;margin-right:auto !important;}',
		R + '.gsp-ep-h-right .editor-visual-editor__post-title-wrapper,' + R + '.gsp-ep-h-right .is-root-container{margin-left:auto !important;margin-right:var(--gsp-r,20px) !important;}',
		// Vertical position.
		R + '.gsp-ep-v-top .editor-visual-editor__post-title-wrapper{margin-top:var(--gsp-t,20px) !important;}',
		R + '.gsp-ep-v-bottom .editor-visual-editor__post-title-wrapper{margin-top:var(--gsp-bottom-space,30vh) !important;}',
	].join( '\n' );

	function field( name ) {
		return document.getElementById( PREFIX + name );
	}

	function value( name, fallback ) {
		var input = field( name );
		return input && '' !== input.value ? input.value : fallback;
	}

	function enabled() {
		try {
			return '0' !== window.localStorage.getItem( STORAGE_KEY );
		} catch ( e ) {
			return true;
		}
	}

	/**
	 * Current values of the settings box.
	 *
	 * @return {Object}
	 */
	function readSettings() {
		var mode = value( 'position-mode', 'fixed' );
		var position = 'absolute' === mode ? value( 'position-absolute', 'center' ) : value( 'position-fixed', 'center' );
		var offset = function ( side ) {
			var raw = value( 'offset-' + side, '' );
			return ( '' !== raw && ! isNaN( raw ) ? parseInt( raw, 10 ) : config.defaultOffset ) + 'px';
		};
		return {
			on: enabled(),
			style: value( 'style', '' ),
			width: value( 'box-width', '' ),
			padding: value( 'box-padding', '' ),
			radius: value( 'box-radius', '' ),
			background: value( 'box-background', '' ),
			border: value( 'box-border', '' ),
			overlayColor: value( 'box-overlay-color', '' ),
			overlay: value( 'overlay', 'show' ),
			mode: mode,
			position: position,
			top: offset( 'top' ),
			bottom: offset( 'bottom' ),
			left: offset( 'left' ),
			right: offset( 'right' ),
			closeType: value( 'close-type', 'text' ),
			closeText: value( 'close-text', config.closeText ),
			closeIcon: value( 'close-icon', '' ),
			closeColor: value( 'close-text-color', '' ),
			closeBg: value( 'close-bg-color', '' ),
			closeRadius: value( 'close-border-radius', '' ),
		};
	}

	/**
	 * The element that plays the "page behind the popup": the canvas
	 * iframe's body, or the editor wrapper when the canvas isn't iframed.
	 *
	 * @return {HTMLElement|null}
	 */
	function findRoot() {
		var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( frame ) {
			try {
				return frame.contentDocument && frame.contentDocument.body ? frame.contentDocument.body : null;
			} catch ( e ) {
				return null;
			}
		}
		return document.querySelector( '.editor-styles-wrapper' );
	}

	function ensureStyle( doc ) {
		if ( doc.getElementById( STYLE_ID ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = STYLE_ID;
		style.textContent = BASE_CSS + '\n' + ( config.presetCss || '' );
		( doc.head || doc.documentElement ).appendChild( style );
	}

	function setVar( root, name, val ) {
		if ( val ) {
			root.style.setProperty( name, val );
		} else {
			root.style.removeProperty( name );
		}
	}

	function px( val ) {
		return '' !== val && ! isNaN( val ) ? parseInt( val, 10 ) + 'px' : '';
	}

	function iconContent( slug, color, size ) {
		var svg = config.icons[ slug ] || config.icons[ Object.keys( config.icons )[ 0 ] ];
		if ( ! svg ) {
			return '';
		}
		var dim = Math.round( size * 1.1 );
		svg = svg.replace( /currentColor/g, color ).replace( '<svg ', '<svg width="' + dim + '" height="' + dim + '" ' );
		return 'url("data:image/svg+xml,' + encodeURIComponent( svg ).replace( /'/g, '%27' ).replace( /"/g, '%22' ) + '")';
	}

	var CLASS_PREFIX = 'gsp-ep-';

	function apply( root, s ) {
		ensureStyle( root.ownerDocument );

		// Remove our previous classes.
		Array.prototype.slice.call( root.classList ).forEach( function ( name ) {
			if ( 'gsp-ep' === name || 0 === name.indexOf( CLASS_PREFIX ) ) {
				root.classList.remove( name );
			}
		} );
		if ( ! s.on ) {
			return;
		}

		var parts = 'center' === s.position ? [] : s.position.split( '-' );
		var classes = [ 'gsp-ep' ];
		if ( s.style ) {
			classes.push( CLASS_PREFIX + 'style-' + s.style );
		}
		if ( 'hide' === s.overlay ) {
			classes.push( CLASS_PREFIX + 'no-overlay' );
		}
		if ( 'absolute' === s.mode ) {
			classes.push( CLASS_PREFIX + 'v-top' );
		} else if ( -1 !== parts.indexOf( 'top' ) ) {
			classes.push( CLASS_PREFIX + 'v-top' );
		} else if ( -1 !== parts.indexOf( 'bottom' ) ) {
			classes.push( CLASS_PREFIX + 'v-bottom' );
		}
		if ( -1 !== parts.indexOf( 'left' ) ) {
			classes.push( CLASS_PREFIX + 'h-left' );
		} else if ( -1 !== parts.indexOf( 'right' ) ) {
			classes.push( CLASS_PREFIX + 'h-right' );
		}
		if ( config.closeLeft ) {
			classes.push( CLASS_PREFIX + 'close-left' );
		}
		classes.forEach( function ( name ) {
			root.classList.add( name );
		} );

		setVar( root, '--gsp-width', px( s.width ) );
		setVar( root, '--gsp-padding', px( s.padding ) );
		setVar( root, '--gsp-radius', px( s.radius ) );
		setVar( root, '--gsp-bg', s.background );
		setVar( root, '--gsp-border', 'none' === s.border ? 'none' : '' );
		setVar( root, '--gsp-overlay', 'hide' === s.overlay ? '' : s.overlayColor );
		setVar( root, '--gsp-t', s.top );
		setVar( root, '--gsp-b', s.bottom );
		setVar( root, '--gsp-l', s.left );
		setVar( root, '--gsp-r', s.right );
		setVar( root, '--gsp-close-color', s.closeColor );
		setVar( root, '--gsp-close-bg', s.closeBg );
		setVar( root, '--gsp-close-radius', px( s.closeRadius ) );
		setVar( root, '--gsp-close-top', config.closeTop + 'px' );
		setVar( root, '--gsp-close-side', config.closeSide + 'px' );
		setVar( root, '--gsp-close-size', config.closeSize + 'px' );

		if ( 'icon' === s.closeType ) {
			// The icon takes the close button's effective text color (from
			// the settings or the chosen style preset).
			setVar( root, '--gsp-close-content', '""' );
			var container = root.querySelector( '.is-root-container' );
			var color = container ? root.ownerDocument.defaultView.getComputedStyle( container, '::after' ).color : '';
			setVar( root, '--gsp-close-content', iconContent( s.closeIcon, color || s.closeColor || '#000', config.closeSize ) );
		} else {
			setVar( root, '--gsp-close-content', JSON.stringify( s.closeText || config.closeText ) );
		}
	}

	/**
	 * Bottom positions: push the box down so it ends at the bottom offset of
	 * the visible canvas (when it fits).
	 *
	 * @param {HTMLElement} root Canvas root.
	 * @param {Object}      s    Settings.
	 * @return {string} The applied space, for change detection.
	 */
	function placeBottom( root, s ) {
		if ( ! root.classList.contains( CLASS_PREFIX + 'v-bottom' ) ) {
			return '';
		}
		var box = root.querySelector( '.is-root-container' );
		var title = root.querySelector( '.editor-visual-editor__post-title-wrapper' );
		var view = root.ownerDocument.defaultView;
		if ( ! box || ! view ) {
			return '';
		}
		var used = box.offsetHeight + ( title ? title.offsetHeight + 8 : 0 ) + parseInt( s.bottom, 10 );
		var space = Math.max( 24, view.innerHeight - used ) + 'px';
		if ( root.style.getPropertyValue( '--gsp-bottom-space' ) !== space ) {
			root.style.setProperty( '--gsp-bottom-space', space );
		}
		return space;
	}

	// Keep the canvas in sync. The canvas iframe is re-created when switching
	// device previews, and color pickers don't always fire input events, so
	// a light poll is the most reliable way to follow both.
	var lastRoot = null;
	var lastKey = '';
	function tick() {
		var root = findRoot();
		if ( root ) {
			var s = readSettings();
			var key = JSON.stringify( s ) + '|' + ( root.querySelector( '.is-root-container' ) ? 1 : 0 );
			if ( root !== lastRoot || key !== lastKey || ( s.on && ! root.classList.contains( 'gsp-ep' ) ) ) {
				apply( root, s );
				lastRoot = root;
				lastKey = key;
			}
			if ( s.on ) {
				placeBottom( root, s );
			}
		}
	}
	window.setInterval( tick, 400 );

	/**
	 * Open the site with this popup shown, using the current settings and
	 * the latest content (saved as an autosave first when needed).
	 */
	function previewOnSite() {
		// Open the window right away (inside the click), so popup blockers
		// allow it; its address is set once the preview link is ready.
		var win = window.open( '', 'gazzit-simplepopup-preview-' + config.postId );
		var editor = wp.data.select( 'core/editor' );
		var dirty = editor && editor.isEditedPostDirty && editor.isEditedPostDirty();
		var ready = dirty ? Promise.resolve( wp.data.dispatch( 'core/editor' ).autosave() ) : Promise.resolve();

		ready
			.catch( function () {} )
			.then( function () {
				var body = new window.FormData();
				body.append( 'action', 'gazzit_simplepopup_preview' );
				body.append( 'popup', String( config.postId ) );
				body.append( 'nonce', config.nonce );
				document.querySelectorAll( '[name^="' + PREFIX + '"]' ).forEach( function ( input ) {
					if ( ( 'checkbox' === input.type || 'radio' === input.type ) && ! input.checked ) {
						return;
					}
					body.append( 'settings[' + input.name + ']', input.value );
				} );
				return window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } );
			} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( result ) {
				if ( ! result || ! result.success || ! result.data || ! result.data.url ) {
					throw new Error( 'preview' );
				}
				if ( win && ! win.closed ) {
					win.location.href = result.data.url;
					win.focus();
				} else {
					window.open( result.data.url, '_blank' );
				}
			} )
			.catch( function () {
				if ( win && ! win.closed ) {
					win.close();
				}
				if ( wp.data.dispatch( 'core/notices' ) ) {
					wp.data.dispatch( 'core/notices' ).createErrorNotice( __( 'The preview could not be opened. Please try again.', 'gazzit-simple-popup-everywhere' ), { type: 'snackbar' } );
				}
			} );
	}

	window.gazzitSimplePopupPreviewOnSite = previewOnSite;

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '.gazzit-simplepopup-preview-button' );
		if ( button ) {
			event.preventDefault();
			previewOnSite();
		}
	} );

	// Editor menu items: "Show as popup" (⋮ menu) and "Preview popup".
	var editorApi = wp.editor || {};
	var MoreMenuItem = editorApi.PluginMoreMenuItem;
	var PreviewMenuItem = editorApi.PluginPreviewMenuItem;
	var useState = wp.element.useState;

	function Menu() {
		var state = useState( enabled() );
		var on = state[ 0 ];
		var setOn = state[ 1 ];
		var items = [];
		if ( MoreMenuItem ) {
			items.push(
				el(
					MoreMenuItem,
					{
						key: 'view',
						icon: on ? 'yes' : null,
						isSelected: on,
						role: 'menuitemcheckbox',
						onClick: function () {
							try {
								window.localStorage.setItem( STORAGE_KEY, on ? '0' : '1' );
							} catch ( e ) {}
							setOn( ! on );
							tick();
						},
					},
					__( 'Show as popup', 'gazzit-simple-popup-everywhere' )
				)
			);
		}
		if ( PreviewMenuItem ) {
			items.push(
				el( PreviewMenuItem, { key: 'preview', onClick: previewOnSite }, __( 'Preview popup on site', 'gazzit-simple-popup-everywhere' ) )
			);
		}
		return el( wp.element.Fragment, null, items );
	}

	wp.plugins.registerPlugin( 'gazzit-simplepopup-editor-preview', { render: Menu } );
}( window.wp ) );
