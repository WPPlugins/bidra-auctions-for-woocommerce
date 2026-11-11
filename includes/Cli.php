<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * WP-CLI commands for auctions and bids.
 *
 * Registered as `wp bafw auctions <list|close|restart>` and `wp bafw bids <list|delete>`.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 */
class Cli {

	/**
	 * Register the commands.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function register() {
		\WP_CLI::add_command( 'bafw auctions list', array( __CLASS__, 'auctions_list' ) );
		\WP_CLI::add_command( 'bafw auctions close', array( __CLASS__, 'auctions_close' ) );
		\WP_CLI::add_command( 'bafw auctions restart', array( __CLASS__, 'auctions_restart' ) );
		\WP_CLI::add_command( 'bafw bids list', array( __CLASS__, 'bids_list' ) );
		\WP_CLI::add_command( 'bafw bids delete', array( __CLASS__, 'bids_delete' ) );
	}

	/**
	 * Get the lifecycle status of an auction.
	 *
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 *
	 * @since 1.3.0
	 * @return string `scheduled`, `running`, `sold` or `failed`.
	 */
	private static function get_status( $auction ) {
		if ( $auction->is_closed() ) {
			return $auction->is_sold() ? 'sold' : 'failed';
		}

		return $auction->is_scheduled() ? 'scheduled' : 'running';
	}

	/**
	 * Lists auctions.
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : Only list auctions in this state.
	 * ---
	 * options:
	 *   - running
	 *   - scheduled
	 *   - finished
	 *   - sold
	 *   - failed
	 * ---
	 *
	 * [--limit=<number>]
	 * : Maximum number of auctions to list.
	 * ---
	 * default: 50
	 * ---
	 *
	 * [--fields=<fields>]
	 * : Comma separated list of fields to show.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 *   - ids
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp bafw auctions list --status=running
	 *     wp bafw auctions list --format=ids
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function auctions_list( $args, $assoc_args ) {
		$status    = isset( $assoc_args['status'] ) ? sanitize_key( $assoc_args['status'] ) : '';
		$tax_query = array(
			array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => array( 'auction' ),
			),
		);

		$visibility = array(
			'running'   => array( array( 'finished', 'future' ), 'NOT IN' ),
			'scheduled' => array( array( 'future' ), 'IN' ),
			'finished'  => array( array( 'finished' ), 'IN' ),
			'sold'      => array( array( 'sold' ), 'IN' ),
			'failed'    => array( array( 'finished' ), 'IN' ),
		);

		if ( $status && ! isset( $visibility[ $status ] ) ) {
			\WP_CLI::error( sprintf( 'Unknown status "%s".', $status ) );
		}

		if ( $status ) {
			$tax_query[] = array(
				'taxonomy' => 'auction_visibility',
				'field'    => 'slug',
				'terms'    => $visibility[ $status ][0],
				'operator' => $visibility[ $status ][1],
			);
		}

		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'private', 'draft', 'pending' ),
			'posts_per_page' => isset( $assoc_args['limit'] ) ? max( 1, absint( $assoc_args['limit'] ) ) : 50,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		if ( 'failed' === $status ) {
			$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_bafw_fail_reason',
					'value'   => '',
					'compare' => '!=',
				),
			);
		}

		$query = new \WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $auction_id ) {
			$auction = bafw_get_auction( $auction_id );

			if ( ! $auction ) {
				continue;
			}

			$items[] = array(
				'ID'          => $auction->get_id(),
				'name'        => $auction->get_name(),
				'status'      => self::get_status( $auction ),
				'current_bid' => wc_format_decimal( $auction->get_auction_price(), bafw_get_base_price_decimals() ),
				'bids'        => $auction->get_bid_count(),
				'start_date'  => $auction->get_start_date(),
				'end_date'    => $auction->get_end_date(),
				'winner_id'   => $auction->get_winner_id(),
				'paid'        => $auction->is_paid() ? 'yes' : 'no',
				'listing'     => $auction->get_listing(),
			);
		}

		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

		if ( 'ids' === $format ) {
			\WP_CLI::line( implode( ' ', wp_list_pluck( $items, 'ID' ) ) );

			return;
		}

		$fields = isset( $assoc_args['fields'] ) ? array_map( 'trim', explode( ',', $assoc_args['fields'] ) ) : array( 'ID', 'name', 'status', 'current_bid', 'bids', 'end_date', 'winner_id', 'paid' );

		\WP_CLI\Utils\format_items( $format, $items, $fields );
	}

	/**
	 * Closes one or more auctions now.
	 *
	 * The highest bidder wins when the reserve is met, exactly as if the auction had
	 * reached its end date.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more auction product IDs.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bafw auctions close 123
	 *
	 * @param array $args Positional arguments.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function auctions_close( $args ) {
		foreach ( $args as $auction_id ) {
			$auction = bafw_get_auction( absint( $auction_id ) );

			if ( ! $auction ) {
				\WP_CLI::warning( sprintf( 'Product %d is not an auction.', absint( $auction_id ) ) );
				continue;
			}

			if ( $auction->is_closed() ) {
				\WP_CLI::warning( sprintf( 'Auction %d is already closed.', $auction->get_id() ) );
				continue;
			}

			Scheduler::end_now( $auction );

			$auction = bafw_get_auction( $auction->get_id() );

			\WP_CLI::success(
				$auction->get_winner_id()
					? sprintf( 'Auction %1$d closed. Winner: user %2$d with %3$s.', $auction->get_id(), $auction->get_winner_id(), wc_format_decimal( $auction->get_current_bid(), bafw_get_base_price_decimals() ) )
					: sprintf( 'Auction %d closed without a winner.', $auction->get_id() )
			);
		}
	}

	/**
	 * Restarts one or more auctions as a new listing.
	 *
	 * The auction starts now and runs as long as it did before. Its bids are archived
	 * (they stay in the bid table as a previous listing) and the winner and order are
	 * cleared. An auction that has been paid for cannot be restarted.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more auction product IDs.
	 *
	 * [--days=<days>]
	 * : Length of the new listing in days. Defaults to the length of the previous listing.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bafw auctions restart 123 --days=7 --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function auctions_restart( $args, $assoc_args ) {
		\WP_CLI::confirm( 'Restart the auction(s)? Bids are archived and the winner is cleared.', $assoc_args );

		$duration = isset( $assoc_args['days'] ) ? max( 0, (float) $assoc_args['days'] ) * DAY_IN_SECONDS : 0;

		foreach ( $args as $auction_id ) {
			$auction = bafw_get_auction( absint( $auction_id ) );

			if ( ! $auction ) {
				\WP_CLI::warning( sprintf( 'Product %d is not an auction.', absint( $auction_id ) ) );
				continue;
			}

			if ( ! Scheduler::restart( $auction, (int) $duration ) ) {
				\WP_CLI::warning( sprintf( 'Auction %d has been paid for and cannot be restarted.', $auction->get_id() ) );
				continue;
			}

			$auction = bafw_get_auction( $auction->get_id() );

			\WP_CLI::success( sprintf( 'Auction %1$d restarted (listing %2$d). It ends on %3$s.', $auction->get_id(), $auction->get_listing(), $auction->get_end_date() ) );
		}
	}

	/**
	 * Lists bids.
	 *
	 * ## OPTIONS
	 *
	 * [--auction=<id>]
	 * : Only list bids on this auction.
	 *
	 * [--user=<id>]
	 * : Only list bids by this user.
	 *
	 * [--all-listings]
	 * : Include the archived bids of earlier listings.
	 *
	 * [--limit=<number>]
	 * : Maximum number of bids to list.
	 * ---
	 * default: 50
	 * ---
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 *   - ids
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp bafw bids list --auction=123
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function bids_list( $args, $assoc_args ) {
		$bids = Bids::query(
			array(
				'auction_id' => isset( $assoc_args['auction'] ) ? absint( $assoc_args['auction'] ) : 0,
				'user_id'    => isset( $assoc_args['user'] ) ? absint( $assoc_args['user'] ) : 0,
				'listing'    => isset( $assoc_args['all-listings'] ) ? 'all' : 'current',
				'per_page'   => isset( $assoc_args['limit'] ) ? max( 1, absint( $assoc_args['limit'] ) ) : 50,
				'orderby'    => 'id',
				'order'      => 'DESC',
			)
		);

		$items = array();

		foreach ( $bids as $bid ) {
			$items[] = array(
				'ID'         => absint( $bid->id ),
				'auction_id' => absint( $bid->auction_id ),
				'user_id'    => absint( $bid->user_id ),
				'bid'        => wc_format_decimal( $bid->bid, bafw_get_base_price_decimals() ),
				'proxy'      => $bid->is_proxy ? 'yes' : 'no',
				'listing'    => isset( $bid->listing ) ? absint( $bid->listing ) : 0,
				'date'       => $bid->date_created,
			);
		}

		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

		if ( 'ids' === $format ) {
			\WP_CLI::line( implode( ' ', wp_list_pluck( $items, 'ID' ) ) );

			return;
		}

		\WP_CLI\Utils\format_items( $format, $items, array( 'ID', 'auction_id', 'user_id', 'bid', 'proxy', 'listing', 'date' ) );
	}

	/**
	 * Deletes one or more bids and recalculates their auctions.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more bid IDs.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bafw bids delete 45 46 --yes
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function bids_delete( $args, $assoc_args ) {
		\WP_CLI::confirm( 'Delete the bid(s)? The auctions are recalculated from the remaining bids.', $assoc_args );

		$auction_ids = array();
		$deleted     = 0;

		foreach ( $args as $bid_id ) {
			$bid = Bids::get( absint( $bid_id ) );

			if ( ! $bid ) {
				\WP_CLI::warning( sprintf( 'Bid %d does not exist.', absint( $bid_id ) ) );
				continue;
			}

			if ( Bids::delete( $bid->id ) ) {
				++$deleted;
				$auction_ids[ absint( $bid->auction_id ) ] = true;
			}
		}

		foreach ( array_keys( $auction_ids ) as $auction_id ) {
			Bidding::recalculate( $auction_id );
		}

		\WP_CLI::success( sprintf( 'Deleted %1$d bid(s); recalculated %2$d auction(s).', $deleted, count( $auction_ids ) ) );
	}
}
