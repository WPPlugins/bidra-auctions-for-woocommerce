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
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'link_store_api_order' ) );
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

		// The pay link in the won email works for logged-out visitors too: ask them to log in.
		if ( ! is_user_logged_in() && $auction->get_winner_id() ) {
			wc_add_notice(
				sprintf(
					/* translators: %s: login URL. */
					__( 'Please <a href="%s">log in</a> to pay for the auction you won.', 'bidra-auctions-for-woocommerce' ),
					esc_url( wp_login_url( $auction->get_pay_url() ) )
				),
				'notice'
			);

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

			if ( ! $auction || ! self::is_auction_source( $order, $auction ) ) {
				continue;
			}

			// A Buy It Now purchase closes the auction immediately.
			$bought_now = $this->maybe_close_with_buy_now( $auction, $order, $item );

			$auction->set_auction_order_id( $order_id );
			$auction->sync_price();
			$auction->save();

			\BidraAuctionsForWooCommerce\ProductType::sync_visibility( $auction );

			if ( $bought_now ) {
				self::announce_buy_now( $auction, $order );
			}
		}
	}

	/**
	 * Announce that an auction was closed by an instant purchase.
	 *
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 * @param \WC_Order                                            $order   Order the auction was bought with.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	private static function announce_buy_now( $auction, $order ) {
		/**
		 * Fires after an auction was closed by a Buy It Now (instant) purchase.
		 *
		 * @since 1.3.0
		 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
		 * @param \WC_Order                                            $order   Order the auction was bought with.
		 */
		do_action( 'bafw_auction_bought_now', $auction, $order );
	}

	/**
	 * Record the order an auction was bought with from the block-based checkout.
	 *
	 * The Checkout block does not fire `woocommerce_checkout_order_processed`, so the
	 * Store API equivalent is mapped onto the same handler.
	 *
	 * @param \WC_Order $order Order object.
	 *
	 * @since 1.0.5
	 * @return void
	 */
	public function link_store_api_order( $order ) {
		if ( $order instanceof \WC_Order ) {
			$this->link_order( $order->get_id(), array(), $order );
		}
	}

	/**
	 * Close a running auction as bought with Buy It Now.
	 *
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 * @param \WC_Order                                            $order   Order the auction was bought with.
	 *
	 * @param \WC_Order_Item_Product|null                          $item    Optional. Order line of the auction.
	 *
	 * @since 1.0.5
	 * @since 1.3.0 Returns whether the auction was closed; added the `$item` parameter.
	 * @return bool True when the auction was closed by this purchase.
	 */
	private function maybe_close_with_buy_now( $auction, $order, $item = null ) {
		if ( $auction->is_closed() || ! $auction->is_buy_now_available() ) {
			return false;
		}

		/**
		 * Filters the price an auction is recorded as sold for by an instant purchase.
		 *
		 * @since 1.3.0
		 * @param float                                                $price   The Buy It Now price.
		 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
		 * @param \WC_Order                                            $order   Order the auction was bought with.
		 * @param \WC_Order_Item_Product|null                          $item    Order line of the auction, when known.
		 */
		$price = (float) apply_filters( 'bafw_buy_now_sale_price', $auction->get_buy_now_price(), $auction, $order, $item );

		$auction->set_current_bid( $price );
		$auction->set_current_bidder( $order->get_customer_id() );
		$auction->set_winner_id( $order->get_customer_id() );
		$auction->set_end_date( current_time( 'mysql' ) );
		$auction->set_closed( true );
		$auction->set_fail_reason( '' );

		return true;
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

			if ( ! $auction || ! self::is_auction_source( $order, $auction ) ) {
				continue;
			}

			// Orders that skipped the checkout handlers, such as orders created in the
			// admin, still close the auction once they are paid.
			$bought_now = false;

			if ( $paid ) {
				$bought_now = $this->maybe_close_with_buy_now( $auction, $order, $item );

				if ( $auction->is_closed() && ! $auction->get_auction_order_id() ) {
					$auction->set_auction_order_id( $order_id );
				}
			}

			$auction->set_paid( $paid );

			// A paid lot is gone; an unpaid one goes back in stock so its winner can pay.
			if ( $auction->is_closed() ) {
				$auction->set_stock_status( $paid ? 'outofstock' : 'instock' );
			}

			$auction->sync_price();
			$auction->save();

			\BidraAuctionsForWooCommerce\ProductType::sync_visibility( $auction );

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

			if ( $bought_now ) {
				self::announce_buy_now( $auction, $order );
			}
		}
	}

	/**
	 * Whether an order is the one that settles an auction.
	 *
	 * Marketplaces such as Dokan split a checkout into a parent order and one sub-order per
	 * vendor, and both contain the auction. Only one of them may link, pay or close it,
	 * otherwise the auction gets duplicate notes and the wrong order ID.
	 *
	 * @param \WC_Order                                            $order   Order being processed.
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction in the order.
	 *
	 * @since 1.2.0
	 * @return bool True when the order should settle the auction.
	 */
	public static function is_auction_source( $order, $auction ) {
		/**
		 * Filters whether an order settles (links, pays and closes) an auction it contains.
		 *
		 * @since 1.2.0
		 * @param bool                                                 $is_source Whether the order settles the auction. Default true.
		 * @param \WC_Order                                            $order     Order being processed.
		 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction   Auction in the order.
		 */
		return (bool) apply_filters( 'bafw_order_is_auction_source', true, $order, $auction );
	}
}
