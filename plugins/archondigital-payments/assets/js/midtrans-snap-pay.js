( function () {
	'use strict';

	var config = window.archondigitalMidtransPay || {};
	var payButton = document.getElementById( 'ad-midtrans-pay-button' );

	function openSnapPopup() {
		if ( typeof window.snap === 'undefined' || ! config.snapToken ) {
			if ( config.redirectUrl ) {
				window.location.assign( config.redirectUrl );
			}
			return;
		}

		window.snap.pay( config.snapToken, {
			onSuccess: function () {
				if ( config.returnUrl ) {
					window.location.assign( config.returnUrl );
				}
			},
			onPending: function () {
				if ( config.returnUrl ) {
					window.location.assign( config.returnUrl );
				}
			},
			onError: function () {
				if ( config.redirectUrl ) {
					window.location.assign( config.redirectUrl );
				}
			},
			onClose: function () {
				// Keep customer on order-pay page so they can retry or switch to hosted link.
			},
		} );
	}

	if ( payButton ) {
		payButton.addEventListener( 'click', openSnapPopup );
	}

	if ( document.readyState === 'complete' || document.readyState === 'interactive' ) {
		window.setTimeout( openSnapPopup, 250 );
	} else {
		document.addEventListener( 'DOMContentLoaded', function () {
			window.setTimeout( openSnapPopup, 250 );
		} );
	}
} )();
