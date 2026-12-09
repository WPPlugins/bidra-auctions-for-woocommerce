<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Data access layer for the bids table.
 *
 * Every method in this class prepares its SQL. Table and column names are bound with
 * the `%i` identifier placeholder, so no value reaches a statement by interpolation.
 * The only exceptions are the WHERE clause skeleton, which is assembled from
 * placeholders by {@see Bids::build_where()}, and the sort direction, which is chosen
 * from a two value allowlist.
 *
 * Listings: an auction that is restarted or relisted starts a new "listing". Bids carry
 * the listing they were placed in, so the bids of an earlier listing stay in the table as
 * an archive without counting towards the running auction. Unless a query asks for
 * `'listing' => 'all'`, only the bids of each auction's current listing are returned.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Bids {

	/**
	 * Auction IDs each user has bid on, cached for the request.
	 *
	 * @var array
	 * @since 1.3.0
	 */
	private static $bidded_cache = array();

	/**
	 * Get the current listing number of an auction.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.3.0
	 * @return int Listing number. 0 for an auction that was never restarted.
	 */
	public static function get_current_listing( $auction_id ) {
		return absint( get_post_meta( absint( $auction_id ), '_bafw_listing', true ) );
	}

	/**
	 * Forget the per-request caches.
	 *
	 * Called whenever bids are written or an auction starts a new listing.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function flush_cache() {
		self::$bidded_cache = array();
	}

	/**
	 * Insert a bid.
	 *
	 * @param array $args {
	 *     Bid data.
	 *
	 *     @type int   $auction_id Auction product ID.
	 *     @type int   $user_id    Bidder user ID.
	 *     @type float $bid        Bid amount.
	 *     @type int   $is_proxy   Optional. Whether the bid was placed automatically. Default 0.
	 *     @type int   $listing    Optional. Listing the bid belongs to. Defaults to the auction's current listing.
	 * }
	 *
	 * @since 1.0.0
	 * @since 1.3.0 Added the `listing` argument.
	 * @return int Inserted bid ID, or 0 on failure.
	 */
	public static function insert( $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'auction_id' => 0,
				'user_id'    => 0,
				'bid'        => 0,
				'is_proxy'   => 0,
				'listing'    => null,
			)
		);

		$data = array(
			'auction_id'   => absint( $args['auction_id'] ),
			'user_id'      => absint( $args['user_id'] ),
			'bid'          => (float) wc_format_decimal( $args['bid'] ),
			'is_proxy'     => $args['is_proxy'] ? 1 : 0,
			'listing'      => is_null( $args['listing'] ) ? self::get_current_listing( $args['auction_id'] ) : absint( $args['listing'] ),
			'date_created' => current_time( 'mysql' ),
		);

		if ( ! $data['auction_id'] || ! $data['user_id'] ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			Installer::get_bids_table(),
			$data,
			array( '%d', '%d', '%f', '%d', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return 0;
		}

		$bid_id = (int) $wpdb->insert_id;

		self::$bidded_cache = array();

		/**
		 * Fires after a bid row has been written to the database.
		 *
		 * @since 1.0.0
		 * @param int   $bid_id Bid ID.
		 * @param array $data   Bid data that was stored.
		 */
		do_action( 'bafw_bid_inserted', $bid_id, $data );

		return $bid_id;
	}

	/**
	 * Query bids.
	 *
	 * @param array $args {
	 *     Optional. Query arguments.
	 *
	 *     @type int        $auction_id       Filter by auction ID. Default 0 (no filter).
	 *     @type int        $user_id          Filter by bidder ID. Default 0 (no filter).
	 *     @type string     $search           Search term matched against the bid amount. Default empty.
	 *     @type string|int $listing          `current` for each auction's current listing, `all` for every
	 *                                        listing, or a listing number. Default `current`.
	 *     @type int[]      $exclude_auctions Auction IDs whose bids are left out. Default empty.
	 *     @type string     $orderby          Column to order by. Default `date_created`.
	 *     @type string     $order            Sort direction, `ASC` or `DESC`. Default `DESC`.
	 *     @type int        $per_page         Number of rows to return. Use -1 for all. Default 20.
	 *     @type int        $page             Page number. Default 1.
	 * }
	 *
	 * @since 1.0.0
	 * @since 1.3.0 Added the `listing` and `exclude_auctions` arguments.
	 * @return object[] Array of bid rows.
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'auction_id'       => 0,
				'user_id'          => 0,
				'search'           => '',
				'listing'          => 'current',
				'exclude_auctions' => array(),
				'orderby'          => 'date_created',
				'order'            => 'DESC',
				'per_page'         => 20,
				'page'             => 1,
			)
		);

		list( $where, $params ) = self::build_where( $args );

		$order = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$limit = '';

		// Equal amounts are listed in the order they were placed: the earlier bid leads.
		$tie_order = 'bid' === $args['orderby'] ? 'ASC' : $order;

		// The placeholders are filled in this order: table name, the WHERE values built by
		// build_where(), the ORDER BY column, and finally the LIMIT values.
		$params = array_merge(
			array( Installer::get_bids_table() ),
			$params,
			array( self::sanitize_orderby( $args['orderby'] ) )
		);

		if ( (int) $args['per_page'] > 0 ) {
			$offset   = max( 0, ( absint( $args['page'] ) - 1 ) ) * absint( $args['per_page'] );
			$limit    = 'LIMIT %d OFFSET %d';
			$params[] = absint( $args['per_page'] );
			$params[] = $offset;
		}

		// The table name and the ORDER BY column use the %i identifier placeholder, and the
		// sort direction is chosen from an allowlist above, so nothing user supplied is ever
		// interpolated into the statement. The placeholders inside $where and $limit are
		// invisible to the placeholder sniff, so it miscounts the replacements; they are
		// matched by construction above.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE {$where} ORDER BY %i {$order}, id {$tie_order} {$limit}",
				$params
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Count bids matching a set of query arguments.
	 *
	 * @param array $args Optional. Same arguments as {@see Bids::query()}.
	 *
	 * @since 1.0.0
	 * @return int Number of matching rows.
	 */
	public static function count( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'auction_id'       => 0,
				'user_id'          => 0,
				'search'           => '',
				'listing'          => 'current',
				'exclude_auctions' => array(),
			)
		);

		list( $where, $params ) = self::build_where( $args );

		// See the note in query(): the table name is bound with the %i placeholder, and $where only
		// holds fixed SQL with placeholders whose values are bound in $params.
		array_unshift( $params, Installer::get_bids_table() );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(id) FROM %i WHERE {$where}",
				$params
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

		return absint( $count );
	}

	/**
	 * Get a single bid by ID.
	 *
	 * @param int $bid_id Bid ID.
	 *
	 * @since 1.0.0
	 * @return object|null Bid row, or null when it does not exist.
	 */
	public static function get( $bid_id ) {
		global $wpdb;

		$bid_id = absint( $bid_id );

		if ( ! $bid_id ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Installer::get_bids_table(), $bid_id ) );
	}

	/**
	 * Get the highest bid placed on an auction's current listing.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return object|null Bid row, or null when the auction has no bids.
	 */
	public static function get_highest( $auction_id ) {
		return self::get_extreme( $auction_id, 'DESC' );
	}

	/**
	 * Get the lowest bid placed on an auction's current listing.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.3.0
	 * @return object|null Bid row, or null when the auction has no bids.
	 */
	public static function get_lowest( $auction_id ) {
		return self::get_extreme( $auction_id, 'ASC' );
	}

	/**
	 * Get the bid that currently leads an auction.
	 *
	 * This is the highest bid for a regular auction. Add-ons that introduce other auction
	 * types (for example reverse auctions, where the lowest bid leads) change it with the
	 * `bafw_leading_bid` filter. The bidding engine derives the current bid and bidder
	 * from this bid.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.3.0
	 * @return object|null Bid row, or null when the auction has no bids.
	 */
	public static function get_leading( $auction_id ) {
		$auction_id = absint( $auction_id );

		/**
		 * Filters the bid that currently leads an auction.
		 *
		 * @since 1.3.0
		 * @param object|null $bid        Leading bid row (the highest bid), or null without bids.
		 * @param int         $auction_id Auction product ID.
		 */
		$bid = apply_filters( 'bafw_leading_bid', self::get_highest( $auction_id ), $auction_id );

		return is_object( $bid ) ? $bid : null;
	}

	/**
	 * Get the highest or lowest bid of an auction's current listing.
	 *
	 * Ties go to the bid that was placed first.
	 *
	 * @param int    $auction_id Auction product ID.
	 * @param string $order      `DESC` for the highest bid, `ASC` for the lowest.
	 *
	 * @since 1.3.0
	 * @return object|null Bid row, or null when the auction has no bids.
	 */
	private static function get_extreme( $auction_id, $order ) {
		global $wpdb;

		$auction_id = absint( $auction_id );

		if ( ! $auction_id ) {
			return null;
		}

		$listing = self::get_current_listing( $auction_id );

		if ( 'ASC' === $order ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE auction_id = %d AND listing = %d ORDER BY bid ASC, id ASC LIMIT 1',
					Installer::get_bids_table(),
					$auction_id,
					$listing
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE auction_id = %d AND listing = %d ORDER BY bid DESC, id ASC LIMIT 1',
				Installer::get_bids_table(),
				$auction_id,
				$listing
			)
		);
	}

	/**
	 * Delete a single bid.
	 *
	 * @param int $bid_id Bid ID.
	 *
	 * @since 1.0.0
	 * @return bool True when a row was deleted.
	 */
	public static function delete( $bid_id ) {
		global $wpdb;

		$bid_id = absint( $bid_id );

		if ( ! $bid_id ) {
			return false;
		}

		$bid = self::get( $bid_id );

		if ( ! $bid ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( Installer::get_bids_table(), array( 'id' => $bid_id ), array( '%d' ) );

		if ( ! $deleted ) {
			return false;
		}

		self::$bidded_cache = array();

		/**
		 * Fires after a bid has been deleted.
		 *
		 * @since 1.0.0
		 * @param int    $bid_id Bid ID.
		 * @param object $bid    The bid row that was deleted.
		 */
		do_action( 'bafw_bid_deleted', $bid_id, $bid );

		return true;
	}

	/**
	 * Delete every bid placed on an auction, in every listing.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return int Number of deleted rows.
	 */
	public static function delete_by_auction( $auction_id ) {
		global $wpdb;

		$auction_id = absint( $auction_id );

		if ( ! $auction_id ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( Installer::get_bids_table(), array( 'auction_id' => $auction_id ), array( '%d' ) );

		self::$bidded_cache = array();

		return absint( $deleted );
	}

	/**
	 * Get the IDs of the auctions a user has bid on, in their current listing.
	 *
	 * @param int $user_id Bidder user ID.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs, most recently bid on first.
	 */
	public static function get_bidded_auction_ids( $user_id ) {
		global $wpdb;

		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return array();
		}

		if ( isset( self::$bidded_cache[ $user_id ] ) ) {
			return self::$bidded_cache[ $user_id ];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT auction_id FROM %i WHERE user_id = %d AND listing = ( SELECT COALESCE( MAX( CAST( pm.meta_value AS UNSIGNED ) ), 0 ) FROM %i pm WHERE pm.post_id = auction_id AND pm.meta_key = '_bafw_listing' ) GROUP BY auction_id ORDER BY MAX(date_created) DESC",
				Installer::get_bids_table(),
				$user_id,
				$wpdb->postmeta
			)
		);

		self::$bidded_cache[ $user_id ] = array_map( 'absint', (array) $ids );

		return self::$bidded_cache[ $user_id ];
	}

	/**
	 * Check whether a user has bid on an auction's current listing.
	 *
	 * @param int $auction_id Auction product ID.
	 * @param int $user_id    Bidder user ID.
	 *
	 * @since 1.3.0
	 * @return bool True when the user has placed at least one bid.
	 */
	public static function has_user_bid( $auction_id, $user_id ) {
		return in_array( absint( $auction_id ), self::get_bidded_auction_ids( $user_id ), true );
	}

	/**
	 * Get the number of distinct bidders on an auction's current listing.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return int Number of distinct bidders.
	 */
	public static function get_bidder_count( $auction_id ) {
		global $wpdb;

		$auction_id = absint( $auction_id );

		if ( ! $auction_id ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT user_id) FROM %i WHERE auction_id = %d AND listing = %d',
				Installer::get_bids_table(),
				$auction_id,
				self::get_current_listing( $auction_id )
			)
		);

		return absint( $count );
	}

	/**
	 * Get the IDs of the users who bid on an auction's current listing.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.3.0
	 * @return int[] Array of user IDs.
	 */
	public static function get_bidder_ids( $auction_id ) {
		global $wpdb;

		$auction_id = absint( $auction_id );

		if ( ! $auction_id ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT user_id FROM %i WHERE auction_id = %d AND listing = %d',
				Installer::get_bids_table(),
				$auction_id,
				self::get_current_listing( $auction_id )
			)
		);

		return array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	}

	/**
	 * Build the WHERE clause and its parameters for a query.
	 *
	 * @param array $args Query arguments.
	 *
	 * @since 1.0.0
	 * @return array Array containing the WHERE clause and the parameter list.
	 */
	private static function build_where( $args ) {
		global $wpdb;

		$where   = array( '1=1' );
		$params  = array();
		$listing = isset( $args['listing'] ) ? $args['listing'] : 'current';

		if ( ! empty( $args['auction_id'] ) ) {
			$where[]  = 'auction_id = %d';
			$params[] = absint( $args['auction_id'] );
		}

		if ( 'all' !== $listing ) {
			if ( is_numeric( $listing ) ) {
				$where[]  = 'listing = %d';
				$params[] = absint( $listing );
			} elseif ( ! empty( $args['auction_id'] ) ) {
				$where[]  = 'listing = %d';
				$params[] = self::get_current_listing( $args['auction_id'] );
			} else {
				// Several auctions at once: match each bid against its own auction's listing.
				$where[]  = "listing = ( SELECT COALESCE( MAX( CAST( pm.meta_value AS UNSIGNED ) ), 0 ) FROM %i pm WHERE pm.post_id = auction_id AND pm.meta_key = '_bafw_listing' )";
				$params[] = $wpdb->postmeta;
			}
		}

		if ( ! empty( $args['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$params[] = absint( $args['user_id'] );
		}

		if ( ! empty( $args['exclude_auctions'] ) ) {
			$exclude = array_values( array_filter( array_map( 'absint', (array) $args['exclude_auctions'] ) ) );

			if ( ! empty( $exclude ) ) {
				$where[] = 'auction_id NOT IN (' . implode( ', ', array_fill( 0, count( $exclude ), '%d' ) ) . ')';
				$params  = array_merge( $params, $exclude );
			}
		}

		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'bid LIKE %s';
			$params[] = '%' . $wpdb->esc_like( wc_clean( $args['search'] ) ) . '%';
		}

		return array( implode( ' AND ', $where ), $params );
	}

	/**
	 * Restrict the orderby column to a known allowlist.
	 *
	 * @param string $orderby Requested column.
	 *
	 * @since 1.0.0
	 * @return string Safe column name.
	 */
	private static function sanitize_orderby( $orderby ) {
		$allowed = array( 'id', 'auction_id', 'user_id', 'bid', 'date_created' );

		return in_array( $orderby, $allowed, true ) ? $orderby : 'date_created';
	}
}
