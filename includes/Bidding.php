<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The bidding engine.
 *
 * Validates and records bids, and handles the front end bid submission request.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Bidding {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Runs before every bid handler (add-ons handle their own auction types at priority 15).
		add_action( 'wp_loaded', array( $this, 'record_terms_consent' ), 5 );
		add_action( 'wp_loaded', array( $this, 'handle_bid_request' ), 20 );

		// Products are also deleted outside wp-admin (REST API, WP-CLI, vendor dashboards).
		add_action( 'delete_post', array( __CLASS__, 'delete_auction_bids' ) );
	}

	/**
	 * Remove the bids of a product that is being deleted permanently.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function delete_auction_bids( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			Bids::delete_by_auction( $post_id );
		}
	}

	/**
	 * Store the bidder's consent to the auction terms when it is sent with a bid.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function record_terms_consent() {
		if ( ! isset( $_POST['bafw_place_bid'], $_POST['bafw_accept_terms'], $_POST['bafw_bid_nonce'] ) || ! is_user_logged_in() ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bafw_bid_nonce'] ) ), 'bafw_place_bid' ) ) {
			return;
		}

		if ( bafw_is_terms_consent_required( get_current_user_id() ) ) {
			bafw_record_terms_consent( get_current_user_id() );
		}
	}

	/**
	 * Handle a bid submitted from the single auction page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_bid_request() {
		if ( ! isset( $_POST['bafw_place_bid'] ) ) {
			return;
		}

		if ( ! isset( $_POST['bafw_bid_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bafw_bid_nonce'] ) ), 'bafw_place_bid' ) ) {
			wc_add_notice( __( 'The bid could not be verified. Please reload the page and try again.', 'bidra-auctions-for-woocommerce' ), 'error' );

			return;
		}

		$auction_id = absint( wp_unslash( $_POST['bafw_place_bid'] ) );

		// The bidder types in the currency they see; bids are stored in the base currency.
		$amount = bafw_get_posted_bid_amount( bafw_get_auction( $auction_id ) );

		$result = self::place_bid( $auction_id, $amount );

		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );

			return;
		}

		$auction = bafw_get_auction( $auction_id );

		wc_add_notice(
			sprintf(
				/* translators: %s: the bid amount. */
				__( 'Your bid of %s has been placed. Good luck!', 'bidra-auctions-for-woocommerce' ),
				bafw_price_text( $auction ? $auction->get_current_bid() : $amount )
			),
			'success'
		);

		wp_safe_redirect( get_permalink( $auction_id ) );
		exit;
	}

	/**
	 * Validate and record a bid.
	 *
	 * @param int   $auction_id Auction product ID.
	 * @param mixed $amount     Bid amount.
	 * @param int   $user_id    Optional. Bidder user ID. Defaults to the current user.
	 *
	 * @since 1.0.0
	 * @return true|\WP_Error True on success, WP_Error describing the problem otherwise.
	 */
	public static function place_bid( $auction_id, $amount, $user_id = 0 ) {
		$auction = bafw_get_auction( $auction_id );
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		$amount  = (float) wc_format_decimal( $amount );

		$error = self::validate( $auction, $amount, $user_id );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		$auction_id = $auction->get_id();

		if ( ! self::acquire_lock( $auction_id ) ) {
			return new \WP_Error(
				'bafw_bid_locked',
				__( 'Another bid is being processed for this auction. Please try again in a moment.', 'bidra-auctions-for-woocommerce' )
			);
		}

		// Re-read the auction so that a bid placed while this request was being validated
		// cannot be overwritten, then validate the amount one final time. The read has to
		// bypass the caches WooCommerce populated before the lock was held.
		clean_post_cache( $auction_id );
		wp_cache_delete( $auction_id, 'posts' );

		$auction = bafw_get_auction( $auction_id );
		$error   = self::validate( $auction, $amount, $user_id );

		if ( is_wp_error( $error ) ) {
			self::release_lock( $auction_id );

			return $error;
		}

		$previous_bidder = $auction->get_current_bidder();

		/**
		 * Fires before a validated bid is stored.
		 *
		 * @since 1.0.0
		 * @param AuctionProduct $auction Auction product object.
		 * @param float          $amount  Bid amount.
		 * @param int            $user_id Bidder user ID.
		 */
		do_action( 'bafw_before_place_bid', $auction, $amount, $user_id );

		$bid_id = Bids::insert(
			array(
				'auction_id' => $auction->get_id(),
				'user_id'    => $user_id,
				'bid'        => $amount,
			)
		);

		if ( ! $bid_id ) {
			self::release_lock( $auction_id );

			return new \WP_Error(
				'bafw_bid_not_saved',
				__( 'Your bid could not be saved. Please try again.', 'bidra-auctions-for-woocommerce' )
			);
		}

		// Derive the auction state from the bid table rather than incrementing the stored
		// meta, so the two can never drift apart if a write is interleaved.
		$leading = Bids::get_leading( $auction_id );

		$auction->set_current_bid( $leading ? $leading->bid : $amount );
		$auction->set_current_bidder( $leading ? absint( $leading->user_id ) : $user_id );
		$auction->set_bid_count( Bids::count( array( 'auction_id' => $auction_id ) ) );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		update_user_meta( $user_id, '_bafw_last_bid_time', microtime( true ) );

		self::release_lock( $auction_id );

		/**
		 * Fires after a bid has been placed successfully.
		 *
		 * @since 1.0.0
		 * @param int            $bid_id  Bid ID.
		 * @param AuctionProduct $auction Auction product object.
		 * @param float          $amount  Bid amount.
		 * @param int            $user_id Bidder user ID.
		 */
		do_action( 'bafw_bid_placed', $bid_id, $auction, $amount, $user_id );

		// Only announce an outbid when the lead actually changed hands.
		if ( $previous_bidder && $previous_bidder !== $user_id && $auction->get_current_bidder() !== $previous_bidder ) {
			/**
			 * Fires when a bidder has been outbid.
			 *
			 * @since 1.0.0
			 * @param int            $previous_bidder User ID of the bidder who was outbid.
			 * @param AuctionProduct $auction         Auction product object.
			 * @param float          $amount          The new highest bid.
			 */
			do_action( 'bafw_bidder_outbid', $previous_bidder, $auction, $amount );
		}

		return true;
	}

	/**
	 * How long a bid lock is honoured before it is treated as abandoned.
	 *
	 * @var int
	 * @since 1.0.0
	 */
	const LOCK_TIMEOUT = 15;

	/**
	 * Get the option name of an auction's bid lock.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return string Lock option name.
	 */
	private static function get_lock_name( $auction_id ) {
		return 'bafw_bid_lock_' . absint( $auction_id );
	}

	/**
	 * Take the bid lock for an auction.
	 *
	 * Two bidders regularly submit within the same second, so the lock has to be taken
	 * atomically: a read followed by a write would let both requests through and the
	 * second bid would overwrite the first. The insert below relies on the unique index
	 * on `option_name`, so exactly one concurrent request can win it. This is the same
	 * approach WordPress core takes in `WP_Upgrader::create_lock()`.
	 *
	 * @param int  $auction_id Auction product ID.
	 * @param bool $retry      Internal. Whether this call is the retry after clearing a
	 *                         stale lock. Default false.
	 *
	 * @since 1.0.0
	 * @return bool True when the lock was taken.
	 */
	private static function acquire_lock( $auction_id, $retry = false ) {
		global $wpdb;

		$lock_name = self::get_lock_name( $auction_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$acquired = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' )",
				$wpdb->options,
				$lock_name,
				time()
			)
		);

		if ( $acquired ) {
			return true;
		}

		// Somebody else holds the lock. Give up unless it was abandoned by a request that
		// died before it could release it, in which case take it over once.
		if ( $retry ) {
			return false;
		}

		// Read the row directly rather than through get_option(): delete_option() records
		// the name in the `notoptions` cache, so a lock taken after an earlier release in
		// the same request would read back as missing and be treated as abandoned.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$held_since = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT option_value FROM %i WHERE option_name = %s LIMIT 1',
				$wpdb->options,
				$lock_name
			)
		);

		if ( $held_since && ( $held_since + self::LOCK_TIMEOUT ) > time() ) {
			return false;
		}

		self::release_lock( $auction_id );

		return self::acquire_lock( $auction_id, true );
	}

	/**
	 * Release the bid lock for an auction.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function release_lock( $auction_id ) {
		delete_option( self::get_lock_name( $auction_id ) );
	}

	/**
	 * Validate a bid.
	 *
	 * @param AuctionProduct|false $auction Auction product object.
	 * @param float                $amount  Bid amount.
	 * @param int                  $user_id Bidder user ID.
	 *
	 * @since 1.0.0
	 * @return true|\WP_Error True when the bid is acceptable, WP_Error otherwise.
	 */
	public static function validate( $auction, $amount, $user_id ) {
		if ( ! $auction instanceof AuctionProduct ) {
			return new \WP_Error(
				'bafw_not_an_auction',
				__( 'This item is not an auction.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( ! $user_id ) {
			return new \WP_Error(
				'bafw_not_logged_in',
				__( 'You must be logged in to place a bid.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( ! $auction->has_started() ) {
			return new \WP_Error(
				'bafw_not_started',
				__( 'This auction has not started yet.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( $auction->has_ended() || $auction->is_closed() ) {
			return new \WP_Error(
				'bafw_finished',
				__( 'This auction has already finished.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( ! $auction->is_in_stock() ) {
			return new \WP_Error(
				'bafw_out_of_stock',
				__( 'This auction is out of stock and no longer accepts bids.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( $amount <= 0 ) {
			return new \WP_Error(
				'bafw_invalid_amount',
				__( 'Please enter a bid greater than zero.', 'bidra-auctions-for-woocommerce' )
			);
		}

		$maximum = bafw_get_max_bid_amount();

		if ( $amount > $maximum ) {
			return new \WP_Error(
				'bafw_amount_too_high',
				sprintf(
					/* translators: %s: the maximum allowed bid. */
					__( 'A single bid cannot be higher than %s.', 'bidra-auctions-for-woocommerce' ),
					bafw_price_text( $maximum )
				)
			);
		}

		$minimum = $auction->get_minimum_bid();

		/**
		 * Filters whether a bid amount is acceptable compared with the auction's threshold.
		 *
		 * For a regular auction the bid must be at least the minimum bid. Add-ons that add
		 * other auction types (for example reverse auctions, where a bid must be at most the
		 * threshold) change the comparison here.
		 *
		 * @since 1.3.0
		 * @param bool           $acceptable Whether the amount is acceptable.
		 * @param float          $amount     Bid amount.
		 * @param float          $minimum    The threshold returned by `get_minimum_bid()`.
		 * @param AuctionProduct $auction    Auction product object.
		 * @param int            $user_id    Bidder user ID.
		 */
		$acceptable = (bool) apply_filters( 'bafw_is_bid_amount_acceptable', $amount >= $minimum, $amount, $minimum, $auction, $user_id );

		if ( ! $acceptable ) {
			$error = new \WP_Error(
				'bafw_amount_too_low',
				sprintf(
					/* translators: %s: the minimum acceptable bid. */
					__( 'Your bid is too low. The minimum bid for this auction is %s.', 'bidra-auctions-for-woocommerce' ),
					bafw_price_text( $minimum )
				)
			);

			/**
			 * Filters the error returned for a bid amount that is not acceptable.
			 *
			 * @since 1.3.0
			 * @param \WP_Error      $error   The error.
			 * @param float          $amount  Bid amount.
			 * @param float          $minimum The threshold returned by `get_minimum_bid()`.
			 * @param AuctionProduct $auction Auction product object.
			 */
			$error = apply_filters( 'bafw_bid_amount_error', $error, $amount, $minimum, $auction );

			return is_wp_error( $error ) ? $error : new \WP_Error( 'bafw_invalid_amount', __( 'This bid amount is not accepted.', 'bidra-auctions-for-woocommerce' ) );
		}

		if ( bafw_is_terms_consent_required( $user_id ) ) {
			return new \WP_Error(
				'bafw_terms_required',
				__( 'Please accept the auction terms before placing your first bid.', 'bidra-auctions-for-woocommerce' )
			);
		}

		/**
		 * Filters the minimum number of seconds between two bids by the same user.
		 *
		 * Protects against double submissions and scripted bid floods. Return 0 to disable.
		 *
		 * @since 1.3.0
		 * @param float          $seconds Minimum seconds between bids. Default 2.
		 * @param int            $user_id Bidder user ID.
		 * @param AuctionProduct $auction Auction product object.
		 */
		$interval = (float) apply_filters( 'bafw_bid_flood_interval', 2, $user_id, $auction );
		$last_bid = (float) get_user_meta( $user_id, '_bafw_last_bid_time', true );

		if ( $interval > 0 && $last_bid > 0 && ( microtime( true ) - $last_bid ) < $interval ) {
			return new \WP_Error(
				'bafw_bid_flood',
				__( 'You are bidding too quickly. Please wait a moment and try again.', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( $auction->get_current_bidder() === $user_id && 'yes' !== get_option( 'bafw_current_bidder_can_bid', 'no' ) ) {
			return new \WP_Error(
				'bafw_already_winning',
				__( 'You are already the highest bidder on this auction.', 'bidra-auctions-for-woocommerce' )
			);
		}

		/**
		 * Filters whether a seller may bid on their own auction.
		 *
		 * Self bidding is blocked by default because it artificially inflates the price.
		 *
		 * @since 1.0.0
		 * @param bool           $allowed Whether self bidding is allowed. Default false.
		 * @param AuctionProduct $auction Auction product object.
		 * @param int            $user_id Bidder user ID.
		 */
		$can_bid_on_own = (bool) apply_filters( 'bafw_can_bid_on_own_auction', false, $auction, $user_id );

		if ( ! $can_bid_on_own && bafw_get_auction_seller_id( $auction ) === $user_id ) {
			return new \WP_Error(
				'bafw_own_auction',
				__( 'You cannot bid on your own auction.', 'bidra-auctions-for-woocommerce' )
			);
		}

		/**
		 * Filters the result of the bid validation chain.
		 *
		 * Return a WP_Error to reject a bid that passed every built-in check.
		 *
		 * @since 1.0.0
		 * @param true|\WP_Error $result  Validation result.
		 * @param AuctionProduct $auction Auction product object.
		 * @param float          $amount  Bid amount.
		 * @param int            $user_id Bidder user ID.
		 */
		return apply_filters( 'bafw_validate_bid', true, $auction, $amount, $user_id );
	}

	/**
	 * Recalculate an auction from its stored bids.
	 *
	 * Used after a bid has been deleted from the admin so that the auction meta stays
	 * consistent with the bid table.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function recalculate( $auction_id ) {
		$auction = bafw_get_auction( $auction_id );

		if ( ! $auction ) {
			return;
		}

		$leading = Bids::get_leading( $auction->get_id() );
		$count   = Bids::count( array( 'auction_id' => $auction->get_id() ) );

		$auction->set_current_bid( $leading ? $leading->bid : 0 );
		$auction->set_current_bidder( $leading ? $leading->user_id : 0 );
		$auction->set_bid_count( $count );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		/**
		 * Fires after an auction has been recalculated from its bid history.
		 *
		 * @since 1.0.0
		 * @param AuctionProduct $auction Auction product object.
		 */
		do_action( 'bafw_auction_recalculated', $auction );
	}
}
