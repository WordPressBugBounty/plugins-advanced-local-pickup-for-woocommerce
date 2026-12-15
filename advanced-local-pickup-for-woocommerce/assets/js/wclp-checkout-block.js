/**
 * ALP Free — WooCommerce Checkout Block integration.
 *
 * Renders the default pickup location details (server-rendered HTML from
 * the pickup-instruction template) under the shipping options in the
 * Checkout Block whenever a local pickup shipping method is selected.
 *
 * Hand-written against the global wp/wc packages — no build step.
 */
( function ( wp, wc ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! wc || ! wc.blocksCheckout || ! wc.wcSettings ) {
		return;
	}

	var el                    = wp.element.createElement;
	var registerPlugin        = wp.plugins.registerPlugin;
	var OrderShippingPackages = wc.blocksCheckout.ExperimentalOrderShippingPackages;
	var useSelect             = wp.data.useSelect;

	var settings = wc.wcSettings.getSetting( 'advanced-local-pickup-for-woocommerce_data', {} );

	// Classic zone method + the block checkout's native pickup method.
	var PICKUP_METHOD_IDS = [ 'local_pickup', 'pickup_location' ];

	if ( ! OrderShippingPackages || ! settings || ! settings.hasLocation || ! settings.instructionHtml ) {
		return;
	}

	function isPickupSelected( shippingRates ) {
		if ( ! Array.isArray( shippingRates ) ) {
			return false;
		}
		for ( var i = 0; i < shippingRates.length; i++ ) {
			var rates = shippingRates[ i ] && shippingRates[ i ].shipping_rates;
			if ( ! Array.isArray( rates ) ) {
				continue;
			}
			for ( var j = 0; j < rates.length; j++ ) {
				if ( rates[ j ] && rates[ j ].selected && PICKUP_METHOD_IDS.indexOf( rates[ j ].method_id ) !== -1 ) {
					return true;
				}
			}
		}
		return false;
	}

	function PickupDetails( props ) {
		var showDetails = useSelect( function ( select ) {
			var store = select( 'wc/store/cart' );
			if ( ! store || ! store.getCartData ) {
				return false;
			}
			var cart = store.getCartData();
			return isPickupSelected( cart && cart.shippingRates );
		}, [] );

		// The slot also fills on the Cart block; only render at checkout
		// (classic free behaviour shows nothing on the cart page).
		if ( props && 'woocommerce/cart' === props.context ) {
			return null;
		}

		if ( ! showDetails ) {
			return null;
		}

		return el( 'div', {
			className: 'wclp-block-pickup-details',
			// Server-rendered by templates/myaccount/pickup-instruction.php.
			dangerouslySetInnerHTML: { __html: settings.instructionHtml }
		} );
	}

	registerPlugin( 'wclp-pickup-details', {
		render: function () {
			return el( OrderShippingPackages, null, el( PickupDetails, null ) );
		},
		scope: 'woocommerce-checkout'
	} );
} )( window.wp, window.wc );
