<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Frontend\Frontend;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the plugin shortcodes.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Shortcodes {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_shortcode( 'bafw_auctions', array( __CLASS__, 'auctions' ) );
		add_shortcode( 'bafw_ending_soon_auctions', array( __CLASS__, 'ending_soon_auctions' ) );
		add_shortcode( 'bafw_future_auctions', array( __CLASS__, 'future_auctions' ) );
		add_shortcode( 'bafw_finished_auctions', array( __CLASS__, 'finished_auctions' ) );
		add_shortcode( 'bafw_my_auctions', array( __CLASS__, 'my_auctions' ) );
		add_shortcode( 'bafw_watchlist', array( __CLASS__, 'watchlist' ) );
		add_shortcode( 'bafw_recent_bids', array( __CLASS__, 'recent_bids' ) );
		add_shortcode( 'bafw_auction_status_filter', array( __CLASS__, 'status_filter' ) );
	}

	/**
	 * Render a grid of auctions.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function auctions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'    => 12,
				'columns'  => 4,
				'orderby'  => 'date',
				'order'    => 'DESC',
				'status'   => 'running',
				'category' => '',
			),
			$atts,
			'bafw_auctions'
		);

		return self::render_query( self::build_query_args( $atts ), $atts['columns'] );
	}

	/**
	 * Render the auctions that are closing soonest.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function ending_soon_auctions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'    => 4,
				'columns'  => 4,
				'category' => '',
			),
			$atts,
			'bafw_ending_soon_auctions'
		);

		$args = self::build_query_args(
			array(
				'limit'    => $atts['limit'],
				'orderby'  => 'end_date',
				'order'    => 'ASC',
				'status'   => 'running',
				'category' => $atts['category'],
			)
		);

		return self::render_query( $args, $atts['columns'] );
	}

	/**
	 * Render the auctions that have not started yet.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function future_auctions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'    => 4,
				'columns'  => 4,
				'category' => '',
			),
			$atts,
			'bafw_future_auctions'
		);

		$args = self::build_query_args(
			array(
				'limit'    => $atts['limit'],
				'orderby'  => 'start_date',
				'order'    => 'ASC',
				'status'   => 'scheduled',
				'category' => $atts['category'],
			)
		);

		return self::render_query( $args, $atts['columns'] );
	}

	/**
	 * Render the auctions that have finished.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function finished_auctions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'    => 4,
				'columns'  => 4,
				'category' => '',
			),
			$atts,
			'bafw_finished_auctions'
		);

		$args = self::build_query_args(
			array(
				'limit'    => $atts['limit'],
				'orderby'  => 'end_date',
				'order'    => 'DESC',
				'status'   => 'finished',
				'category' => $atts['category'],
			)
		);

		return self::render_query( $args, $atts['columns'] );
	}

	/**
	 * Render the auctions the current user has bid on.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function my_auctions( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'   => 12,
				'columns' => 4,
			),
			$atts,
			'bafw_my_auctions'
		);

		if ( ! is_user_logged_in() ) {
			return self::notice( __( 'Please log in to see the auctions you have bid on.', 'bidra-auctions-for-woocommerce' ) );
		}

		$ids = Bids::get_bidded_auction_ids( get_current_user_id() );

		if ( empty( $ids ) ) {
			return self::notice( __( 'You have not placed any bids yet.', 'bidra-auctions-for-woocommerce' ) );
		}

		$args             = self::build_query_args( array( 'limit' => $atts['limit'] ) );
		$args['post__in'] = $ids;
		$args['orderby']  = 'post__in';

		unset( $args['tax_query'][1], $args['meta_query'] );

		return self::render_query( $args, $atts['columns'] );
	}

	/**
	 * Render the current user's watchlist.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function watchlist( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'   => 12,
				'columns' => 4,
			),
			$atts,
			'bafw_watchlist'
		);

		if ( ! is_user_logged_in() ) {
			return self::notice( __( 'Please log in to see your watchlist.', 'bidra-auctions-for-woocommerce' ) );
		}

		$args               = self::build_query_args( array( 'limit' => $atts['limit'] ) );
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'   => '_bafw_watcher',
				'value' => get_current_user_id(),
			),
		);

		unset( $args['tax_query'][1] );

		return self::render_query( $args, $atts['columns'] );
	}

	/**
	 * Render a table of the most recent bids placed across the store.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	public static function recent_bids( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit' => 10,
			),
			$atts,
			'bafw_recent_bids'
		);

		Frontend::enqueue_assets();

		/**
		 * Filters the bid query of the recent bids list.
		 *
		 * Accepts the arguments of `Bids::query()`, for example `exclude_auctions` to keep
		 * the bids of some auctions private.
		 *
		 * @since 1.3.0
		 * @param array $args Bid query arguments.
		 * @param array $atts Shortcode attributes.
		 */
		$args = (array) apply_filters(
			'bafw_recent_bids_query_args',
			array(
				'per_page' => max( 1, absint( $atts['limit'] ) ),
				'orderby'  => 'date_created',
				'order'    => 'DESC',
			),
			$atts
		);

		return bafw_get_template_html( 'shortcodes/recent-bids.php', array( 'bids' => Bids::query( $args ) ) );
	}

	/**
	 * Render the auction status filter: links that narrow a product archive to live,
	 * upcoming or ended auctions with the `auction_status` query argument.
	 *
	 * Usage: [bafw_auction_status_filter]
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.3.0
	 * @return string Shortcode output.
	 */
	public static function status_filter( $atts ) {
		$atts = shortcode_atts(
			array(
				'url' => '',
			),
			$atts,
			'bafw_auction_status_filter'
		);

		Frontend::enqueue_assets();

		// Product archives filter themselves; anywhere else the links lead to the shop.
		$on_archive = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
		$base       = $atts['url'] ? esc_url_raw( $atts['url'] ) : '';

		if ( ! $base ) {
			$base = $on_archive ? get_pagenum_link( 1, false ) : wc_get_page_permalink( 'shop' );
		}

		$base = remove_query_arg( array( 'auction_status', 'paged' ), $base );

		return bafw_get_template_html(
			'global/auction-status-filter.php',
			array(
				'filters' => bafw_get_auction_status_filters(),
				'current' => bafw_get_requested_auction_status(),
				'base'    => $base,
			)
		);
	}

	/**
	 * Build the WP_Query arguments for an auction listing.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 * @return array WP_Query arguments.
	 */
	private static function build_query_args( $atts ) {
		$atts = wp_parse_args(
			$atts,
			array(
				'limit'    => 12,
				'orderby'  => 'date',
				'order'    => 'DESC',
				'status'   => '',
				'category' => '',
			)
		);

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => absint( $atts['limit'] ),
			'ignore_sticky_posts' => true,
			'order'               => 'ASC' === strtoupper( $atts['order'] ) ? 'ASC' : 'DESC',
			'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => array( 'auction' ),
				),
			),
		);

		switch ( $atts['orderby'] ) {
			case 'end_date':
				$args['orderby']   = 'meta_value';
				$args['meta_key']  = '_bafw_end_date'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['meta_type'] = 'DATETIME';
				break;

			case 'start_date':
				$args['orderby']   = 'meta_value';
				$args['meta_key']  = '_bafw_start_date'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['meta_type'] = 'DATETIME';
				break;

			case 'price':
				$args['orderby']  = 'meta_value_num';
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				break;

			case 'rand':
				$args['orderby'] = 'rand';
				break;

			case 'title':
				$args['orderby'] = 'title';
				break;

			case 'date':
			default:
				$args['orderby'] = 'date';
				break;
		}

		$visibility = self::get_visibility_clause( $atts['status'] );

		if ( $visibility ) {
			$args['tax_query'][] = $visibility;
		}

		if ( $atts['category'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', array_map( 'trim', explode( ',', $atts['category'] ) ) ),
			);
		}

		/**
		 * Filters the query arguments used by the auction shortcodes.
		 *
		 * @since 1.0.0
		 * @param array $args WP_Query arguments.
		 * @param array $atts Shortcode attributes.
		 */
		return apply_filters( 'bafw_shortcode_query_args', $args, $atts );
	}

	/**
	 * Get the auction visibility tax query clause for a status.
	 *
	 * @param string $status Auction status.
	 *
	 * @since 1.0.0
	 * @return array|false Tax query clause, or false when no clause is needed.
	 */
	private static function get_visibility_clause( $status ) {
		switch ( $status ) {
			case 'running':
				return array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished', 'future' ),
					'operator' => 'NOT IN',
				);

			case 'scheduled':
				return array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'future' ),
					'operator' => 'IN',
				);

			case 'finished':
				return array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished' ),
					'operator' => 'IN',
				);

			case 'sold':
				return array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'sold' ),
					'operator' => 'IN',
				);

			default:
				return false;
		}
	}

	/**
	 * Run a query and render its results as a WooCommerce product loop.
	 *
	 * @param array $args    WP_Query arguments.
	 * @param int   $columns Number of loop columns.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	private static function render_query( $args, $columns ) {
		Frontend::enqueue_assets();

		$columns = max( 1, absint( $columns ) );
		$query   = new \WP_Query( $args );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();

			return self::notice( __( 'No auctions found.', 'bidra-auctions-for-woocommerce' ) );
		}

		$original_columns = wc_get_loop_prop( 'columns' );
		wc_set_loop_prop( 'columns', $columns );

		ob_start();

		woocommerce_product_loop_start();

		while ( $query->have_posts() ) {
			$query->the_post();

			wc_get_template_part( 'content', 'product' );
		}

		woocommerce_product_loop_end();

		$output = ob_get_clean();

		wc_set_loop_prop( 'columns', $original_columns );
		wp_reset_postdata();

		return '<div class="woocommerce bafw-auctions columns-' . esc_attr( $columns ) . '">' . $output . '</div>';
	}

	/**
	 * Render an informational notice.
	 *
	 * @param string $message Message to display.
	 *
	 * @since 1.0.0
	 * @return string Rendered markup.
	 */
	private static function notice( $message ) {
		return '<div class="woocommerce"><div class="woocommerce-info bafw-notice">' . esc_html( $message ) . '</div></div>';
	}
}
