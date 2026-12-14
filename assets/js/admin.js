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

	/**
	 * Ask for confirmation before activating the WooCommerce order cleanup. The server
	 * ignores the request unless the hidden field says the dialog was accepted.
	 *
	 * @param {SubmitEvent} event Browser submit event.
	 * @return {void}
	 */
	function handleCleanupSubmit( event ) {
		var form = event.target.closest( '.wccr-order-cleanup-form' );
		if ( ! form ) {
			return;
		}

		if ( ! window.confirm( getLabel( 'cleanupConfirm', 'Activate 30 days? WooCommerce will move old unpaid orders to the trash, including those that already exist.' ) ) ) {
			event.preventDefault();
			return;
		}

		form.querySelector( 'input[name="wccr_order_cleanup_confirmed"]' ).value = '1';
	}

	/**
	 * Activate one locale tab and its matching panel.
	 *
	 * @param {HTMLElement} button Selected tab button.
	 * @return {void}
	 */
	function activateLocaleTab( button ) {
		var locale = button.getAttribute( 'data-locale-tab' );
		var container = button.closest( '.wccr-settings-layout' );

		if ( ! locale || ! container ) {
			return;
		}

		container.querySelectorAll( '.wccr-locale-tabs__button' ).forEach( function ( item ) {
			var isActive = item === button;
			item.classList.toggle( 'is-active', isActive );
			item.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
		} );

		container.querySelectorAll( '.wccr-locale-tabs__panel' ).forEach( function ( panel ) {
			var isActive = panel.getAttribute( 'data-locale-panel' ) === locale;
			panel.classList.toggle( 'is-active', isActive );
		} );
	}

	/**
	 * Handle delegated click events for locale tab buttons.
	 *
	 * @param {MouseEvent} event Browser click event.
	 * @return {void}
	 */
	function handleLocaleTabClick( event ) {
		var button = event.target.closest( '.wccr-locale-tabs__button' );
		if ( ! button ) {
			return;
		}

		activateLocaleTab( button );
	}

	/**
	 * Toggle email step visibility inside one recovery card.
	 *
	 * @param {MouseEvent} event Browser click event.
	 * @return {void}
	 */
	function handleEmailToggleClick( event ) {
		var button = event.target.closest( '.wccr-email-toggle' );
		var targetId;
		var panel;
		var isExpanded;

		if ( ! button ) {
			return;
		}

		targetId = button.getAttribute( 'data-target' );
		panel = targetId ? document.getElementById( targetId ) : null;
		if ( ! panel ) {
			return;
		}

		isExpanded = button.getAttribute( 'aria-expanded' ) === 'true';
		button.setAttribute( 'aria-expanded', isExpanded ? 'false' : 'true' );
		button.textContent = isExpanded ? getLabel( 'showEmailsLabel', 'View email details' ) : getLabel( 'hideEmailsLabel', 'Hide email details' );
		panel.hidden = isExpanded;
	}

	/**
	 * Build one selected exclusion chip.
	 *
	 * @param {string} inputName Hidden input name.
	 * @param {Object} item      Selected item.
	 * @return {HTMLElement}
	 */
	function buildExclusionChip( inputName, item ) {
		var chip = document.createElement( 'span' );
		var label = document.createElement( 'span' );
		var remove = document.createElement( 'button' );
		var input = document.createElement( 'input' );

		chip.className = 'wccr-exclusion-chip';
		chip.setAttribute( 'data-id', String( item.id ) );

		label.className = 'wccr-exclusion-chip__label';
		label.textContent = item.label;

		remove.type = 'button';
		remove.className = 'wccr-exclusion-chip__remove';
		remove.setAttribute( 'aria-label', 'Remove exclusion' );
		remove.textContent = '×';

		input.type = 'hidden';
		input.name = inputName;
		input.value = String( item.id );

		chip.appendChild( label );
		chip.appendChild( remove );
		chip.appendChild( input );

		return chip;
	}

	/**
	 * Hide results for one exclusion field.
	 *
	 * @param {HTMLElement} field Field wrapper.
	 * @return {void}
	 */
	function hideExclusionResults( field ) {
		var results = field.querySelector( '.wccr-exclusion-field__results' );
		if ( ! results ) {
			return;
		}

		results.innerHTML = '';
		results.hidden = true;
	}

	/**
	 * Render result buttons for one exclusion search.
	 *
	 * @param {HTMLElement} field   Field wrapper.
	 * @param {Array}       results Result items.
	 * @return {void}
	 */
	function renderExclusionResults( field, results ) {
		var resultsBox = field.querySelector( '.wccr-exclusion-field__results' );
		var selected = field.querySelector( '.wccr-exclusion-field__selected' );
		var inputName = field.getAttribute( 'data-input-name' );

		if ( ! resultsBox || ! selected || ! inputName ) {
			return;
		}

		resultsBox.innerHTML = '';

		if ( ! results.length ) {
			resultsBox.textContent = getLabel( 'noResultsLabel', 'No matches found.' );
			resultsBox.hidden = false;
			return;
		}

		results.forEach( function ( item ) {
			var button;

			if ( selected.querySelector( '[data-id="' + item.id + '"]' ) ) {
				return;
			}

			button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'wccr-exclusion-field__result';
			button.textContent = item.label;
			button.setAttribute( 'data-id', String( item.id ) );
			button.setAttribute( 'data-label', item.label );
			resultsBox.appendChild( button );
		} );

		resultsBox.hidden = ! resultsBox.childNodes.length;
	}

	/**
	 * Fetch autocomplete matches for one exclusion field.
	 *
	 * @param {HTMLInputElement} input Search input.
	 * @return {void}
	 */
	function fetchExclusionResults( input ) {
		var field = input.closest( '.wccr-exclusion-field' );
		var type = field ? field.getAttribute( 'data-type' ) : '';
		var action = 'products' === type ? 'wccr_search_excluded_products' : 'wccr_search_excluded_terms';
		var term = input.value.trim();
		var resultsBox = field ? field.querySelector( '.wccr-exclusion-field__results' ) : null;

		if ( ! field || ! resultsBox ) {
			return;
		}

		if ( term.length < 2 ) {
			hideExclusionResults( field );
			return;
		}

		resultsBox.hidden = false;
		resultsBox.textContent = getLabel( 'searchingLabel', 'Searching…' );

		window.fetch(
			WCCRAdminI18n.ajaxUrl + '?action=' + encodeURIComponent( action ) + '&nonce=' + encodeURIComponent( WCCRAdminI18n.exclusionNonce ) + '&term=' + encodeURIComponent( term ),
			{ credentials: 'same-origin' }
		)
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				renderExclusionResults( field, payload && payload.success && Array.isArray( payload.data ) ? payload.data : [] );
			} )
			.catch( function () {
				hideExclusionResults( field );
			} );
	}

	/**
	 * Handle search input for exclusion fields.
	 *
	 * @param {InputEvent} event Browser input event.
	 * @return {void}
	 */
	function handleExclusionSearchInput( event ) {
		var input = event.target.closest( '.wccr-exclusion-field__search' );
		if ( ! input ) {
			return;
		}

		window.clearTimeout( input._wccrTimer );
		input._wccrTimer = window.setTimeout( function () {
			fetchExclusionResults( input );
		}, 180 );
	}

	/**
	 * Handle clicks on exclusion search results and remove buttons.
	 *
	 * @param {MouseEvent} event Browser click event.
	 * @return {void}
	 */
	function handleExclusionFieldClick( event ) {
		var remove = event.target.closest( '.wccr-exclusion-chip__remove' );
		var result = event.target.closest( '.wccr-exclusion-field__result' );
		var field;
		var selected;
		var input;

		if ( remove ) {
			remove.closest( '.wccr-exclusion-chip' ).remove();
			if ( typeof WCCRSettingsSaver !== 'undefined' ) {
				WCCRSettingsSaver.triggerSave();
			}
			return;
		}

		if ( ! result ) {
			return;
		}

		field = result.closest( '.wccr-exclusion-field' );
		selected = field ? field.querySelector( '.wccr-exclusion-field__selected' ) : null;
		input = field ? field.querySelector( '.wccr-exclusion-field__search' ) : null;

		if ( ! field || ! selected ) {
			return;
		}

		selected.appendChild(
			buildExclusionChip(
				field.getAttribute( 'data-input-name' ),
				{
					id: result.getAttribute( 'data-id' ),
					label: result.getAttribute( 'data-label' )
				}
			)
		);

		if ( input ) {
			input.value = '';
		}

		if ( typeof WCCRSettingsSaver !== 'undefined' ) {
			WCCRSettingsSaver.triggerSave();
		}

		hideExclusionResults( field );
	}

	/**
	 * Handle clicks on email sub-tab buttons inside a locale panel.
	 *
	 * @param {MouseEvent} event Browser click event.
	 * @return {void}
	 */
	function handleEmailTabClick( event ) {
		var button = event.target.closest( '.wccr-email-tabs__button' );
		if ( ! button || button.disabled ) {
			return;
		}

		var step  = button.getAttribute( 'data-email-tab' );
		var panel = button.closest( '.wccr-locale-tabs__panel' );
		if ( ! step || ! panel ) {
			return;
		}

		panel.querySelectorAll( '.wccr-email-tabs__button' ).forEach( function ( btn ) {
			var isActive = btn === button;
			btn.classList.toggle( 'is-active', isActive );
			btn.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
		} );

		panel.querySelectorAll( '.wccr-email-tabs__panel' ).forEach( function ( pane ) {
			pane.classList.toggle( 'is-active', pane.getAttribute( 'data-email-panel' ) === step );
		} );
	}

	/**
	 * Sync disabled state of email tab buttons across all locale panels
	 * based on the enabled switch for each step.
	 *
	 * @param {HTMLFormElement} form The settings form.
	 * @return {void}
	 */
	function updateEmailTabStates( form ) {
		[ 1, 2, 3 ].forEach( function ( step ) {
			var checkbox = form.querySelector( 'input[name="steps[' + step + '][enabled]"]' );
			var isEnabled = checkbox ? checkbox.checked : false;

			form.querySelectorAll( '.wccr-email-tabs__button[data-step="' + step + '"]' ).forEach( function ( btn ) {
				btn.disabled = ! isEnabled;
				btn.classList.toggle( 'wccr-email-tab--disabled', ! isEnabled );

				// If the active tab gets disabled, activate tab 1 instead.
				if ( ! isEnabled && btn.classList.contains( 'is-active' ) ) {
					var panel = btn.closest( '.wccr-locale-tabs__panel' );
					if ( panel ) {
						var firstBtn = panel.querySelector( '.wccr-email-tabs__button[data-step="1"]' );
						if ( firstBtn ) {
							firstBtn.click();
						}
					}
				}
			} );
		} );
	}

	/**
	 * Handle clicks on "Reset to translated defaults" buttons.
	 */
	function handleResetClick( event ) {
		var button = event.target.closest( '.wccr-reset-translation' );
		if ( ! button ) {
			return;
		}

		var step   = button.getAttribute( 'data-step' );
		var locale = button.getAttribute( 'data-locale' );
		if ( ! step || ! locale ) {
			return;
		}

		var originalLabel = typeof WCCRAdminI18n !== 'undefined' && WCCRAdminI18n.resetLabel
			? WCCRAdminI18n.resetLabel
			: button.textContent;
		var resettingLabel = typeof WCCRAdminI18n !== 'undefined' && WCCRAdminI18n.resettingLabel
			? WCCRAdminI18n.resettingLabel
			: originalLabel;

		button.disabled     = true;
		button.textContent  = resettingLabel;

		var body = new window.FormData();
		body.append( 'action', 'wccr_reset_step_locale' );
		body.append( 'nonce',  WCCRAdminI18n.resetNonce );
		body.append( 'step',   step );
		body.append( 'locale', locale );

		window.fetch( WCCRAdminI18n.ajaxUrl, {
			method:      'POST',
			credentials: 'same-origin',
			body:        body
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( payload && payload.success && payload.data ) {
					var card    = button.closest( '.wccr-card' );
					var subject = card ? card.querySelector( '[name*="[subject]"]' ) : null;
					var bodyEl  = card ? card.querySelector( '[name*="[body]"]' ) : null;
					if ( subject ) {
						subject.value = payload.data.subject || '';
					}
					if ( bodyEl ) {
						bodyEl.value = payload.data.body || '';
					}
				}
			} )
			.catch( function () {
				// Silent fail — keep existing values.
			} )
			.finally( function () {
				button.disabled    = false;
				button.textContent = originalLabel;
			} );
	}

	document.addEventListener( 'click', handleCopyClick );
	document.addEventListener( 'click', handleLocaleTabClick );
	document.addEventListener( 'click', handleEmailToggleClick );
	document.addEventListener( 'click', handleExclusionFieldClick );
	document.addEventListener( 'click', handleResetClick );
	document.addEventListener( 'click', handleEmailTabClick );
	document.addEventListener( 'input', handleExclusionSearchInput );
	document.addEventListener( 'submit', handleDeleteSubmit );
	document.addEventListener( 'submit', handleCleanupSubmit );

	/* ─────────────────────────────────────────────────────────────
	 * Floating notification (toast), shared by every module.
	 * ───────────────────────────────────────────────────────────── */

	/** @type {HTMLElement|null} */
	var toast = null;

	/** @type {number|null} */
	var toastTimer = null;

	/**
	 * Create and insert the toast element once.
	 *
	 * @return {HTMLElement}
	 */
	function getToast() {
		if ( toast ) {
			return toast;
		}
		toast = document.createElement( 'div' );
		toast.className = 'wccr-toast';
		toast.setAttribute( 'aria-live', 'polite' );
		document.body.appendChild( toast );
		return toast;
	}

	/**
	 * Show a toast message. Longer messages stay a little longer on screen.
	 *
	 * @param {string} message Text to display.
	 * @param {'success'|'error'|''} type  Visual variant.
	 * @return {void}
	 */
	function showToast( message, type ) {
		var el = getToast();
		clearTimeout( toastTimer );
		el.textContent = message;
		el.className = 'wccr-toast show' + ( type ? ' ' + type : '' );
		toastTimer = setTimeout( function () {
			el.className = 'wccr-toast';
		}, Math.max( 2200, Math.min( 8000, message.length * 60 ) ) );
	}

	/* ─────────────────────────────────────────────────────────────
	 * WCCRSettingsSaver
	 * Handles auto-save of #wccr-settings-form via AJAX with
	 * debounce and a toast notification. No submit button needed.
	 * ───────────────────────────────────────────────────────────── */

	/**
	 * Auto-save module for the plugin settings form.
	 *
	 * @namespace WCCRSettingsSaver
	 */
	var WCCRSettingsSaver = ( function () {

		/** @type {HTMLFormElement|null} */
		var form = document.getElementById( 'wccr-settings-form' );

		/**
		 * Return a debounced version of fn.
		 *
		 * @param {Function} fn    Original function.
		 * @param {number}   delay Milliseconds to wait.
		 * @return {Function}
		 */
		function debounce( fn, delay ) {
			var timer;
			return function () {
				clearTimeout( timer );
				timer = setTimeout( fn, delay );
			};
		}

		/**
		 * Serialize the settings form and POST it to admin-ajax.php.
		 *
		 * @return {void}
		 */
		function saveSettings() {
			if ( ! form || typeof WCCRAdminI18n === 'undefined' ) {
				return;
			}

			var data = new window.FormData( form );
			data.set( 'action', 'wccr_save_settings' );
			data.set( 'nonce',  WCCRAdminI18n.saveNonce );

			showToast( WCCRAdminI18n.savingLabel || 'Saving…', '' );

			window.fetch( WCCRAdminI18n.ajaxUrl, {
				method:      'POST',
				credentials: 'same-origin',
				body:        data,
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					if ( payload && payload.success ) {
						showToast( WCCRAdminI18n.savedLabel || 'Saved', 'success' );
					} else {
						showToast( WCCRAdminI18n.saveErrorLabel || 'Error saving', 'error' );
					}
				} )
				.catch( function () {
					showToast( WCCRAdminI18n.saveErrorLabel || 'Error saving', 'error' );
				} );
		}

		/**
		 * Toggle the disabled visual state of a step card based on its switch.
		 *
		 * @param {HTMLInputElement} checkbox The enabled checkbox/switch input.
		 * @return {void}
		 */
		function updateStepCardState( checkbox ) {
			var card = checkbox.closest( '.wccr-card' );
			if ( ! card ) {
				return;
			}
			card.classList.toggle( 'wccr-step-card--disabled', ! checkbox.checked );
		}

		/**
		 * Handle change events on the settings form.
		 *
		 * @param {Event} event DOM change event.
		 * @return {void}
		 */
		function handleFormChange( event ) {
			var target = event.target;

			// Fields that belong to another form (the order cleanup periods) are never autosaved.
			if ( target && target.form && target.form !== form ) {
				return;
			}

			// Update step card visual state when its switch changes.
			if ( target && target.type === 'checkbox' && target.name && target.name.indexOf( '[enabled]' ) !== -1 ) {
				updateStepCardState( target );
				updateEmailTabStates( form );
			}

			debouncedSave();
		}

		var debouncedSave = debounce( saveSettings, 600 );

		/**
		 * Initialise: attach listener and set initial card states.
		 *
		 * @return {void}
		 */
		function init() {
			if ( ! form ) {
				return;
			}

			// Set initial disabled state for each step card.
			form.querySelectorAll( 'input[type="checkbox"][name*="[enabled]"]' ).forEach( function ( cb ) {
				updateStepCardState( cb );
			} );

			updateEmailTabStates( form );
			form.addEventListener( 'change', handleFormChange );
		}

		return { init: init, triggerSave: debouncedSave };
	}() );

	WCCRSettingsSaver.init();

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
