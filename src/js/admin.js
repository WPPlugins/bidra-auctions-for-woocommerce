/**
 * Bidra Auctions for WooCommerce — admin behaviour.
 */

( function ( $ ) {
	'use strict';

	var settings = window.bafwAdmin || {};

	$( function () {
		// Confirm before a bid is deleted, because it recalculates the auction.
		$( document ).on( 'click', '.bafw-delete-bid', function ( event ) {
			if (
				! window.confirm(
					settings.confirmDeleteBid ||
						'Are you sure you want to delete this bid?'
				)
			) {
				event.preventDefault();
			}
		} );

		// Restarting archives the bids and clears the winner, so ask first.
		$( document ).on( 'click', '.bafw-restart-auction', function ( event ) {
			if (
				! window.confirm(
					settings.confirmRestart ||
						'Restart this auction without its bids?'
				)
			) {
				event.preventDefault();
			}
		} );

		// The "Extend" button follows the period picked next to it.
		$( document ).on( 'click', '.bafw-extend__button', function ( event ) {
			var url = $( this )
				.closest( '.form-field' )
				.find( '.bafw-extend__select' )
				.val();

			event.preventDefault();

			if ( url ) {
				window.location.href = url;
			}
		} );

		// Keep the auction end date at or after the start date.
		var $start = $( '#_bafw_start_date' );
		var $end = $( '#_bafw_end_date' );

		if ( $start.length && $end.length ) {
			$start.on( 'change', function () {
				$end.attr( 'min', $start.val() );
			} );

			if ( $start.val() ) {
				$end.attr( 'min', $start.val() );
			}
		}
	} );
} )( window.jQuery );
