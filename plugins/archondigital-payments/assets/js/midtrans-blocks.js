( function () {
	'use strict';

	if (
		typeof window.wc === 'undefined' ||
		! window.wc.wcBlocksRegistry ||
		! window.wc.wcSettings ||
		typeof window.wp === 'undefined' ||
		! window.wp.element ||
		! window.wp.htmlEntities
	) {
		return;
	}

	var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
	var getSetting = window.wc.wcSettings.getSetting;
	var createElement = window.wp.element.createElement;
	var decodeEntities = window.wp.htmlEntities.decodeEntities;

	var settings = getSetting( 'archondigital_midtrans_data', {} );
	var label = decodeEntities( settings.title || 'Pembayaran Online (Midtrans Snap)' );
	var description = decodeEntities( settings.description || '' );
	var sandboxNote = settings.sandbox && settings.sandboxNote ? decodeEntities( settings.sandboxNote ) : '';

	var Label = function ( props ) {
		var PaymentMethodLabel = props && props.components ? props.components.PaymentMethodLabel : null;
		if ( PaymentMethodLabel ) {
			return createElement( PaymentMethodLabel, { text: label } );
		}
		return createElement( 'span', null, label );
	};

	var Content = function () {
		var children = [];
		if ( description ) {
			children.push( createElement( 'p', { key: 'desc', style: { margin: '0 0 8px' } }, description ) );
		}
		if ( sandboxNote ) {
			children.push(
				createElement(
					'p',
					{
						key: 'sandbox',
						style: {
							margin: '0',
							fontSize: '0.8125rem',
							fontWeight: 600,
							color: '#0e7490',
						},
					},
					sandboxNote
				)
			);
		}
		return createElement( 'div', { className: 'ad-midtrans-blocks-desc' }, children );
	};

	var features = Array.isArray( settings.supports ) && settings.supports.length > 0
		? settings.supports
		: [ 'products' ];

	registerPaymentMethod( {
		name: 'archondigital_midtrans',
		label: createElement( Label, null ),
		content: createElement( Content, null ),
		edit: createElement( Content, null ),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: label,
		supports: {
			features: features,
		},
	} );
} )();
