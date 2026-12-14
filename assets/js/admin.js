/**
 * Handle copy and delete interactions on the recovery admin screen.
 */
( function () {
	'use strict';

	/**
	 * Return a localized admin label with fallback.
	 *
	 * @param {string} key          Translation key.
	 * @param {string} defaultValue Fallback value.
	 * @return {string}
	 */
	function getLabel( key, defaultValue ) {
		if ( 'undefined' === typeof WCCRAdminI18n || ! WCCRAdminI18n[ key ] ) {
			return defaultValue;
		}

		return WCCRAdminI18n[ key ];
	}

	/**
	 * Temporarily replace button text after an action.
	 *
	 * @param {HTMLButtonElement} button       Action button.
	 * @param {string}            temporary    Temporary label.
	 * @param {string}            defaultLabel Default label.
	 * @return {void}
	 */
	function flashButtonText( button, temporary, defaultLabel ) {
		button.textContent = temporary;
		window.setTimeout( function () {
			button.textContent = defaultLabel;
		}, 1500 );
	}

	/**
	 * Copy a recovery URL to the clipboard using the best available API.
	 *
	 * @param {HTMLButtonElement} button Source button.
	 * @return {void}
	 */
	function copyRecoveryUrl( button ) {
		var url = button.getAttribute( 'data-url' );
		if ( ! url ) {
			return;
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( url ).then( function () {
				flashButtonText( button, getLabel( 'copiedLabel', 'Copied' ), getLabel( 'copyLabel', 'Copy URL' ) );
			} );
			return;
		}

		var textarea = document.createElement( 'textarea' );
		textarea.value = url;
		document.body.appendChild( textarea );
		textarea.select();
		document.execCommand( 'copy' );
		document.body.removeChild( textarea );
		flashButtonText( button, getLabel( 'copiedLabel', 'Copied' ), getLabel( 'copyLabel', 'Copy URL' ) );
	}

	/**
	 * Bind delegated click handling for copy buttons.
	 *
	 * @param {MouseEvent} event Browser click event.
	 * @return {void}
	 */
	function handleCopyClick( event ) {
		var button = event.target.closest( '.wccr-copy-url' );
		if ( ! button ) {
			return;
		}

		copyRecoveryUrl( button );
	}

	/**
	 * Ask for confirmation before deleting a recovery item.
	 *
	 * @param {SubmitEvent} event Browser submit event.
	 * @return {void}
	 */
	function handleDeleteSubmit( event ) {
		var form = event.target.closest( '.wccr-delete-form' );
		// The license "Deactivate" form shares the red style but asks its own question.
		if ( ! form || form.hasAttribute( 'data-wccr-lic-action' ) ) {
			return;
		}

		if ( ! window.confirm( getLabel( 'deleteConfirm', 'Delete this recovery item?' ) ) ) {
			event.preventDefault();
		}
	}

	document.addEventListener( 'click', handleCopyClick );
	document.addEventListener( 'submit', handleDeleteSubmit );

	// -------------------------------------------------------------------------
	// Bulk select / bulk delete
	// -------------------------------------------------------------------------
	( function () {
		var bulkModeBtn  = document.getElementById( 'wccr-bulk-mode-btn' );
		var bulkControls = document.getElementById( 'wccr-bulk-controls' );
		var selectAllBtn = document.getElementById( 'wccr-select-all' );
		var bulkDeleteBtn = document.getElementById( 'wccr-bulk-delete-btn' );

		function updateDeleteButton() {
			if ( ! bulkDeleteBtn ) {
				return;
			}
			var checked = document.querySelectorAll( '.wccr-cart-checkbox:checked' );
			bulkDeleteBtn.hidden = checked.length === 0;
		}

		if ( bulkModeBtn ) {
			bulkModeBtn.addEventListener( 'click', function () {
				bulkModeBtn.hidden = true;
				bulkModeBtn.style.display = 'none';
				if ( bulkControls ) {
					bulkControls.hidden = false;
				}
				document.querySelectorAll( '.wccr-cart-switch' ).forEach( function ( sw ) {
					sw.hidden = false;
				} );
			} );
		}

		if ( selectAllBtn ) {
			selectAllBtn.addEventListener( 'click', function () {
				var allChecked = document.querySelectorAll( '.wccr-cart-checkbox:checked' ).length ===
					document.querySelectorAll( '.wccr-cart-checkbox' ).length;
				var newState = ! allChecked;

				document.querySelectorAll( '.wccr-cart-checkbox' ).forEach( function ( cb ) {
					cb.checked = newState;
				} );

				selectAllBtn.textContent = newState
					? getLabel( 'deselectAllLabel', 'Deselect all' )
					: getLabel( 'selectAllLabel', 'Select all' );

				updateDeleteButton();
			} );
		}

		document.addEventListener( 'change', function ( e ) {
			if ( ! e.target || ! e.target.classList.contains( 'wccr-cart-checkbox' ) ) {
				return;
			}
			updateDeleteButton();
		} );

		if ( bulkDeleteBtn ) {
			bulkDeleteBtn.addEventListener( 'click', function ( e ) {
				var msg = getLabel( 'bulkConfirm', 'Are you sure you want to delete the selected carts?' );
				if ( ! window.confirm( msg ) ) {
					e.preventDefault();
				}
			} );
		}
	}() );

	// -------------------------------------------------------------------------
	// Documentation drawer
	// -------------------------------------------------------------------------
	( function () {
		var drawer = document.querySelector( '[data-wccr-doc-drawer]' );
		if ( ! drawer ) {
			return;
		}

		var content = drawer.querySelector( '[data-wccr-doc-content]' );
		var back = drawer.querySelector( '[data-wccr-doc-back]' );
		var close = drawer.querySelector( '[data-wccr-doc-close]' );
		var initialContent = content.innerHTML;
		var opener = null;

		/**
		 * Scroll to one heading of the visible document, or to its top.
		 *
		 * @param {?string} anchor Heading slug.
		 * @return {void}
		 */
		function scrollToAnchor( anchor ) {
			var target = anchor ? content.querySelector( '[id="wccr-doc-' + anchor + '"]' ) : null;
			if ( target ) {
				target.scrollIntoView( { block: 'start' } );
				return;
			}
			drawer.scrollTop = 0;
		}

		/**
		 * Replace the visible document.
		 *
		 * @param {string}  html   Document markup, already escaped by PHP.
		 * @param {boolean} isHome Whether it is the document of the current tab.
		 * @return {void}
		 */
		function showDocument( html, isHome ) {
			content.innerHTML = html;
			back.hidden = isHome;
		}

		function openDrawer( button ) {
			opener = button;
			showDocument( initialContent, true );
			drawer.classList.add( 'is-open' );
			drawer.setAttribute( 'aria-hidden', 'false' );
			scrollToAnchor( null );
			close.focus();
		}

		function closeDrawer() {
			drawer.classList.remove( 'is-open' );
			drawer.setAttribute( 'aria-hidden', 'true' );
			if ( opener ) {
				opener.focus();
			}
		}

		document.addEventListener( 'click', function ( event ) {
			var open = event.target.closest( '[data-wccr-doc-open]' );
			var link = event.target.closest( '[data-wccr-doc-link], [data-wccr-doc-anchor]' );
			var template;

			if ( open ) {
				openDrawer( open );
				return;
			}

			if ( event.target.closest( '[data-wccr-doc-close]' ) ) {
				closeDrawer();
				return;
			}

			if ( event.target.closest( '[data-wccr-doc-back]' ) ) {
				showDocument( initialContent, true );
				scrollToAnchor( null );
				close.focus();
				return;
			}

			if ( ! link ) {
				return;
			}

			event.preventDefault();
			if ( link.hasAttribute( 'data-wccr-doc-link' ) ) {
				template = drawer.querySelector( 'template[data-wccr-doc-template="' + link.getAttribute( 'data-wccr-doc-link' ) + '"]' );
				if ( ! template ) {
					return;
				}
				showDocument( template.innerHTML, false );
				back.focus();
			}
			scrollToAnchor( link.getAttribute( 'data-wccr-doc-anchor' ) );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && drawer.classList.contains( 'is-open' ) ) {
				closeDrawer();
			}
		} );
	}() );

	/* ─────────────────────────────────────────────────────────────
	 * License tab (22MW license core): activate, check, change key,
	 * deactivate and check for updates by AJAX. One action at a time:
	 * every button waits and always comes back, also after a 4xx/5xx,
	 * invalid JSON or a network error. Without JavaScript the same
	 * forms post to admin-post.php.
	 * ───────────────────────────────────────────────────────────── */
	( function () {
		var container = document.getElementById( 'wccr-license' );
		if ( ! container || typeof WCCRLicense === 'undefined' ) {
			return;
		}

		var busy = false;

		var BADGE_CLASSES = {
			activa:        'wccr-status-badge--success',
			sin_comprobar: 'wccr-status-badge--warning',
			caducada:      'wccr-status-badge--danger',
			revocada:      'wccr-status-badge--danger',
			no_valida:     'wccr-status-badge--danger',
		};

		/**
		 * @param {string} key      Text key in WCCRLicense.
		 * @param {string} fallback Text when missing.
		 * @return {string}
		 */
		function text( key, fallback ) {
			return 'string' === typeof WCCRLicense[ key ] && WCCRLicense[ key ] ? WCCRLicense[ key ] : fallback;
		}

		/**
		 * Disable (or restore) every button and field of the screen.
		 *
		 * @param {boolean} state Busy or not.
		 * @return {void}
		 */
		function setBusy( state ) {
			busy = state;
			container.setAttribute( 'aria-busy', state ? 'true' : 'false' );
			container.querySelectorAll( 'button, input' ).forEach( function ( el ) {
				el.disabled = state;
			} );
		}

		/**
		 * Same rules as WCCR_License_Page::is_visible().
		 *
		 * @param {string} show    no-key|key|closed-key|open.
		 * @param {Object} license License data from the core.
		 * @return {boolean}
		 */
		function isVisible( show, license ) {
			var open   = !! license.abierto;
			var hasKey = !! license.tieneClave;
			switch ( show ) {
				case 'no-key':
					return ! open && ! hasKey;
				case 'key':
					return hasKey;
				case 'closed-key':
					return ! open && hasKey;
				case 'open':
					return open;
			}
			return false;
		}

		/**
		 * success (active), warning (open but not checked) or error (locked).
		 *
		 * @param {Object} license License data from the core.
		 * @return {string}
		 */
		function tone( license ) {
			if ( ! license.abierto ) {
				return 'error';
			}
			return 'activa' === license.etiqueta ? 'success' : 'warning';
		}

		/**
		 * Expiry date, or the "no expiry" text when the license has none.
		 *
		 * @param {number|null} expires Unix time.
		 * @return {string}
		 */
		function formatExpiry( expires ) {
			if ( 'number' !== typeof expires ) {
				return text( 'noExpiryLabel', 'No expiry date' );
			}
			return new Date( expires * 1000 ).toLocaleDateString( document.documentElement.lang || undefined, {
				year:  'numeric',
				month: 'long',
				day:   'numeric',
			} );
		}

		/**
		 * Refresh the screen with the license data an action returned (never the key itself).
		 *
		 * @param {Object} license License data from the core.
		 * @return {void}
		 */
		function update( license ) {
			var badge = container.querySelector( '[data-wccr-lic="etiqueta"]' );
			if ( badge ) {
				badge.textContent = license.etiquetaTexto || '';
				badge.className = 'wccr-status-badge ' + ( BADGE_CLASSES[ license.etiqueta ] || 'wccr-status-badge--neutral' );
			}

			var fields = {
				key:         license.claveEnmascarada || '',
				expires:     formatExpiry( license.expira ),
				explanation: license.explicacion || '',
			};
			Object.keys( fields ).forEach( function ( name ) {
				var el = container.querySelector( '[data-wccr-lic="' + name + '"]' );
				if ( el ) {
					el.textContent = fields[ name ];
				}
			} );

			container.querySelectorAll( '[data-wccr-lic-show]' ).forEach( function ( el ) {
				el.hidden = ! isVisible( el.getAttribute( 'data-wccr-lic-show' ), license );
			} );
		}

		/**
		 * Send one license form by AJAX.
		 *
		 * @param {HTMLFormElement} form   Submitted form.
		 * @param {string}          action activar|comprobar|desactivar|olvidar|actualizaciones.
		 * @return {void}
		 */
		function send( form, action ) {
			var wasOpen = '1' === container.getAttribute( 'data-wccr-lic-open' );
			var data    = new window.FormData( form );
			data.set( 'action', ( WCCRLicense.acciones && WCCRLicense.acciones[ action ] ) || '' );
			data.set( '_ajax_nonce', WCCRLicense.nonce || '' );

			setBusy( true );
			showToast( text( 'workingLabel', 'Working…' ), '' );

			window.fetch( WCCRLicense.ajaxurl, {
				method:      'POST',
				credentials: 'same-origin',
				body:        data,
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					if ( ! payload || 'object' !== typeof payload || 'string' !== typeof payload.mensaje || ! payload.licencia ) {
						throw new Error( 'Unexpected answer' );
					}

					var license = payload.licencia;
					showToast( payload.mensaje, tone( license ) );

					// Open ↔ locked changes the whole screen (tabs and settings): reload.
					if ( !! license.abierto !== wasOpen ) {
						window.location.reload();
						return;
					}

					update( license );
					if ( 'activar' === action ) {
						var input = form.querySelector( 'input[name="clave_activacion"]' );
						if ( input && ! license.tieneClave ) {
							input.focus();
						}
					}
				} )
				.catch( function () {
					showToast( text( 'errorLabel', 'Error' ), 'error' );
				} )
				.finally( function () {
					setBusy( false );
				} );
		}

		container.addEventListener( 'submit', function ( event ) {
			var form   = event.target;
			var action = form && form.getAttribute ? form.getAttribute( 'data-wccr-lic-action' ) : '';
			if ( ! action ) {
				return;
			}

			event.preventDefault();

			if ( busy ) {
				return;
			}

			if ( 'desactivar' === action && ! window.confirm( text( 'deactivateConfirm', 'Deactivate the license?' ) ) ) {
				return;
			}

			if ( 'olvidar' === action && ! window.confirm( text( 'forgetConfirm', 'Remove the key from this site?' ) ) ) {
				return;
			}

			send( form, action );
		} );
	}() );

}() );
