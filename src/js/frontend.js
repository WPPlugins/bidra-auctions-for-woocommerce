/**
 * Bidra Auctions for WooCommerce — frontend behaviour.
 *
 * Handles the countdown timers, the live bid refresher, quick bids, the bid
 * confirmation step, local times and the watchlist toggle.
 * Written without a jQuery dependency so it works on block themes too.
 */

( function () {
	'use strict';

	var settings = window.bafwFrontend || {};
	var i18n = settings.i18n || {};
	var refreshNow = null;

	/**
	 * Format a number of seconds the same way the PHP helper does.
	 *
	 * @param {number} seconds Remaining seconds.
	 * @return {string} Human readable duration.
	 */
	function formatDuration( seconds ) {
		if ( seconds < 1 ) {
			return i18n.ended || 'Ended';
		}

		var days = Math.floor( seconds / 86400 );
		var hours = Math.floor( ( seconds % 86400 ) / 3600 );
		var minutes = Math.floor( ( seconds % 3600 ) / 60 );
		var secs = Math.floor( seconds % 60 );
		var parts = [];

		if ( days ) {
			parts.push( days + ( i18n.days || 'd' ) );
		}

		if ( days || hours ) {
			parts.push( hours + ( i18n.hours || 'h' ) );
		}

		parts.push( minutes + ( i18n.minutes || 'm' ) );
		parts.push( secs + ( i18n.seconds || 's' ) );

		return parts.join( ' ' );
	}

	/**
	 * Format an amount like WooCommerce does, in the currency shown to the visitor.
	 *
	 * @param {number|string} amount Amount to format.
	 * @return {string} Formatted price as plain text.
	 */
	function formatPrice( amount ) {
		var price = settings.price || {};
		var decimals = parseInt( price.decimals, 10 );
		var number = parseFloat( amount );

		if ( isNaN( number ) ) {
			return String( amount );
		}

		if ( isNaN( decimals ) ) {
			decimals = 2;
		}

		var fixed = Math.abs( number ).toFixed( decimals ).split( '.' );
		var whole = fixed[ 0 ].replace(
			/\B(?=(\d{3})+(?!\d))/g,
			price.thousandSeparator || ''
		);
		var formatted =
			( number < 0 ? '-' : '' ) +
			whole +
			( fixed[ 1 ] ? ( price.decimalSeparator || '.' ) + fixed[ 1 ] : '' );

		return ( price.format || '%1$s%2$s' )
			.replace( '%1$s', price.symbol || '' )
			.replace( '%2$s', formatted );
	}

	/**
	 * Mark a countdown as urgent or ended according to the seconds it has left.
	 *
	 * @param {Element} element   Countdown element.
	 * @param {number}  remaining Remaining seconds.
	 */
	function updateCountdownState( element, remaining ) {
		var urgent = parseInt( element.dataset.urgent, 10 );

		element.classList.toggle(
			'bafw-countdown--urgent',
			! isNaN( urgent ) && urgent > 0 && remaining > 0 && remaining <= urgent
		);
		element.classList.toggle( 'bafw-countdown--ended', remaining === 0 );
	}

	/**
	 * Start ticking every countdown on the page.
	 */
	function initCountdowns() {
		var countdowns = document.querySelectorAll( '[data-bafw-countdown]' );

		if ( ! countdowns.length ) {
			return;
		}

		function tick() {
			document
				.querySelectorAll( '[data-bafw-countdown]' )
				.forEach( function ( element ) {
					var remaining = parseInt( element.dataset.seconds, 10 );

					if ( isNaN( remaining ) ) {
						return;
					}

					var wasRunning = remaining > 0;

					remaining = Math.max( 0, remaining - 1 );
					element.dataset.seconds = remaining;
					element.textContent = formatDuration( remaining );

					updateCountdownState( element, remaining );

					// The moment a countdown runs out, ask the server what happened.
					if ( wasRunning && remaining === 0 && refreshNow ) {
						window.setTimeout( refreshNow, 1500 );
					}
				} );
		}

		window.setInterval( tick, 1000 );
	}

	/**
	 * Rebuild the quick-bid buttons of a container.
	 *
	 * @param {Element} group     Quick bids element.
	 * @param {Array}   quickBids Quick bids returned by the server.
	 */
	function renderQuickBids( group, quickBids ) {
		var signature = JSON.stringify( quickBids || [] );

		if ( group.dataset.signature === signature ) {
			return;
		}

		group.dataset.signature = signature;

		group
			.querySelectorAll( '[data-bafw-quick-bid]' )
			.forEach( function ( button ) {
				button.remove();
			} );

		( quickBids || [] ).forEach( function ( quickBid ) {
			var button = document.createElement( 'button' );

			button.type = 'button';
			button.className = 'bafw-quick-bids__button';
			button.dataset.bafwQuickBid = quickBid.value;
			button.textContent = quickBid.label;

			group.appendChild( button );
		} );

		group.hidden = ! ( quickBids && quickBids.length );
	}

	/**
	 * Replace an open bid form with the "auction has ended" message.
	 *
	 * @param {Element} container Auction container element.
	 */
	function closeBidForm( container ) {
		var form = container.querySelector( '.bafw-bid-form' );

		if ( ! form || container.dataset.bafwClosed === '1' ) {
			return;
		}

		container.dataset.bafwClosed = '1';

		var notice = document.createElement( 'div' );

		notice.className = 'bafw-auction__closed woocommerce-info';
		notice.setAttribute( 'role', 'status' );
		notice.textContent = i18n.ended || 'This auction has ended.';

		form.parentNode.replaceChild( notice, form );
	}

	/**
	 * Apply a live data payload to one auction container.
	 *
	 * @param {Element} container Auction container element.
	 * @param {Object}  data      Auction data returned by the server.
	 */
	function applyAuctionData( container, data ) {
		var priceField = container.querySelector( '[data-bafw-field="price_html"]' );
		var countField = container.querySelector( '[data-bafw-field="bid_count"]' );
		var minimumField = container.querySelector(
			'[data-bafw-field="minimum_bid_html"]'
		);
		var minimumInput = container.querySelector(
			'[data-bafw-field="minimum_bid_input"]'
		);
		var quickBids = container.querySelector( '[data-bafw-field="quick_bids"]' );
		var statusField = container.querySelector( '[data-bafw-field="bid_status"]' );
		var countdown = container.querySelector( '[data-bafw-countdown]' );
		var isDown = data.bid_direction === 'down';

		if ( priceField && data.price_html ) {
			priceField.innerHTML = data.price_html;
		}

		if ( countField ) {
			countField.textContent = data.bid_count;
		}

		var countLabelField = container.querySelector(
			'[data-bafw-field="bid_count_label"]'
		);

		if ( countLabelField && typeof data.bid_count_label === 'string' ) {
			countLabelField.textContent = data.bid_count_label;
		}

		if ( minimumField && data.minimum_bid_html ) {
			minimumField.textContent = data.minimum_bid_html;
		}

		if ( minimumInput ) {
			var current = parseFloat( minimumInput.value );
			var threshold = parseFloat( data.minimum_bid );

			if ( isDown ) {
				minimumInput.max = data.minimum_bid;
			} else {
				minimumInput.min = data.minimum_bid;
			}

			// Only move the prefilled amount while the shopper has not typed their own.
			if (
				minimumInput.dataset.touched !== '1' &&
				( isDown ? current > threshold : current < threshold )
			) {
				minimumInput.value = data.minimum_bid;
			}
		}

		if ( quickBids ) {
			renderQuickBids( quickBids, data.quick_bids );
		}

		if ( statusField && typeof data.bid_status !== 'undefined' ) {
			var previous = statusField.dataset.status || '';

			if ( previous !== data.bid_status ) {
				if ( previous ) {
					statusField.classList.remove( 'bafw-bid-status--' + previous );
				}

				if ( data.bid_status ) {
					statusField.classList.add( 'bafw-bid-status--' + data.bid_status );
				}

				statusField.dataset.status = data.bid_status;
				statusField.textContent = data.bid_status_label || '';
				statusField.hidden = ! data.bid_status_label;
			}
		}

		if ( countdown ) {
			var seconds = data.is_running
				? data.seconds_remaining
				: data.seconds_to_start;

			countdown.dataset.seconds = seconds;
			updateCountdownState( countdown, parseInt( seconds, 10 ) || 0 );
		}

		if ( data.is_closed ) {
			closeBidForm( container );
		}

		container.classList.toggle( 'bafw-auction--winning', !! data.is_winning );

		// Let add-ons and themes react to the fresh data.
		if ( typeof window.CustomEvent === 'function' ) {
			container.dispatchEvent(
				new window.CustomEvent( 'bafw:auction-data', {
					bubbles: true,
					detail: data,
				} )
			);
		}
	}

	/**
	 * Poll the server for the current state of every auction on the page.
	 */
	function initLiveRefresh() {
		if ( ! settings.refreshEnabled || ! settings.ajaxUrl ) {
			return;
		}

		if ( ! document.querySelector( '[data-bafw-auction]' ) ) {
			return;
		}

		var busy = false;

		function refresh() {
			if ( document.hidden || busy ) {
				return;
			}

			var ids = [];

			document
				.querySelectorAll( '[data-bafw-auction]' )
				.forEach( function ( container ) {
					var id = container.dataset.bafwAuction;

					if ( id && ids.indexOf( id ) === -1 ) {
						ids.push( id );
					}
				} );

			if ( ! ids.length ) {
				return;
			}

			var body = new window.FormData();

			body.append( 'action', 'bafw_get_auction_data' );
			body.append( 'nonce', settings.nonce );

			ids.forEach( function ( id ) {
				body.append( 'auction_ids[]', id );
			} );

			busy = true;

			window
				.fetch( settings.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: body,
				} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					if ( ! payload || ! payload.success || ! payload.data.auctions ) {
						return;
					}

					document
						.querySelectorAll( '[data-bafw-auction]' )
						.forEach( function ( container ) {
							var data = payload.data.auctions[ container.dataset.bafwAuction ];

							if ( data ) {
								applyAuctionData( container, data );
							}
						} );

					// Prices printed outside an auction container, such as the one
					// WooCommerce shows under the product title and in product lists.
					document
						.querySelectorAll( '[data-bafw-price]' )
						.forEach( function ( element ) {
							var data = payload.data.auctions[ element.dataset.bafwPrice ];

							if ( ! data || ! data.price_html ) {
								return;
							}

							var holder = document.createElement( 'div' );

							holder.innerHTML = data.price_html;

							var fresh = holder.querySelector( '[data-bafw-price]' );
							var html = fresh ? fresh.innerHTML : holder.innerHTML;

							if ( element.innerHTML !== html ) {
								element.innerHTML = html;
							}
						} );
				} )
				.catch( function () {
					// A failed poll is not worth interrupting the shopper for.
				} )
				.then( function () {
					busy = false;
				} );
		}

		refreshNow = refresh;

		// Add-ons can ask for fresh data, for example when their own timer runs out.
		settings.refresh = refresh;

		window.setInterval( refresh, settings.refreshInterval * 1000 );

		// Catch up straight away when the shopper comes back to the tab.
		document.addEventListener( 'visibilitychange', function () {
			if ( ! document.hidden ) {
				refresh();
			}
		} );
	}

	/**
	 * Remember when a shopper edits the bid field so their input is never overwritten,
	 * and wire up the quick-bid buttons.
	 */
	function initBidField() {
		document.addEventListener( 'input', function ( event ) {
			var target = event.target;

			if ( target && target.name === 'bafw_bid_value' ) {
				target.dataset.touched = '1';
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			var button =
				event.target && event.target.closest
					? event.target.closest( '[data-bafw-quick-bid]' )
					: null;

			if ( ! button ) {
				return;
			}

			var form = button.closest( 'form' );
			var input = form
				? form.querySelector( 'input[name="bafw_bid_value"]' )
				: null;

			if ( ! input ) {
				return;
			}

			event.preventDefault();

			input.value = button.dataset.bafwQuickBid;
			input.dataset.touched = '1';

			var submit = form.querySelector( 'button[type="submit"]' );

			if ( submit ) {
				submit.focus();
			}
		} );
	}

	/**
	 * Ask the bidder to confirm the amount before a bid is sent.
	 *
	 * The step is shown inside the form (no browser dialog), is announced to screen
	 * readers and can be left with Escape. Without JavaScript the form simply submits.
	 */
	function initBidConfirmation() {
		if ( ! settings.confirmBids ) {
			return;
		}

		function dismiss( form, focusInput ) {
			var panel = form.querySelector( '.bafw-bid-confirm' );

			if ( panel ) {
				panel.remove();
			}

			form.classList.remove( 'bafw-bid-form--confirming' );

			if ( focusInput ) {
				var input = form.querySelector( 'input[name="bafw_bid_value"]' );

				if ( input ) {
					input.focus();
				}
			}
		}

		document.addEventListener( 'submit', function ( event ) {
			var form = event.target;

			if (
				! form ||
				! form.classList ||
				! form.classList.contains( 'bafw-bid-form' ) ||
				form.dataset.bafwConfirmed === '1'
			) {
				return;
			}

			var input = form.querySelector( 'input[name="bafw_bid_value"]' );

			if ( ! input || input.value === '' ) {
				return;
			}

			event.preventDefault();

			dismiss( form, false );

			var template =
				form.dataset.confirmText || i18n.confirmBid || 'Confirm your bid of %s?';
			var panel = document.createElement( 'div' );
			var message = document.createElement( 'p' );
			var confirm = document.createElement( 'button' );
			var cancel = document.createElement( 'button' );

			panel.className = 'bafw-bid-confirm';
			panel.setAttribute( 'role', 'alertdialog' );
			panel.setAttribute( 'aria-live', 'assertive' );

			message.className = 'bafw-bid-confirm__message';
			message.textContent = template.replace( '%s', formatPrice( input.value ) );

			confirm.type = 'button';
			confirm.className = 'button alt bafw-bid-confirm__confirm';
			confirm.textContent = i18n.confirmButton || 'Confirm bid';

			cancel.type = 'button';
			cancel.className = 'button bafw-bid-confirm__cancel';
			cancel.textContent = i18n.cancelButton || 'Cancel';

			panel.appendChild( message );
			panel.appendChild( confirm );
			panel.appendChild( cancel );

			confirm.addEventListener( 'click', function () {
				confirm.disabled = true;
				cancel.disabled = true;
				form.dataset.bafwConfirmed = '1';
				form.submit();
			} );

			cancel.addEventListener( 'click', function () {
				dismiss( form, true );
			} );

			panel.addEventListener( 'keydown', function ( keyEvent ) {
				if ( keyEvent.key === 'Escape' ) {
					dismiss( form, true );
				}
			} );

			form.appendChild( panel );
			form.classList.add( 'bafw-bid-form--confirming' );
			confirm.focus();
		} );

		// A changed amount needs a fresh confirmation.
		document.addEventListener( 'input', function ( event ) {
			var target = event.target;

			if ( target && target.name === 'bafw_bid_value' && target.form ) {
				dismiss( target.form, false );
			}
		} );
	}

	/**
	 * Show auction dates in the visitor's own timezone when it differs from the store's.
	 */
	function initLocalTimes() {
		if ( ! settings.localTime ) {
			return;
		}

		document
			.querySelectorAll( 'time[data-bafw-local-time]' )
			.forEach( function ( element ) {
				var iso = element.getAttribute( 'datetime' ) || '';
				var date = new Date( iso );
				var match = iso.match( /([+-])(\d{2}):?(\d{2})$/ );

				if ( isNaN( date.getTime() ) ) {
					return;
				}

				// The store's UTC offset at that moment is part of the datetime attribute.
				var storeOffset = match
					? ( match[ 1 ] === '-' ? -1 : 1 ) *
					  ( parseInt( match[ 2 ], 10 ) * 60 + parseInt( match[ 3 ], 10 ) )
					: 0;

				if ( -date.getTimezoneOffset() === storeOffset ) {
					return;
				}

				var local;

				try {
					local = date.toLocaleString( undefined, {
						dateStyle: 'medium',
						timeStyle: 'short',
					} );
				} catch ( error ) {
					local = date.toLocaleString();
				}

				var note = document.createElement( 'span' );

				note.className = 'bafw-local-time';
				note.textContent = ( i18n.yourTime || 'Your time: %s' ).replace(
					'%s',
					local
				);

				element.insertAdjacentElement( 'afterend', note );
			} );
	}

	/**
	 * Wire up the watchlist toggle buttons.
	 */
	function initWatchlist() {
		document
			.querySelectorAll( '[data-bafw-watchlist]' )
			.forEach( function ( button ) {
				button.addEventListener( 'click', function ( event ) {
					event.preventDefault();

					if ( button.disabled ) {
						return;
					}

					button.disabled = true;

					var body = new window.FormData();

					body.append( 'action', 'bafw_toggle_watchlist' );
					body.append( 'nonce', settings.nonce );
					body.append( 'auction_id', button.dataset.bafwWatchlist );

					window
						.fetch( settings.ajaxUrl, {
							method: 'POST',
							credentials: 'same-origin',
							body: body,
						} )
						.then( function ( response ) {
							return response.json();
						} )
						.then( function ( payload ) {
							if ( ! payload || ! payload.success ) {
								return;
							}

							var label = button.querySelector( '.bafw-watchlist__label' );

							if ( label ) {
								label.textContent = payload.data.label;
							}

							button.classList.toggle( 'is-watching', payload.data.watching );
							button.setAttribute(
								'aria-pressed',
								payload.data.watching ? 'true' : 'false'
							);
						} )
						.catch( function () {
							// Leave the button as it was; the shopper can try again.
						} )
						.then( function () {
							button.disabled = false;
						} );
				} );
			} );
	}

	function init() {
		initLiveRefresh();
		initCountdowns();
		initBidField();
		initBidConfirmation();
		initLocalTimes();
		initWatchlist();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
