<?php

namespace BidraAuctionsForWooCommerce\Products;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Auction product class.
 *
 * Represents a single auction lot. All auction data is stored as product meta
 * prefixed with `_bafw_` and is read and written exclusively through this class.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Products
 */
class AuctionProduct extends \WC_Product {

	/**
	 * Get the product type.
	 *
	 * @since 1.0.0
	 * @return string Product type.
	 */
	public function get_type() {
		return 'auction';
	}

	/*
	|--------------------------------------------------------------------------
	| Configuration getters.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get the auction type.
	 *
	 * The free plugin only supports `normal` (ascending) auctions. The property is
	 * stored so that the Pro add-on can introduce further types without a migration.
	 *
	 * @since 1.0.0
	 * @return string Auction type.
	 */
	public function get_auction_type() {
		$type = (string) $this->get_meta( '_bafw_auction_type' );

		return $type ? $type : 'normal';
	}

	/**
	 * Get the item condition slug.
	 *
	 * @since 1.0.0
	 * @return string Item condition slug.
	 */
	public function get_item_condition() {
		return (string) $this->get_meta( '_bafw_item_condition' );
	}

	/**
	 * Get the translated item condition label.
	 *
	 * @since 1.0.0
	 * @return string Item condition label, or an empty string when not set.
	 */
	public function get_item_condition_label() {
		$conditions = bafw_get_item_conditions();
		$condition  = $this->get_item_condition();

		return isset( $conditions[ $condition ] ) && $condition ? $conditions[ $condition ] : '';
	}

	/**
	 * Get the auction start price.
	 *
	 * @since 1.0.0
	 * @return float Start price.
	 */
	public function get_start_price() {
		return (float) wc_format_decimal( $this->get_meta( '_bafw_start_price' ) );
	}

	/**
	 * Get the minimum amount a new bid must exceed the current bid by.
	 *
	 * @since 1.0.0
	 * @return float Bid increment. Never lower than the smallest representable amount.
	 */
	public function get_bid_increment() {
		$increment = (float) wc_format_decimal( $this->get_meta( '_bafw_bid_increment' ) );

		if ( $increment <= 0 ) {
			$increment = 1;
		}

		/**
		 * Filters the bid increment of an auction.
		 *
		 * @since 1.0.0
		 * @param float          $increment Bid increment.
		 * @param AuctionProduct $auction   Auction product object.
		 */
		return (float) apply_filters( 'bafw_bid_increment', $increment, $this );
	}

	/**
	 * Get the reserve price.
	 *
	 * @since 1.0.0
	 * @return float Reserve price. Zero when no reserve is set.
	 */
	public function get_reserve_price() {
		return (float) wc_format_decimal( $this->get_meta( '_bafw_reserve_price' ) );
	}

	/**
	 * Get the Buy It Now price.
	 *
	 * @since 1.0.0
	 * @return float Buy It Now price. Zero when Buy It Now is not offered.
	 */
	public function get_buy_now_price() {
		$price = (float) wc_format_decimal( $this->get_meta( '_bafw_buy_now_price' ) );

		/**
		 * Filters the price an auction can be bought at instantly.
		 *
		 * Add-ons use this for auction types with a calculated instant price, such as
		 * descending-price (Dutch) auctions.
		 *
		 * @since 1.3.0
		 * @param float          $price   Buy It Now price. Zero when instant purchase is not offered.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return (float) apply_filters( 'bafw_buy_now_price', $price, $this );
	}

	/**
	 * Get the listing number of the auction.
	 *
	 * The listing number goes up each time the auction is restarted or relisted. Bids are
	 * stored with the listing they were placed in.
	 *
	 * @since 1.3.0
	 * @return int Listing number. 0 for an auction that was never restarted.
	 */
	public function get_listing() {
		return absint( $this->get_meta( '_bafw_listing' ) );
	}

	/**
	 * Get the direction bids move in.
	 *
	 * `up` for a regular auction, where each bid must be higher than the last. Add-ons
	 * return `down` for auction types where each bid must be lower (reverse auctions).
	 *
	 * @since 1.3.0
	 * @return string `up` or `down`.
	 */
	public function get_bid_direction() {
		/**
		 * Filters the direction bids move in for an auction.
		 *
		 * @since 1.3.0
		 * @param string         $direction `up` or `down`. Default `up`.
		 * @param AuctionProduct $auction   Auction product object.
		 */
		return 'down' === apply_filters( 'bafw_bid_direction', 'up', $this ) ? 'down' : 'up';
	}

	/**
	 * Get the auction start date.
	 *
	 * @since 1.0.0
	 * @return string Date in `Y-m-d H:i:s` format, site local time. Empty when not set.
	 */
	public function get_start_date() {
		return (string) $this->get_meta( '_bafw_start_date' );
	}

	/**
	 * Get the auction end date.
	 *
	 * @since 1.0.0
	 * @return string Date in `Y-m-d H:i:s` format, site local time. Empty when not set.
	 */
	public function get_end_date() {
		return (string) $this->get_meta( '_bafw_end_date' );
	}

	/**
	 * Get the auction start date as a UTC timestamp.
	 *
	 * @since 1.0.0
	 * @return int Timestamp, or 0 when no start date is set.
	 */
	public function get_start_timestamp() {
		$date = $this->get_start_date();

		return $date ? bafw_local_to_timestamp( $date ) : 0;
	}

	/**
	 * Get the auction end date as a UTC timestamp.
	 *
	 * @since 1.0.0
	 * @return int Timestamp, or 0 when no end date is set.
	 */
	public function get_end_timestamp() {
		$date = $this->get_end_date();

		return $date ? bafw_local_to_timestamp( $date ) : 0;
	}

	/*
	|--------------------------------------------------------------------------
	| Bidding state getters.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get the current highest bid.
	 *
	 * @since 1.0.0
	 * @return float Current bid. Zero when no bid has been placed.
	 */
	public function get_current_bid() {
		return (float) wc_format_decimal( $this->get_meta( '_bafw_current_bid' ) );
	}

	/**
	 * Get the user ID of the current highest bidder.
	 *
	 * @since 1.0.0
	 * @return int Bidder user ID. Zero when no bid has been placed.
	 */
	public function get_current_bidder() {
		return absint( $this->get_meta( '_bafw_current_bidder' ) );
	}

	/**
	 * Get the number of bids placed on this auction.
	 *
	 * @since 1.0.0
	 * @return int Bid count.
	 */
	public function get_bid_count() {
		return absint( $this->get_meta( '_bafw_bid_count' ) );
	}

	/**
	 * Get the user ID of the auction winner.
	 *
	 * @since 1.0.0
	 * @return int Winner user ID. Zero when the auction has no winner.
	 */
	public function get_winner_id() {
		return absint( $this->get_meta( '_bafw_winner_id' ) );
	}

	/**
	 * Get the ID of the order the auction was paid with.
	 *
	 * @since 1.0.0
	 * @return int Order ID. Zero when the auction has not been ordered.
	 */
	public function get_auction_order_id() {
		return absint( $this->get_meta( '_bafw_order_id' ) );
	}

	/**
	 * Get the reason the auction failed.
	 *
	 * @since 1.0.0
	 * @return string One of `no_bids`, `reserve_not_met`, or an empty string.
	 */
	public function get_fail_reason() {
		return (string) $this->get_meta( '_bafw_fail_reason' );
	}

	/**
	 * Check whether the winning bidder has paid.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction has been paid for.
	 */
	public function is_paid() {
		return 'yes' === $this->get_meta( '_bafw_paid' );
	}

	/**
	 * Check whether the store marked the auction as sold outside the store.
	 *
	 * @since 1.0.5
	 * @return bool True when the lot was sold offline.
	 */
	public function is_sold_offline() {
		return 'yes' === $this->get_meta( '_bafw_sold_offline' );
	}

	/*
	|--------------------------------------------------------------------------
	| Lifecycle helpers.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Check whether the auction start time has passed.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction has started.
	 */
	public function has_started() {
		$start = $this->get_start_timestamp();

		// An auction without a start date starts immediately.
		return ! $start || $start <= time();
	}

	/**
	 * Check whether the auction end time has passed.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction end time has passed.
	 */
	public function has_ended() {
		$end = $this->get_end_timestamp();

		return $end > 0 && $end <= time();
	}

	/**
	 * Check whether the auction has been closed by the plugin.
	 *
	 * This reflects the stored state, which is set once the closing routine has run.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction is closed.
	 */
	public function is_closed() {
		return 'yes' === $this->get_meta( '_bafw_closed' );
	}

	/**
	 * Check whether the auction is currently accepting bids.
	 *
	 * @since 1.0.0
	 * @return bool True when bids can be placed.
	 */
	public function is_running() {
		return $this->has_started() && ! $this->has_ended() && ! $this->is_closed();
	}

	/**
	 * Check whether the auction is scheduled to start in the future.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction has not started yet.
	 */
	public function is_scheduled() {
		return ! $this->has_started();
	}

	/**
	 * Check whether the auction failed to sell.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction closed without a winner.
	 */
	public function is_failed() {
		return $this->is_closed() && '' !== $this->get_fail_reason();
	}

	/**
	 * Check whether the auction closed with a sale.
	 *
	 * A lot is sold when it closed with a winning bidder, when it was bought with Buy It
	 * Now (guest buyers have no user ID, only an order), or when the store marked it as
	 * sold outside the store.
	 *
	 * @since 1.0.5
	 * @return bool True when the auction has been sold.
	 */
	public function is_sold() {
		return $this->is_closed() && ( $this->get_winner_id() > 0 || $this->get_auction_order_id() > 0 || $this->is_sold_offline() );
	}

	/**
	 * Get the number of seconds until the auction ends.
	 *
	 * @since 1.0.0
	 * @return int Remaining seconds. Zero when the auction has ended.
	 */
	public function get_seconds_remaining() {
		$end = $this->get_end_timestamp();

		if ( ! $end ) {
			return 0;
		}

		return max( 0, $end - time() );
	}

	/**
	 * Get the number of seconds until the auction starts.
	 *
	 * @since 1.0.0
	 * @return int Seconds until start. Zero when the auction has already started.
	 */
	public function get_seconds_to_start() {
		$start = $this->get_start_timestamp();

		if ( ! $start ) {
			return 0;
		}

		return max( 0, $start - time() );
	}

	/*
	|--------------------------------------------------------------------------
	| Bidding helpers.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get the lowest amount that would be accepted as the next bid.
	 *
	 * @since 1.0.0
	 * @return float Minimum acceptable bid.
	 */
	public function get_minimum_bid() {
		if ( $this->get_bid_count() < 1 ) {
			$minimum = $this->get_start_price();
		} else {
			$minimum = $this->get_current_bid() + $this->get_bid_increment();
		}

		$minimum = round( (float) $minimum, bafw_get_base_price_decimals() );

		/**
		 * Filters the minimum acceptable bid for an auction.
		 *
		 * @since 1.0.0
		 * @param float          $minimum Minimum acceptable bid.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return (float) apply_filters( 'bafw_minimum_bid', $minimum, $this );
	}

	/**
	 * Get the amount shown as the auction price.
	 *
	 * @since 1.0.0
	 * @return float Current bid, or the start price when no bid has been placed.
	 */
	public function get_auction_price() {
		$price = $this->get_bid_count() > 0 ? $this->get_current_bid() : $this->get_start_price();

		/**
		 * Filters the amount shown (and stored as the WooCommerce price) for an auction.
		 *
		 * @since 1.3.0
		 * @param float          $price   Current bid, or the start price without bids.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return (float) apply_filters( 'bafw_auction_price', $price, $this );
	}

	/**
	 * Check whether the auction has a reserve price.
	 *
	 * @since 1.0.0
	 * @return bool True when a reserve price is set.
	 */
	public function has_reserve() {
		return $this->get_reserve_price() > 0;
	}

	/**
	 * Check whether the reserve price has been met.
	 *
	 * @since 1.0.0
	 * @return bool True when there is no reserve, or the reserve has been reached.
	 */
	public function is_reserve_met() {
		if ( ! $this->has_reserve() ) {
			return true;
		}

		$met = $this->get_bid_count() > 0 && $this->get_current_bid() >= $this->get_reserve_price();

		/**
		 * Filters whether the reserve price of an auction has been met.
		 *
		 * @since 1.3.0
		 * @param bool           $met     Whether the reserve has been met.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return (bool) apply_filters( 'bafw_is_reserve_met', $met, $this );
	}

	/**
	 * Check whether the auction offers a Buy It Now price.
	 *
	 * @since 1.0.0
	 * @return bool True when a Buy It Now price is set.
	 */
	public function has_buy_now() {
		return $this->get_buy_now_price() > 0;
	}

	/**
	 * Check whether Buy It Now can currently be used.
	 *
	 * Buy It Now disappears once bidding has started unless the store allows it to
	 * remain, and it always disappears once the current bid reaches the Buy It Now price.
	 *
	 * @since 1.0.0
	 * @return bool True when the item can be bought instantly.
	 */
	public function is_buy_now_available() {
		// A paid auction has already been sold, so it must never be bought a second time.
		if ( ! $this->has_buy_now() || ! $this->is_running() || $this->is_paid() ) {
			return false;
		}

		// Once bidding passes the Buy It Now price there is nothing left to skip.
		if ( 'up' === $this->get_bid_direction() && $this->get_current_bid() >= $this->get_buy_now_price() ) {
			return false;
		}

		if ( $this->get_bid_count() > 0 && 'yes' !== get_option( 'bafw_allow_buy_now_after_bid', 'yes' ) ) {
			return false;
		}

		/**
		 * Filters whether Buy It Now is available for an auction.
		 *
		 * @since 1.0.0
		 * @param bool           $available Whether Buy It Now is available.
		 * @param AuctionProduct $auction   Auction product object.
		 */
		return (bool) apply_filters( 'bafw_is_buy_now_available', true, $this );
	}

	/**
	 * Check whether a user is the winner of this auction.
	 *
	 * @param int $user_id Optional. User ID. Defaults to the current user.
	 *
	 * @since 1.0.0
	 * @return bool True when the user won the auction.
	 */
	public function is_winner( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		$winner  = $this->get_winner_id();

		return $user_id > 0 && $winner > 0 && $winner === $user_id;
	}

	/*
	|--------------------------------------------------------------------------
	| Watchlist helpers.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Get the IDs of the users watching this auction.
	 *
	 * @since 1.0.0
	 * @return int[] Array of user IDs.
	 */
	public function get_watchers() {
		$watchers = get_post_meta( $this->get_id(), '_bafw_watcher', false );

		return array_map( 'absint', (array) $watchers );
	}

	/**
	 * Check whether a user is watching this auction.
	 *
	 * @param int $user_id Optional. User ID. Defaults to the current user.
	 *
	 * @since 1.0.0
	 * @return bool True when the user is watching the auction.
	 */
	public function is_watched_by( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		return in_array( $user_id, $this->get_watchers(), true );
	}

	/**
	 * Get the number of users watching this auction.
	 *
	 * @since 1.3.0
	 * @return int Number of watchers.
	 */
	public function get_watcher_count() {
		return count( array_unique( array_filter( $this->get_watchers() ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Setters.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Set the auction type.
	 *
	 * @param string $value Auction type.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_auction_type( $value ) {
		$this->update_meta_data( '_bafw_auction_type', sanitize_key( $value ) );
	}

	/**
	 * Set the item condition.
	 *
	 * @param string $value Item condition slug.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_item_condition( $value ) {
		$this->update_meta_data( '_bafw_item_condition', sanitize_key( $value ) );
	}

	/**
	 * Set the auction start price.
	 *
	 * @param mixed $value Start price.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_start_price( $value ) {
		$this->update_meta_data( '_bafw_start_price', wc_format_decimal( $value ) );
	}

	/**
	 * Set the bid increment.
	 *
	 * @param mixed $value Bid increment.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_bid_increment( $value ) {
		$this->update_meta_data( '_bafw_bid_increment', wc_format_decimal( $value ) );
	}

	/**
	 * Set the reserve price.
	 *
	 * @param mixed $value Reserve price.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_reserve_price( $value ) {
		$this->update_meta_data( '_bafw_reserve_price', wc_format_decimal( $value ) );
	}

	/**
	 * Set the Buy It Now price.
	 *
	 * @param mixed $value Buy It Now price.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_buy_now_price( $value ) {
		$this->update_meta_data( '_bafw_buy_now_price', wc_format_decimal( $value ) );
	}

	/**
	 * Set the auction start date.
	 *
	 * @param string $value Date in `Y-m-d H:i:s` format, site local time.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_start_date( $value ) {
		$this->update_meta_data( '_bafw_start_date', $value );
	}

	/**
	 * Set the auction end date.
	 *
	 * @param string $value Date in `Y-m-d H:i:s` format, site local time.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_end_date( $value ) {
		$this->update_meta_data( '_bafw_end_date', $value );
	}

	/**
	 * Set the current highest bid.
	 *
	 * @param mixed $value Bid amount.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_current_bid( $value ) {
		$this->update_meta_data( '_bafw_current_bid', wc_format_decimal( $value ) );
	}

	/**
	 * Set the current highest bidder.
	 *
	 * @param int $value Bidder user ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_current_bidder( $value ) {
		$this->update_meta_data( '_bafw_current_bidder', absint( $value ) );
	}

	/**
	 * Set the bid count.
	 *
	 * @param int $value Bid count.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_bid_count( $value ) {
		$this->update_meta_data( '_bafw_bid_count', absint( $value ) );
	}

	/**
	 * Mark the auction as started or not started.
	 *
	 * @param bool $value Whether the auction has started.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_started( $value ) {
		$this->update_meta_data( '_bafw_started', wc_bool_to_string( $value ) );
	}

	/**
	 * Mark the auction as closed or open.
	 *
	 * @param bool $value Whether the auction is closed.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_closed( $value ) {
		$this->update_meta_data( '_bafw_closed', wc_bool_to_string( $value ) );
	}

	/**
	 * Set the auction failure reason.
	 *
	 * @param string $value One of `no_bids`, `reserve_not_met`, or an empty string.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_fail_reason( $value ) {
		$this->update_meta_data( '_bafw_fail_reason', sanitize_key( $value ) );
	}

	/**
	 * Set the auction winner.
	 *
	 * @param int $value Winner user ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_winner_id( $value ) {
		$this->update_meta_data( '_bafw_winner_id', absint( $value ) );
	}

	/**
	 * Set the order the auction was paid with.
	 *
	 * @param int $value Order ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_auction_order_id( $value ) {
		$this->update_meta_data( '_bafw_order_id', absint( $value ) );
	}

	/**
	 * Mark the auction as paid or unpaid.
	 *
	 * @param bool $value Whether the auction has been paid for.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_paid( $value ) {
		$this->update_meta_data( '_bafw_paid', wc_bool_to_string( $value ) );
	}

	/**
	 * Mark the auction as sold, or not sold, outside the store.
	 *
	 * @param bool $value Whether the lot was sold offline.
	 *
	 * @since 1.0.5
	 * @return void
	 */
	public function set_sold_offline( $value ) {
		$this->update_meta_data( '_bafw_sold_offline', wc_bool_to_string( $value ) );
	}

	/**
	 * Sync the WooCommerce price properties with the auction price.
	 *
	 * Keeping `_price` up to date lets WooCommerce sort, filter and display auctions
	 * with the same code paths it uses for regular products.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function sync_price() {
		$price = $this->get_auction_price();

		$this->set_regular_price( $price );
		$this->set_price( $price );
	}

	/*
	|--------------------------------------------------------------------------
	| WooCommerce product overrides.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Auctions are unique lots, so only one can ever be bought at a time.
	 *
	 * @since 1.0.0
	 * @return bool Always true.
	 */
	public function is_sold_individually() {
		return true;
	}

	/**
	 * Check whether the auction can currently be added to the cart.
	 *
	 * An auction is purchasable when Buy It Now is available, or when it has closed
	 * with a winner who has not paid yet and that winner is the current user.
	 *
	 * @since 1.0.0
	 * @return bool True when the auction is purchasable.
	 */
	public function is_purchasable() {
		$purchasable = false;

		if ( $this->is_buy_now_available() ) {
			$purchasable = true;
		} elseif ( $this->is_closed() && ! $this->is_paid() && $this->is_winner() ) {
			$purchasable = true;
		}

		if ( 'publish' !== $this->get_status() && ! current_user_can( 'edit_post', $this->get_id() ) ) {
			$purchasable = false;
		}

		/**
		 * Filters whether an auction is purchasable.
		 *
		 * @since 1.0.0
		 * @param bool           $purchasable Whether the auction is purchasable.
		 * @param AuctionProduct $auction     Auction product object.
		 */
		return (bool) apply_filters( 'bafw_is_purchasable', $purchasable, $this );
	}

	/**
	 * Get the add to cart URL.
	 *
	 * @since 1.0.0
	 * @return string Add to cart URL.
	 */
	public function add_to_cart_url() {
		// Build on the permalink, not the current request: the URL also goes into emails that
		// are often sent during AJAX or cron requests, where the current URL would point at
		// admin-ajax.php or wp-cron.php, and is relative so mail clients cannot resolve it.
		$url = $this->is_purchasable() && $this->is_in_stock()
			? add_query_arg( 'add-to-cart', $this->get_id(), $this->get_permalink() )
			: $this->get_permalink();

		/**
		 * Filters the auction add to cart URL.
		 *
		 * @since 1.0.0
		 * @param string         $url     Add to cart URL.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return apply_filters( 'bafw_add_to_cart_url', $url, $this );
	}

	/**
	 * Get the link the winner uses to pay for the auction.
	 *
	 * Unlike {@see add_to_cart_url()}, this does not depend on who is viewing: emails are
	 * often sent from cron, where nobody is logged in, and must still link straight to the
	 * cart. The add-to-cart request is validated when the winner opens the link.
	 *
	 * @since 1.3.4
	 * @return string Pay URL, or the product permalink when the auction cannot be paid.
	 */
	public function get_pay_url() {
		$payable = $this->is_closed() && $this->get_winner_id() && ! $this->is_paid() && ! $this->is_sold_offline() && $this->is_in_stock() && 'publish' === $this->get_status();
		$url     = $payable ? add_query_arg( 'add-to-cart', $this->get_id(), $this->get_permalink() ) : $this->get_permalink();

		/**
		 * Filters the link the winner uses to pay for an auction.
		 *
		 * @since 1.3.4
		 * @param string         $url     Pay URL.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return apply_filters( 'bafw_auction_pay_url', $url, $this );
	}

	/**
	 * Get the add to cart button text used in product loops.
	 *
	 * @since 1.0.0
	 * @return string Button text.
	 */
	public function add_to_cart_text() {
		if ( $this->is_buy_now_available() ) {
			$text = __( 'Buy it now', 'bidra-auctions-for-woocommerce' );
		} elseif ( $this->is_closed() && $this->is_winner() && ! $this->is_paid() ) {
			$text = __( 'Pay for this auction', 'bidra-auctions-for-woocommerce' );
		} elseif ( $this->is_closed() ) {
			$text = __( 'View auction', 'bidra-auctions-for-woocommerce' );
		} else {
			$text = __( 'Bid on this auction', 'bidra-auctions-for-woocommerce' );
		}

		/**
		 * Filters the auction add to cart button text.
		 *
		 * @since 1.0.0
		 * @param string         $text    Button text.
		 * @param AuctionProduct $auction Auction product object.
		 */
		return apply_filters( 'bafw_add_to_cart_text', $text, $this );
	}

	/**
	 * Get the add to cart button text used on the single product page.
	 *
	 * @since 1.0.0
	 * @return string Button text.
	 */
	public function single_add_to_cart_text() {
		return $this->add_to_cart_text();
	}

	/**
	 * Get the price HTML shown for the auction.
	 *
	 * @param string $deprecated Unused.
	 *
	 * @since 1.0.0
	 * @return string Price HTML.
	 */
	public function get_price_html( $deprecated = '' ) {
		if ( $this->get_bid_count() > 0 ) {
			$label = $this->is_closed()
				? __( 'Winning bid:', 'bidra-auctions-for-woocommerce' )
				: __( 'Current bid:', 'bidra-auctions-for-woocommerce' );
		} else {
			$label = __( 'Starting bid:', 'bidra-auctions-for-woocommerce' );
		}

		$price_html = '<span class="bafw-price-label">' . esc_html( $label ) . '</span> ' . bafw_price( $this->get_auction_price() );

		/**
		 * Filters the auction price HTML.
		 *
		 * @since 1.0.0
		 * @param string         $price_html Price HTML.
		 * @param AuctionProduct $auction    Auction product object.
		 */
		$price_html = apply_filters( 'bafw_price_html', $price_html, $this );

		// The wrapper lets live updates refresh every copy of the price on the page,
		// including the one WooCommerce prints under the product title.
		return '<span class="bafw-price" data-bafw-price="' . esc_attr( $this->get_id() ) . '">' . $price_html . '</span>';
	}
}
