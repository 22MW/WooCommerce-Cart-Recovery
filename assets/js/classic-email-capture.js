/**
 * Classic checkout: send the billing email once when the field changes. Nothing else is watched.
 */
( function () {
	'use strict';

	var field = document.getElementById( 'billing_email' );
	var last = '';

	if ( ! field || 'undefined' === typeof WCCRCheckoutCapture ) {
		return;
	}

	field.addEventListener( 'change', function () {
		var email = ( field.value || '' ).trim();
		var data;

		if ( ! email || email === last || email.indexOf( '@' ) < 1 ) {
			return;
		}

		last = email;
		data = new FormData();
		data.append( 'action', 'wccr_capture_checkout_contact' );
		data.append( 'nonce', WCCRCheckoutCapture.nonce );
		data.append( 'email', email );

		fetch( WCCRCheckoutCapture.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } ).catch( function () {} );
	} );
}() );
