<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Starts and closes auctions.
 *
 * A WP-Cron event does the bulk of the work. Because WP-Cron only fires when the site
 * receives traffic, {@see Scheduler::maybe_transition()} is also called whenever an
 * auction is rendered so that a visitor never sees a stale auction.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Scheduler {

	/**
	 * Name of the recurring cron event.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	const EVENT = 'bafw_check_auctions';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'cron_schedules', array( $this, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected, WordPress.WP.CronInterval.CronSchedulesInterval
		add_action( 'init', array( $this, 'schedule_event' ), 20 );
		add_action( self::EVENT, array( __CLASS__, 'check_auctions' ) );
	}

	/**
	 * Register the one minute cron schedule.
	 *
	 * @param array $schedules Existing cron schedules.
	 *
	 * @since 1.0.0
	 * @return array Cron schedules including the plugin schedule.
	 */
	public function add_schedule( $schedules ) {
		// Auctions close on the minute, so a coarser interval would leave finished auctions
		// accepting bids. The routine itself is a single indexed query and exits immediately
		// when nothing is due.
		$schedules['bafw_every_minute'] = array(
			'interval' => MINUTE_IN_SECONDS,
			'display'  => __( 'Every minute (Bidra Auctions)', 'bidra-auctions-for-woocommerce' ),
		);

		return $schedules;
	}

	/**
	 * Schedule the recurring event if it is not scheduled yet.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function schedule_event() {
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'bafw_every_minute', self::EVENT );
		}
	}

	/**
	 * Remove the recurring event.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function unschedule_event() {
		wp_clear_scheduled_hook( self::EVENT );
	}

	/**
	 * Start and close every auction that is due.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function check_auctions() {
		/**
		 * Filters how many auctions are processed per cron run.
		 *
		 * @since 1.0.0
		 * @param int $limit Number of auctions processed per run.
		 */
		$limit = (int) apply_filters( 'bafw_auctions_per_cron_run', 50 );

		foreach ( self::get_auctions_to_start( $limit ) as $auction_id ) {
			$auction = bafw_get_auction( $auction_id );

			if ( $auction ) {
				self::start_auction( $auction );
			}
		}

		foreach ( self::get_auctions_to_close( $limit ) as $auction_id ) {
			$auction = bafw_get_auction( $auction_id );

			if ( $auction ) {
				self::close_auction( $auction );
			}
		}
	}

	/**
	 * Start or close a single auction if its state is out of date.
	 *
	 * @param AuctionProduct|int $auction Auction product object or ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function maybe_transition( $auction ) {
		$auction = bafw_get_auction( $auction );

		if ( ! $auction || $auction->is_closed() ) {
			return;
		}

		if ( $auction->has_ended() ) {
			self::close_auction( $auction );

			return;
		}

		if ( $auction->has_started() && 'yes' !== $auction->get_meta( '_bafw_started' ) ) {
			self::start_auction( $auction );
		}
	}

	/**
	 * Mark an auction as started.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function start_auction( $auction ) {
		if ( ! $auction instanceof AuctionProduct || 'yes' === $auction->get_meta( '_bafw_started' ) ) {
			return;
		}

		$auction->set_started( true );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		/**
		 * Fires when an auction starts.
		 *
		 * @since 1.0.0
		 * @param AuctionProduct $auction Auction product object.
		 */
		do_action( 'bafw_auction_started', $auction );
	}

	/**
	 * Close an auction and resolve its outcome.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function close_auction( $auction ) {
		if ( ! $auction instanceof AuctionProduct || $auction->is_closed() ) {
			return;
		}

		$fail_reason = '';
		$winner_id   = 0;

		if ( $auction->get_bid_count() < 1 ) {
			$fail_reason = 'no_bids';
		} elseif ( ! $auction->is_reserve_met() ) {
			$fail_reason = 'reserve_not_met';
		} else {
			$winner_id = $auction->get_current_bidder();
		}

		$auction->set_closed( true );
		$auction->set_started( true );
		$auction->set_fail_reason( $fail_reason );
		$auction->set_winner_id( $winner_id );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		/**
		 * Fires when an auction closes, whether or not it sold.
		 *
		 * @since 1.0.0
		 * @param AuctionProduct $auction     Auction product object.
		 * @param int            $winner_id   Winner user ID, or 0 when the auction failed.
		 * @param string         $fail_reason Failure reason, or an empty string when it sold.
		 */
		do_action( 'bafw_auction_closed', $auction, $winner_id, $fail_reason );

		if ( $winner_id ) {
			/**
			 * Fires when an auction closes with a winner.
			 *
			 * @since 1.0.0
			 * @param AuctionProduct $auction   Auction product object.
			 * @param int            $winner_id Winner user ID.
			 */
			do_action( 'bafw_auction_won', $auction, $winner_id );
		} else {
			/**
			 * Fires when an auction closes without a winner.
			 *
			 * @since 1.0.0
			 * @param AuctionProduct $auction     Auction product object.
			 * @param string         $fail_reason Either `no_bids` or `reserve_not_met`.
			 */
			do_action( 'bafw_auction_failed', $auction, $fail_reason );
		}
	}

	/**
	 * End a running auction straight away.
	 *
	 * The outcome is resolved as if the end time had just passed: the highest bidder
	 * wins when the reserve is met.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 *
	 * @since 1.0.5
	 * @return void
	 */
	public static function end_now( $auction ) {
		if ( ! $auction instanceof AuctionProduct || $auction->is_closed() ) {
			return;
		}

		$auction->set_end_date( current_time( 'mysql' ) );

		self::close_auction( $auction );
	}

	/**
	 * Close an auction as sold outside the store.
	 *
	 * Used when the store sells the lot directly, so there is no winning bidder or order.
	 * The auction is closed, recorded as sold and paid, and taken out of stock.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 *
	 * @since 1.0.5
	 * @return void
	 */
	public static function mark_sold_offline( $auction ) {
		if ( ! $auction instanceof AuctionProduct || $auction->is_sold() ) {
			return;
		}

		$was_closed = $auction->is_closed();

		if ( ! $was_closed ) {
			$auction->set_end_date( current_time( 'mysql' ) );
		}

		$auction->set_closed( true );
		$auction->set_started( true );
		$auction->set_fail_reason( '' );
		$auction->set_winner_id( 0 );
		$auction->set_sold_offline( true );
		$auction->set_paid( true );
		$auction->set_stock_status( 'outofstock' );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		// An auction that already closed unsold has announced its closing before.
		if ( ! $was_closed ) {
			/** This action is documented in includes/Scheduler.php */
			do_action( 'bafw_auction_closed', $auction, 0, '' );
		}

		/**
		 * Fires when an auction is marked as sold outside the store.
		 *
		 * @since 1.0.5
		 * @param AuctionProduct $auction Auction product object.
		 */
		do_action( 'bafw_auction_sold_offline', $auction );
	}

	/**
	 * Move the end of an open auction further into the future.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 * @param int            $seconds Number of seconds to add to the end date.
	 *
	 * @since 1.3.0
	 * @return bool True when the auction was extended.
	 */
	public static function extend( $auction, $seconds ) {
		$seconds = absint( $seconds );

		if ( ! $auction instanceof AuctionProduct || $auction->is_closed() || ! $seconds || ! $auction->get_end_timestamp() ) {
			return false;
		}

		// An auction whose end has just passed is extended from now, not from the missed end.
		$new_end = max( $auction->get_end_timestamp(), time() ) + $seconds;

		$auction->set_end_date( wp_date( 'Y-m-d H:i:s', $new_end ) );
		$auction->save();

		ProductType::sync_visibility( $auction );

		/**
		 * Fires after the store extended an auction.
		 *
		 * @since 1.3.0
		 * @param AuctionProduct $auction Auction product object.
		 * @param int            $new_end New end as a Unix timestamp.
		 * @param int            $seconds Number of seconds that were added.
		 */
		do_action( 'bafw_auction_extended', $auction, $new_end, $seconds );

		return true;
	}

	/**
	 * Restart an auction as a new listing.
	 *
	 * The auction starts now and runs for as long as it did before. Its bids are kept in
	 * the bid table as an archive (an earlier listing) and no longer count; winner, order
	 * and payment state are cleared. An auction that has been paid for cannot be restarted.
	 *
	 * @param AuctionProduct $auction  Auction product object.
	 * @param int            $duration Optional. Length of the new listing in seconds. Defaults
	 *                                 to the length of the previous one (7 days when unknown).
	 *
	 * @since 1.3.0
	 * @return bool True when the auction was restarted.
	 */
	public static function restart( $auction, $duration = 0 ) {
		if ( ! $auction instanceof AuctionProduct || $auction->is_paid() ) {
			return false;
		}

		$duration = absint( $duration );

		if ( ! $duration ) {
			$start    = $auction->get_start_timestamp();
			$end      = $auction->get_end_timestamp();
			$duration = $start && $end > $start ? $end - $start : 7 * DAY_IN_SECONDS;
		}

		/**
		 * Filters how long a restarted auction runs.
		 *
		 * @since 1.3.0
		 * @param int            $duration Length of the new listing in seconds.
		 * @param AuctionProduct $auction  Auction product object.
		 */
		$duration         = max( HOUR_IN_SECONDS, absint( apply_filters( 'bafw_restart_duration', $duration, $auction ) ) );
		$previous_bidders = Bids::get_bidder_ids( $auction->get_id() );
		$now              = time();

		bafw_start_new_listing( $auction );

		$auction->set_start_date( wp_date( 'Y-m-d H:i:s', $now ) );
		$auction->set_end_date( wp_date( 'Y-m-d H:i:s', $now + $duration ) );
		$auction->set_current_bid( 0 );
		$auction->set_current_bidder( 0 );
		$auction->set_bid_count( 0 );
		$auction->set_started( true );
		$auction->set_closed( false );
		$auction->set_fail_reason( '' );
		$auction->set_winner_id( 0 );
		$auction->set_auction_order_id( 0 );
		$auction->set_paid( false );
		$auction->set_sold_offline( false );
		$auction->set_stock_status( 'instock' );
		$auction->sync_price();
		$auction->save();

		ProductType::sync_visibility( $auction );

		/**
		 * Fires after an auction was restarted as a new listing.
		 *
		 * @since 1.3.0
		 * @param AuctionProduct $auction          Auction product object.
		 * @param int[]          $previous_bidders User IDs who bid on the previous listing.
		 */
		do_action( 'bafw_auction_restarted', $auction, $previous_bidders );

		return true;
	}

	/**
	 * Get the IDs of auctions whose start time has passed.
	 *
	 * @param int $limit Maximum number of IDs to return.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs.
	 */
	private static function get_auctions_to_start( $limit ) {
		return self::query_auctions(
			$limit,
			array(
				'taxonomy' => 'auction_visibility',
				'field'    => 'slug',
				'terms'    => array( 'future' ),
				'operator' => 'IN',
			),
			array(
				'key'     => '_bafw_start_date',
				'value'   => current_time( 'mysql' ),
				'compare' => '<=',
				'type'    => 'DATETIME',
			)
		);
	}

	/**
	 * Get the IDs of auctions whose end time has passed.
	 *
	 * @param int $limit Maximum number of IDs to return.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs.
	 */
	private static function get_auctions_to_close( $limit ) {
		return self::query_auctions(
			$limit,
			array(
				'taxonomy' => 'auction_visibility',
				'field'    => 'slug',
				'terms'    => array( 'finished' ),
				'operator' => 'NOT IN',
			),
			array(
				'key'     => '_bafw_end_date',
				'value'   => current_time( 'mysql' ),
				'compare' => '<=',
				'type'    => 'DATETIME',
			)
		);
	}

	/**
	 * Run an auction lookup query.
	 *
	 * @param int   $limit             Maximum number of IDs to return.
	 * @param array $visibility_clause Auction visibility tax query clause.
	 * @param array $date_clause       Meta query clause for the relevant date.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs.
	 */
	private static function query_auctions( $limit, $visibility_clause, $date_clause ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => absint( $limit ),
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					'relation' => 'AND',
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'auction' ),
					),
					$visibility_clause,
				),
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					$date_clause,
				),
			)
		);

		return array_map( 'absint', $query->posts );
	}
}
