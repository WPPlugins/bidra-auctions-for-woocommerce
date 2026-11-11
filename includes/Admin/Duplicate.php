<?php

namespace BidraAuctionsForWooCommerce\Admin;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Makes a duplicated auction start as a fresh auction.
 *
 * WooCommerce copies every piece of product meta to the duplicate, which would give the
 * copy the original's bids count, winner, order and "closed" state.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class Duplicate {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_action( 'woocommerce_product_duplicate_before_save', array( $this, 'reset_auction' ), 10, 2 );
	}

	/**
	 * Reset the auction state of a duplicate and move its dates forward.
	 *
	 * The copy keeps the settings (prices, increment, condition) and the length of the
	 * original. An auction whose end has passed starts again from now.
	 *
	 * @param \WC_Product $duplicate The duplicate, before it is saved.
	 * @param \WC_Product $original  The product being duplicated.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function reset_auction( $duplicate, $original ) {
		if ( ! $duplicate instanceof AuctionProduct ) {
			return;
		}

		$start = $duplicate->get_start_timestamp();
		$end   = $duplicate->get_end_timestamp();
		$now   = time();

		if ( $end && $end <= $now ) {
			$duration = $start && $end > $start ? $end - $start : 7 * DAY_IN_SECONDS;

			$duplicate->set_start_date( '' );
			$duplicate->set_end_date( wp_date( 'Y-m-d H:i:00', $now + $duration ) );
		} elseif ( $start && $start <= $now ) {
			// A running auction: the copy starts when it is published.
			$duplicate->set_start_date( '' );
		}

		$duplicate->set_current_bid( 0 );
		$duplicate->set_current_bidder( 0 );
		$duplicate->set_bid_count( 0 );
		$duplicate->set_winner_id( 0 );
		$duplicate->set_auction_order_id( 0 );
		$duplicate->set_paid( false );
		$duplicate->set_sold_offline( false );
		$duplicate->set_closed( false );
		$duplicate->set_fail_reason( '' );
		$duplicate->set_started( ! $duplicate->get_start_timestamp() || $duplicate->get_start_timestamp() <= $now );
		$duplicate->set_stock_status( 'instock' );

		// Nobody watches the copy yet, and it has no earlier listings.
		$duplicate->delete_meta_data( '_bafw_watcher' );
		$duplicate->delete_meta_data( '_bafw_listing' );

		$duplicate->sync_price();

		/**
		 * Fires after the auction state of a duplicated product has been reset.
		 *
		 * @since 1.3.0
		 * @param AuctionProduct $duplicate The duplicate, before it is saved.
		 * @param \WC_Product    $original  The product being duplicated.
		 */
		do_action( 'bafw_auction_duplicated', $duplicate, $original );

		// The visibility terms can only be set once the duplicate has an ID.
		add_action(
			'woocommerce_product_duplicate',
			static function ( $saved ) {
				if ( $saved instanceof AuctionProduct ) {
					\BidraAuctionsForWooCommerce\ProductType::sync_visibility( $saved );
				}
			},
			20
		);
	}
}
