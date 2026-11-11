<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * AJAX endpoints.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Ajax {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp_ajax_bafw_toggle_watchlist', array( __CLASS__, 'toggle_watchlist' ) );

		// Logged out visitors are routed to the same handler so that they get the "please
		// log in" message rather than the bare `0` admin-ajax returns for an unknown action.
		add_action( 'wp_ajax_nopriv_bafw_toggle_watchlist', array( __CLASS__, 'toggle_watchlist' ) );

		add_action( 'wp_ajax_bafw_get_auction_data', array( __CLASS__, 'get_auction_data' ) );
		add_action( 'wp_ajax_nopriv_bafw_get_auction_data', array( __CLASS__, 'get_auction_data' ) );

		// Used by the Site Health check to confirm the live refresh endpoint is reachable.
		add_action( 'wp_ajax_bafw_ping', array( __CLASS__, 'ping' ) );
		add_action( 'wp_ajax_nopriv_bafw_ping', array( __CLASS__, 'ping' ) );
	}

	/**
	 * Answer the Site Health reachability check.
	 *
	 * Returns the server time so a cached response can be told apart from a fresh one.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function ping() {
		nocache_headers();

		wp_send_json_success( array( 'time' => microtime( true ) ) );
	}

	/**
	 * Add or remove an auction from the current user's watchlist.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function toggle_watchlist() {
		check_ajax_referer( 'bafw_frontend', 'nonce' );

		if ( ! bafw_is_watchlist_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Watchlists are disabled.', 'bidra-auctions-for-woocommerce' ) ) );
		}

		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'You must be logged in to use the watchlist.', 'bidra-auctions-for-woocommerce' ) ) );
		}

		$auction_id = isset( $_POST['auction_id'] ) ? absint( wp_unslash( $_POST['auction_id'] ) ) : 0;
		$auction    = bafw_get_auction( $auction_id );

		if ( ! $auction ) {
			wp_send_json_error( array( 'message' => __( 'This item is not an auction.', 'bidra-auctions-for-woocommerce' ) ) );
		}

		if ( $auction->is_watched_by( $user_id ) ) {
			delete_post_meta( $auction->get_id(), '_bafw_watcher', $user_id );
			$watching = false;
			$message  = __( 'Removed from your watchlist.', 'bidra-auctions-for-woocommerce' );
		} else {
			add_post_meta( $auction->get_id(), '_bafw_watcher', $user_id );
			$watching = true;
			$message  = __( 'Added to your watchlist.', 'bidra-auctions-for-woocommerce' );
		}

		/**
		 * Fires after an auction has been added to or removed from a watchlist.
		 *
		 * @since 1.0.0
		 * @param int  $auction_id Auction product ID.
		 * @param int  $user_id    User ID.
		 * @param bool $watching   Whether the user is now watching the auction.
		 */
		do_action( 'bafw_watchlist_toggled', $auction->get_id(), $user_id, $watching );

		wp_send_json_success(
			array(
				'watching' => $watching,
				'message'  => $message,
				'label'    => $watching
					? __( 'Remove from watchlist', 'bidra-auctions-for-woocommerce' )
					: __( 'Add to watchlist', 'bidra-auctions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Return the live state of one or more auctions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function get_auction_data() {
		check_ajax_referer( 'bafw_frontend', 'nonce' );

		$raw_ids = isset( $_POST['auction_ids'] ) ? wp_unslash( $_POST['auction_ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! is_array( $raw_ids ) ) {
			$raw_ids = explode( ',', sanitize_text_field( $raw_ids ) );
		}

		$auction_ids = array_slice( array_filter( array_map( 'absint', $raw_ids ) ), 0, 50 );

		if ( empty( $auction_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'No auctions were requested.', 'bidra-auctions-for-woocommerce' ) ) );
		}

		$user_id  = get_current_user_id();
		$auctions = array();

		foreach ( $auction_ids as $auction_id ) {
			$auction = bafw_get_auction( $auction_id );

			if ( ! $auction ) {
				continue;
			}

			Scheduler::maybe_transition( $auction );

			// Re-read so that the response reflects a transition that just happened.
			$auction = bafw_get_auction( $auction_id );

			$auctions[ $auction_id ] = array(
				'price_html'        => $auction->get_price_html(),
				'bid_count'         => $auction->get_bid_count(),
				// Plain text: the front end writes it with textContent.
				'bid_count_label'   => _n( 'bid placed', 'bids placed', $auction->get_bid_count(), 'bidra-auctions-for-woocommerce' ),
				// The bid field shows the minimum in the visitor's currency.
				'minimum_bid'       => (float) wc_format_decimal( bafw_display_amount( $auction->get_minimum_bid(), $auction ), wc_get_price_decimals() ),
				// Plain text (no markup or entities): the front end writes it with textContent.
				'minimum_bid_html'  => bafw_price_text( $auction->get_minimum_bid(), array( 'auction' => $auction ) ),
				'seconds_remaining' => $auction->get_seconds_remaining(),
				'seconds_to_start'  => $auction->get_seconds_to_start(),
				'is_closed'         => $auction->is_closed(),
				'is_running'        => $auction->is_running(),
				'is_reserve_met'    => $auction->is_reserve_met(),
				'has_reserve'       => $auction->has_reserve(),
				'is_winning'        => $user_id > 0 && $auction->get_current_bidder() === $user_id,
				'bid_direction'     => $auction->get_bid_direction(),
				'quick_bids'        => bafw_get_quick_bids( $auction ),
				'is_ending_soon'    => bafw_is_ending_soon( $auction ),
			);

			$status = $user_id > 0 ? bafw_get_bid_status( $auction, $user_id ) : '';
			$labels = bafw_get_bid_status_labels();

			// Plain text: the front end writes the label with textContent.
			$auctions[ $auction_id ]['bid_status']       = $status;
			$auctions[ $auction_id ]['bid_status_label'] = isset( $labels[ $status ] ) ? wp_strip_all_tags( html_entity_decode( $labels[ $status ], ENT_QUOTES, 'UTF-8' ) ) : '';
		}

		/**
		 * Filters the live auction data returned to the front end.
		 *
		 * @since 1.0.0
		 * @param array $auctions    Auction data keyed by auction ID.
		 * @param array $auction_ids Requested auction IDs.
		 */
		$auctions = apply_filters( 'bafw_ajax_auction_data', $auctions, $auction_ids );

		wp_send_json_success( array( 'auctions' => $auctions ) );
	}
}
