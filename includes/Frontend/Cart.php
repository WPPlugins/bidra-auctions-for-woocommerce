<?php

namespace BidraAuctionsForWooCommerce\Frontend;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Connects auctions to the WooCommerce cart, checkout and order flow.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Frontend
 */
class Cart {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_cart_item_prices' ), 20 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'link_order' ), 10, 3 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'mark_unpaid' ) );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'mark_unpaid' ) );
	}

	/**
	 * Prevent an auction from being added to the cart by anyone but its winner.
	 *
	 * @param bool $passed     Whether validation passed so far.
	 * @param int  $product_id Product ID being added.
	 *
	 * @since 1.0.0
	 * @return bool Whether the product may be added to the cart.
	 */
	public function validate_add_to_cart( $passed, $product_id ) {
		$auction = bafw_get_auction( $product_id );

		if ( ! $auction ) {
			return $passed;
		}

		if ( $auction->is_buy_now_available() ) {
			return $passed;
		}

		if ( ! $auction->is_closed() ) {
			wc_add_notice( __( 'This auction is still running. Place a bid to take part.', 'bidra-auctions-for-woocommerce' ), 'error' );

			return false;
		}

		if ( $auction->is_paid() ) {
			wc_add_notice( __( 'This auction has already been paid for.', 'bidra-auctions-for-woocommerce' ), 'error' );

			return false;
		}

		if ( ! $auction->is_winner() ) {
			wc_add_notice( __( 'Only the winning bidder can purchase this auction.', 'bidra-auctions-for-woocommerce' ), 'error' );

			return false;
		}

		return $passed;
	}

	/**
	 * Apply the auction price to auction items in the cart.
	 *
	 * @param \WC_Cart $cart Cart object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_cart_item_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['data'] ) ) {
				continue;
			}

			$auction = bafw_get_auction( $cart_item['data'] );

			if ( ! $auction ) {
				continue;
			}

			if ( $auction->is_closed() && $auction->is_winner() ) {
				$price = $auction->get_current_bid();
			} elseif ( $auction->is_buy_now_available() ) {
				$price = $auction->get_buy_now_price();
			} else {
				continue;
			}

			/**
			 * Filters the price an auction is added to the cart with.
			 *
			 * @since 1.0.0
			 * @param float $price   Cart price.
			 * @param object $auction Auction product object.
			 */
			$cart_item['data']->set_price( apply_filters( 'bafw_cart_item_price', $price, $auction ) );
		}
	}

	/**
	 * Record the order an auction was bought with.
	 *
	 * @param int       $order_id    Order ID.
	 * @param array     $posted_data Submitted checkout data.
	 * @param \WC_Order $order       Order object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function link_order( $order_id, $posted_data, $order ) {
		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$auction = bafw_get_auction( $item->get_product_id() );

			if ( ! $auction ) {
				continue;
			}

			// A Buy It Now purchase closes the auction immediately.
			if ( ! $auction->is_closed() && $auction->is_buy_now_available() ) {
				$auction->set_current_bid( $auction->get_buy_now_price() );
				$auction->set_current_bidder( $order->get_customer_id() );
				$auction->set_winner_id( $order->get_customer_id() );
				$auction->set_closed( true );
				$auction->set_fail_reason( '' );
			}

			$auction->set_auction_order_id( $order_id );
			$auction->sync_price();
			$auction->save();

			\BidraAuctionsForWooCommerce\ProductType::sync_visibility( $auction );
		}
	}

	/**
	 * Mark the auctions in an order as paid.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function mark_paid( $order_id ) {
		$this->update_paid_state( $order_id, true );
	}

	/**
	 * Mark the auctions in an order as unpaid.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function mark_unpaid( $order_id ) {
		$this->update_paid_state( $order_id, false );
	}

	/**
	 * Update the paid state of every auction in an order.
	 *
	 * @param int  $order_id Order ID.
	 * @param bool $paid     Whether the auctions should be marked paid.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function update_paid_state( $order_id, $paid ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$auction = bafw_get_auction( $item->get_product_id() );

			if ( ! $auction ) {
				continue;
			}

			$auction->set_paid( $paid );
			$auction->save();

			$order->add_order_note(
				$paid
					? sprintf(
						/* translators: %s: auction name. */
						__( 'Auction "%s" has been marked as paid.', 'bidra-auctions-for-woocommerce' ),
						$auction->get_name()
					)
					: sprintf(
						/* translators: %s: auction name. */
						__( 'Auction "%s" has been marked as unpaid.', 'bidra-auctions-for-woocommerce' ),
						$auction->get_name()
					)
			);

			/**
			 * Fires after the paid state of an auction has changed.
			 *
			 * @since 1.0.0
			 * @param object $auction  Auction product object.
			 * @param bool   $paid     Whether the auction is now paid.
			 * @param int    $order_id Order ID.
			 */
			do_action( 'bafw_auction_paid_state_changed', $auction, $paid, $order_id );
		}
	}
}
