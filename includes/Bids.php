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
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Bids {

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
	 * }
	 *
	 * @since 1.0.0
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
			)
		);

		$data = array(
			'auction_id'   => absint( $args['auction_id'] ),
			'user_id'      => absint( $args['user_id'] ),
			'bid'          => (float) wc_format_decimal( $args['bid'] ),
			'is_proxy'     => $args['is_proxy'] ? 1 : 0,
			'date_created' => current_time( 'mysql' ),
		);

		if ( ! $data['auction_id'] || ! $data['user_id'] ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			Installer::get_bids_table(),
			$data,
			array( '%d', '%d', '%f', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return 0;
		}

		$bid_id = (int) $wpdb->insert_id;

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
	 *     @type int    $auction_id Filter by auction ID. Default 0 (no filter).
	 *     @type int    $user_id    Filter by bidder ID. Default 0 (no filter).
	 *     @type string $search     Search term matched against the bid amount. Default empty.
	 *     @type string $orderby    Column to order by. Default `date_created`.
	 *     @type string $order      Sort direction, `ASC` or `DESC`. Default `DESC`.
	 *     @type int    $per_page   Number of rows to return. Use -1 for all. Default 20.
	 *     @type int    $page       Page number. Default 1.
	 * }
	 *
	 * @since 1.0.0
	 * @return object[] Array of bid rows.
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'auction_id' => 0,
				'user_id'    => 0,
				'search'     => '',
				'orderby'    => 'date_created',
				'order'      => 'DESC',
				'per_page'   => 20,
				'page'       => 1,
			)
		);

		list( $where, $params ) = self::build_where( $args );

		$order = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$limit = '';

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
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sql = $wpdb->prepare(
			"SELECT * FROM %i WHERE {$where} ORDER BY %i {$order} {$limit}",
			$params
		);

		$results = $wpdb->get_results( $sql );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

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
				'auction_id' => 0,
				'user_id'    => 0,
				'search'     => '',
			)
		);

		list( $where, $params ) = self::build_where( $args );

		// See the note in query(): the table name is bound with the %i placeholder.
		array_unshift( $params, Installer::get_bids_table() );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sql = $wpdb->prepare(
			"SELECT COUNT(id) FROM %i WHERE {$where}",
			$params
		);

		$count = $wpdb->get_var( $sql );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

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
	 * Get the highest bid placed on an auction.
	 *
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.0.0
	 * @return object|null Bid row, or null when the auction has no bids.
	 */
	public static function get_highest( $auction_id ) {
		global $wpdb;

		$auction_id = absint( $auction_id );

		if ( ! $auction_id ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE auction_id = %d ORDER BY bid DESC, id ASC LIMIT 1',
				Installer::get_bids_table(),
				$auction_id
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
	 * Delete every bid placed on an auction.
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

		return absint( $deleted );
	}

	/**
	 * Get the IDs of the auctions a user has bid on.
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

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT auction_id FROM %i WHERE user_id = %d GROUP BY auction_id ORDER BY MAX(date_created) DESC',
				Installer::get_bids_table(),
				$user_id
			)
		);

		return array_map( 'absint', (array) $ids );
	}

	/**
	 * Get the number of distinct bidders on an auction.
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
				'SELECT COUNT(DISTINCT user_id) FROM %i WHERE auction_id = %d',
				Installer::get_bids_table(),
				$auction_id
			)
		);

		return absint( $count );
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

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['auction_id'] ) ) {
			$where[]  = 'auction_id = %d';
			$params[] = absint( $args['auction_id'] );
		}

		if ( ! empty( $args['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$params[] = absint( $args['user_id'] );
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
