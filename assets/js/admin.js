/**
 * Lease Pricing repeater — vanilla JS, no jQuery dependency.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var panel = document.getElementById( 'lease_pricing_data' );

		if ( ! panel ) {
			return;
		}

		var rowsBody  = document.getElementById( 'wclp-lease-pricing-rows' );
		var addButton = document.getElementById( 'wclp-add-pricing-row' );
		var template  = document.getElementById( 'wclp-row-template' );
		var rowIndex  = rowsBody.querySelectorAll( 'tr.wclp-pricing-row' ).length;

		/**
		 * Shows/hides the Months cell depending on the selected pricing type.
		 *
		 * @param {HTMLSelectElement} select The pricing type <select> that changed.
		 */
		function toggleMonths( select ) {
			var row    = select.closest( 'tr' );
			var months = row ? row.querySelector( '.wclp-col-months' ) : null;

			if ( ! months ) {
				return;
			}

			months.classList.toggle( 'wclp-hidden', 'rent' !== select.value );
		}

		addButton.addEventListener( 'click', function () {
			var html    = template.innerHTML.split( '__INDEX__' ).join( rowIndex );
			var wrapper = document.createElement( 'tbody' );

			wrapper.innerHTML = html.trim();
			rowsBody.appendChild( wrapper.firstElementChild );
			rowIndex++;
		} );

		rowsBody.addEventListener( 'click', function ( event ) {
			if ( ! event.target.classList.contains( 'wclp-remove-row' ) ) {
				return;
			}

			var row = event.target.closest( 'tr' );

			if ( row ) {
				row.parentNode.removeChild( row );
			}
		} );

		rowsBody.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'wclp-pricing-type' ) ) {
				toggleMonths( event.target );
			}
		} );
	} );
}() );
