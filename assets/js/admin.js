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

		var enableRentCheckbox = document.getElementById( 'wclp_enable_rent' );
		var enableRentBox       = panel.querySelector( '.wclp-enable-rent-box' );
		var enableRentStatus    = panel.querySelector( '.wclp-enable-rent-status' );

		if ( enableRentCheckbox && enableRentBox && enableRentStatus ) {
			enableRentCheckbox.addEventListener( 'change', function () {
				enableRentBox.classList.toggle( 'is-checked', enableRentCheckbox.checked );
				enableRentStatus.textContent = enableRentCheckbox.checked
					? enableRentStatus.getAttribute( 'data-rentable-text' )
					: enableRentStatus.getAttribute( 'data-purchase-only-text' );
			} );
		}
	} );
}() );
