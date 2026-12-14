/*
 * Cart Recovery: behaviour of the screens built with the 22MW Admin Kit (22mw-admin-kit/README.md).
 * No jQuery. Everything goes through vfKit (window, messages and AJAX). Texts and screen pieces come
 * from the server, already translated and built.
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
			docs.trail = [];
			openDoc( t.getAttribute( 'data-wccr-doc-open' ), '' );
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
// "abierto" changes, the screen reloads (the header buttons change) and the message is shown afterwards; if not,
// the server returns the card already built and it is swapped without reloading.
( function () {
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
}() );
