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
