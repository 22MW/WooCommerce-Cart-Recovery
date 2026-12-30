/*
 * Cart Recovery: behaviour of the screens built with the 22MW Admin Kit (22mw-admin-kit/README.md).
 * No jQuery. Everything goes through vfKit (window, messages and AJAX). Texts and screen pieces come
 * from the server, already translated and built. It loads in the head, so the delegated listeners work
 * from the first paint; whatever looks for elements of the page waits for DOMContentLoaded.
 */
( function () {
	'use strict';

	var kit = window.vfKit;
	if ( ! kit ) {
		return;
	}

	/* ---------- Documentation, in the kit side panel ---------- */
	// The documents come in <template data-wccr-doc-template="file.md">. A link to another document
	// changes the panel content and "Back" returns to the previous one.
	var docs = { title: '', back: '', trail: [], switching: false };

	function showDoc( file, anchor ) {
		var template = document.querySelector( 'template[data-wccr-doc-template="' + file + '"]' );
		if ( ! template ) {
			return false;
		}
		var content = document.createElement( 'div' );
		content.appendChild( template.content.cloneNode( true ) );
		var buttons = [];
		if ( docs.trail.length > 1 ) {
			buttons.push( {
				label: docs.back,
				onClick: function () {
					docs.trail.pop();
					var prev = docs.trail.pop();
					openDoc( prev.file, prev.anchor );
					return false;
				}
			} );
		}
		var body = kit.modal.open( {
			title: docs.title,
			content: content,
			side: true,
			buttons: buttons.length ? buttons : false,
			onClose: function () {
				if ( ! docs.switching ) {
					docs.trail = [];
				}
			}
		} );
		if ( anchor ) {
			var target = body.querySelector( '[id="wccr-doc-' + anchor + '"]' );
			if ( target ) {
				target.scrollIntoView( { block: 'start' } );
			}
		}
		return true;
	}

	function openDoc( file, anchor ) {
		docs.trail.push( { file: file, anchor: anchor || '' } );
		docs.switching = true; // Opening another document closes the panel first: it is not leaving the documentation.
		var ok = showDoc( file, anchor || '' );
		docs.switching = false;
		if ( ! ok ) {
			docs.trail.pop();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '[data-wccr-doc-open]' );
		if ( t ) {
			e.preventDefault();
			docs.title = t.getAttribute( 'data-wccr-doc-title' ) || '';
			docs.back = t.getAttribute( 'data-wccr-doc-back' ) || '';
			var first = t.getAttribute( 'data-wccr-doc-open' );
			var start = function () {
				docs.trail = [];
				openDoc( first, '' );
			};
			// The button is painted before the documents, at the end of the screen, are parsed.
			if ( 'loading' === document.readyState ) {
				document.addEventListener( 'DOMContentLoaded', start, { once: true } );
			} else {
				start();
			}
			return;
		}
		// A link to another document, or to a heading, inside the panel.
		t = e.target.closest( '.vf-modal [data-wccr-doc-link], .vf-modal [data-wccr-doc-anchor]' );
		if ( t ) {
			e.preventDefault();
			var file = t.getAttribute( 'data-wccr-doc-link' );
			var anchor = t.getAttribute( 'data-wccr-doc-anchor' ) || '';
			if ( file ) {
				openDoc( file, anchor );
				return;
			}
			var target = t.closest( '.vf-modal' ).querySelector( '[id="wccr-doc-' + anchor + '"]' );
			if ( target ) {
				target.scrollIntoView( { block: 'start' } );
			}
		}
	} );
}() );

/* ---------- License without reloading ---------- */
// <div data-wccr-license='datosScript() + card, cardNonce, abierto'> wraps the status card. Each button stays in its
// admin-post form (it works without JavaScript); here it is sent by AJAX in "as is" mode. One action at a time, with
// every button waiting until the end. The message comes as is, with the colour of the license (not of ok). If
// "abierto" changes, the screen reloads (the side menu appears or goes away) and the message is shown afterwards; if not,
// the server returns the card already built and it is swapped without reloading.
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var kit = window.vfKit;
	if ( ! kit ) {
		return;
	}

	var KEY = 'wccrLicenseToast';
	var DANGER = [ 'caducada', 'revocada', 'no_valida' ];

	// Message of an action that reloaded the screen.
	try {
		var saved = window.sessionStorage.getItem( KEY );
		if ( saved ) {
			window.sessionStorage.removeItem( KEY );
			saved = JSON.parse( saved );
			if ( saved && saved.text ) {
				kit.toast( saved.text, saved.type );
			}
		}
	} catch ( err ) {
		// No session storage: no pending message.
	}

	var box = document.querySelector( '[data-wccr-license]' );
	if ( ! box ) {
		return;
	}
	var cfg = {};
	try {
		cfg = JSON.parse( box.getAttribute( 'data-wccr-license' ) || '{}' );
	} catch ( err ) {
		cfg = {};
	}
	if ( ! cfg.acciones || ! cfg.nonce ) {
		return;
	}
	var running = false;

	// Red if expired, revoked or not valid; green if active; orange if open and not checked; the rest, neutral.
	function tone( lic ) {
		var tag = lic && lic.etiqueta;
		if ( DANGER.indexOf( tag ) !== -1 ) {
			return 'error';
		}
		if ( tag === 'activa' ) {
			return 'success';
		}
		return tag === 'sin_comprobar' ? 'warning' : '';
	}
	function lock( on ) {
		box.querySelectorAll( 'button' ).forEach( function ( b ) {
			kit.loading( b, on );
		} );
	}
	function reloadWith( text, type ) {
		try {
			window.sessionStorage.setItem( KEY, JSON.stringify( { text: text, type: type } ) );
		} catch ( err ) {
			// The message is lost.
		}
		window.location.reload();
	}

	box.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		var field = form.querySelector( 'input[name="action"]' );
		var action = '';
		Object.keys( cfg.acciones ).forEach( function ( k ) {
			if ( field && cfg.acciones[ k ] === field.value ) {
				action = k;
			}
		} );
		if ( ! action ) {
			return; // Not a license form: normal submit.
		}
		e.preventDefault();
		if ( running ) {
			return;
		}
		running = true;
		var data = new FormData( form );
		lock( true );
		kit.ajax( cfg.acciones[ action ], data, { raw: true, nonce: cfg.nonce, quiet: true } ).then( function ( res ) {
			var body = res.body && typeof res.body === 'object' ? res.body : null;
			var lic = body && body.licencia ? body.licencia : null;
			var text = body && typeof body.mensaje === 'string' && body.mensaje !== '' ? body.mensaje : kit.labels.error;
			if ( ! lic ) {
				// No license answer (expired nonce, server down): the buttons come back.
				lock( false );
				running = false;
				kit.toast( text, 'error' );
				return;
			}
			var type = tone( lic );
			if ( !! lic.abierto !== !! cfg.abierto ) {
				reloadWith( text, type );
				return;
			}
			kit.toast( text, type );
			// The card, already built by the server (the buttons keep waiting until it is swapped).
			return kit.ajax( cfg.card, { nonce: cfg.cardNonce, mensaje: body.mensaje || '' }, { quiet: true } ).then( function ( card ) {
				if ( ! card || typeof card.html !== 'string' || !! card.abierto !== !! cfg.abierto ) {
					reloadWith( text, type );
					return;
				}
				box.innerHTML = card.html;
				// Status dot of the header: with the admin locked, red only for an expired, revoked or not valid license.
				var brand = document.querySelector( '.vf-app__brand' );
				if ( brand && ! cfg.abierto ) {
					brand.classList.toggle( 'vf-app__brand--error', !! card.peligro );
				}
				running = false;
			}, function () {
				reloadWith( text, type );
			} );
		}, function () {
			// No connection.
			lock( false );
			running = false;
			kit.toast( kit.labels.error, 'error' );
		} );
	} );
} );

/* ---------- Settings: exclusions (kit picker) and translated texts ---------- */
// Each picker sits in a [data-wccr-exclusions="ajax_action"] group, with the nonce, the name of
// the hidden fields, the texts and a <template data-wccr-chip-template> holding an empty chip.
// The kit draws the picker; the search, the chips and the hidden fields are the plugin's.
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var kit = window.vfKit;
	if ( ! kit ) {
		return;
	}

	function form( group ) {
		return group.closest( 'form' );
	}

	// Tell the save bar something changed (a hidden field does not fire events by itself).
	function changed( group ) {
		var f = form( group );
		if ( f ) {
			f.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}

	function selected( group, id ) {
		return !! group.querySelector( '.vf-picker [data-vf-chip="' + String( id ) + '"]' );
	}

	function hideList( group ) {
		var list = group.querySelector( '.vf-picker__list' );
		if ( list ) {
			list.hidden = true;
			list.textContent = '';
		}
	}

	function showMessage( group, text ) {
		var list = group.querySelector( '.vf-picker__list' );
		var li = document.createElement( 'li' );
		li.setAttribute( 'aria-disabled', 'true' );
		li.textContent = text;
		list.textContent = '';
		list.appendChild( li );
		list.hidden = false;
	}

	function add( group, id, label ) {
		var template = group.querySelector( 'template[data-wccr-chip-template]' );
		var chip = template ? template.content.querySelector( '.vf-chip' ) : null;
		var input = group.querySelector( '.vf-picker__input' );
		if ( ! chip || ! input || selected( group, id ) ) {
			return;
		}
		chip = chip.cloneNode( true );
		chip.setAttribute( 'data-vf-chip', String( id ) );
		// The chip of the template has no text: only its remove button.
		chip.insertBefore( document.createTextNode( label ), chip.firstChild );
		input.parentNode.insertBefore( chip, input );

		var hidden = document.createElement( 'input' );
		hidden.type = 'hidden';
		hidden.name = group.getAttribute( 'data-wccr-name' );
		hidden.value = String( id );
		group.appendChild( hidden );
		changed( group );
	}

	function remove( group, chip ) {
		var id = chip.getAttribute( 'data-vf-chip' );
		group.querySelectorAll( 'input[type="hidden"]' ).forEach( function ( hidden ) {
			if ( hidden.name === group.getAttribute( 'data-wccr-name' ) && hidden.value === id ) {
				hidden.remove();
			}
		} );
		chip.remove();
		changed( group );
	}

	function search( group, term ) {
		var list = group.querySelector( '.vf-picker__list' );
		var asked = String( term );
		group._wccrTerm = asked;
		if ( asked.length < 2 ) {
			hideList( group );
			return;
		}
		showMessage( group, group.getAttribute( 'data-wccr-searching' ) || '' );
		kit.ajax( group.getAttribute( 'data-wccr-exclusions' ), { term: asked }, { nonce: group.getAttribute( 'data-wccr-nonce' ), quiet: true } ).then( function ( items ) {
			if ( group._wccrTerm !== asked ) {
				return; // An older answer.
			}
			items = Array.isArray( items ) ? items.filter( function ( item ) {
				return ! selected( group, item.id );
			} ) : [];
			if ( ! items.length ) {
				showMessage( group, group.getAttribute( 'data-wccr-empty' ) || '' );
				return;
			}
			list.textContent = '';
			items.forEach( function ( item ) {
				var li = document.createElement( 'li' );
				li.tabIndex = 0;
				li.setAttribute( 'role', 'option' );
				li.setAttribute( 'data-wccr-id', String( item.id ) );
				li.textContent = String( item.label );
				list.appendChild( li );
			} );
			list.hidden = false;
		}, function () {
			if ( group._wccrTerm === asked ) {
				showMessage( group, kit.labels.error );
			}
		} );
	}

	function choose( group, li ) {
		var input = group.querySelector( '.vf-picker__input' );
		add( group, li.getAttribute( 'data-wccr-id' ), li.textContent );
		hideList( group );
		if ( input ) {
			input.value = '';
			input.focus();
		}
	}

	document.querySelectorAll( '[data-wccr-exclusions]' ).forEach( function ( group ) {
		var input = group.querySelector( '.vf-picker__input' );
		if ( ! input ) {
			return;
		}
		// Typing a search is not a change of the settings: the save bar must not see it.
		[ 'input', 'change' ].forEach( function ( type ) {
			input.addEventListener( type, function ( event ) {
				event.stopPropagation();
				if ( 'input' === type ) {
					window.clearTimeout( group._wccrTimer );
					group._wccrTimer = window.setTimeout( function () {
						search( group, input.value.trim() );
					}, 300 );
				}
			} );
		} );
		input.addEventListener( 'keydown', function ( event ) {
			var first = group.querySelector( '.vf-picker__list li[data-wccr-id]' );
			if ( 'Enter' === event.key ) {
				event.preventDefault(); // Never sends the settings form.
				if ( first ) {
					choose( group, first );
				}
			} else if ( 'ArrowDown' === event.key && first ) {
				event.preventDefault();
				first.focus();
			} else if ( 'Escape' === event.key ) {
				hideList( group );
			}
		} );
		group.addEventListener( 'click', function ( event ) {
			var li = event.target.closest( '.vf-picker__list li[data-wccr-id]' );
			var x = event.target.closest( '[data-vf-chip-remove]' );
			if ( li ) {
				choose( group, li );
			} else if ( x && x.closest( '.vf-chip' ) ) {
				event.preventDefault();
				remove( group, x.closest( '.vf-chip' ) );
			}
		} );
		group.addEventListener( 'keydown', function ( event ) {
			var li = event.target.closest ? event.target.closest( '.vf-picker__list li[data-wccr-id]' ) : null;
			if ( ! li ) {
				return;
			}
			if ( 'Enter' === event.key || ' ' === event.key ) {
				event.preventDefault();
				choose( group, li );
			} else if ( 'ArrowDown' === event.key && li.nextElementSibling ) {
				event.preventDefault();
				li.nextElementSibling.focus();
			} else if ( 'ArrowUp' === event.key ) {
				event.preventDefault();
				( li.previousElementSibling || input ).focus();
			} else if ( 'Escape' === event.key ) {
				hideList( group );
				input.focus();
			}
		} );
	} );

	// A click outside an open list closes it.
	document.addEventListener( 'click', function ( event ) {
		document.querySelectorAll( '[data-wccr-exclusions]' ).forEach( function ( group ) {
			if ( ! group.contains( event.target ) ) {
				hideList( group );
			}
		} );
	} );

	// "Reset to translated defaults": the kit asks, sends and shows the message; the texts go in here.
	document.addEventListener( 'vf:ajax:done', function ( event ) {
		var detail = event.detail || {};
		var box = event.target.closest ? event.target.closest( '[data-wccr-step-texts]' ) : null;
		if ( 'wccr_reset_step_locale' !== detail.action || ! box || ! detail.data ) {
			return;
		}
		[ 'subject', 'body' ].forEach( function ( key ) {
			var field = box.querySelector( '[data-wccr-field="' + key + '"]' );
			if ( field && 'string' === typeof detail.data[ key ] ) {
				field.value = detail.data[ key ];
				field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
	} );
} );
