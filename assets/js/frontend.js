/**
 * Lease/Purchase pricing box — vanilla JS, no jQuery dependency.
 *
 * Keeps the hidden "wclp_pricing_option" field (inside the add-to-cart form)
 * and the Add to Cart button label in sync with the selected pricing option.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var pricingBox = document.querySelector( '.wclp-pricing-box' );

		if ( ! pricingBox ) {
			return;
		}

		var hiddenInput     = document.getElementById( 'wclp_selected_pricing_option' );
		var addToCartButton = document.querySelector( '.single_add_to_cart_button' );
		var strings         = window.wclpFrontend || {};

		/**
		 * Applies a selected radio's option to the hidden field and button label.
		 *
		 * @param {HTMLInputElement} radio The selected pricing option radio.
		 */
		function applySelection( radio ) {
			if ( ! radio ) {
				return;
			}

			if ( hiddenInput ) {
				hiddenInput.value = radio.value;
			}

			if ( addToCartButton ) {
				var isRent = 'rent' === radio.getAttribute( 'data-type' );

				addToCartButton.textContent = isRent
					? ( strings.rentNowText || 'Rent Now' )
					: ( strings.buyNowText || 'Buy Now' );
			}
		}

		applySelection( pricingBox.querySelector( 'input[name="wclp_pricing_option"]:checked' ) );

		pricingBox.addEventListener( 'change', function ( event ) {
			if ( event.target && 'wclp_pricing_option' === event.target.name ) {
				applySelection( event.target );
			}
		} );
	} );
}() );
