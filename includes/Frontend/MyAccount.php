<?php

namespace BidraAuctionsForWooCommerce\Frontend;

use BidraAuctionsForWooCommerce\Bids;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds the Auctions area to the WooCommerce My Account page.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Frontend
 */
class MyAccount {

	/**
	 * The My Account endpoint slug.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	const ENDPOINT = 'auctions';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_endpoint' ) );
		add_filter( 'query_vars', array( $this, 'add_query_var' ), 0 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ) );
		add_filter( 'the_title', array( $this, 'endpoint_title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render_endpoint' ) );
	}

	/**
	 * Register the endpoint.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Register the endpoint query var.
	 *
	 * @param array $vars Query vars.
	 *
	 * @since 1.0.0
	 * @return array Query vars.
	 */
	public function add_query_var( $vars ) {
		$vars[] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Add the Auctions item to the My Account menu.
	 *
	 * @param array $items Menu items.
	 *
	 * @since 1.0.0
	 * @return array Menu items.
	 */
	public function add_menu_item( $items ) {
		$new_items = array();

		foreach ( $items as $key => $label ) {
			$new_items[ $key ] = $label;

			// Place the auctions item right after the orders item.
			if ( 'orders' === $key ) {
				$new_items[ self::ENDPOINT ] = esc_html__( 'Auctions', 'bidra-auctions-for-woocommerce' );
			}
		}

		if ( ! isset( $new_items[ self::ENDPOINT ] ) ) {
			$new_items[ self::ENDPOINT ] = esc_html__( 'Auctions', 'bidra-auctions-for-woocommerce' );
		}

		return $new_items;
	}

	/**
	 * Set the page title on the auctions endpoint.
	 *
	 * @param string $title Page title.
	 *
	 * @since 1.0.0
	 * @return string Page title.
	 */
	public function endpoint_title( $title ) {
		global $wp_query;

		if ( is_admin() || ! in_the_loop() || ! is_account_page() || ! is_main_query() ) {
			return $title;
		}

		if ( ! isset( $wp_query->query_vars[ self::ENDPOINT ] ) ) {
			return $title;
		}

		remove_filter( 'the_title', array( $this, 'endpoint_title' ), 10 );

		return esc_html__( 'Auctions', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the view requested on the auctions endpoint.
	 *
	 * @param array $views Available views, keyed by slug.
	 *
	 * @since 1.3.0
	 * @return string View slug.
	 */
	public static function get_current_view( $views ) {
		// The view is a display-only switch, so no nonce is required here.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';

		// Links from before 1.3.0, when "My bids" and "Winning" were separate tabs.
		if ( in_array( $current, array( 'bids', 'winning' ), true ) && ! isset( $views[ $current ] ) ) {
			$current = 'active';
		}

		if ( ! isset( $views[ $current ] ) ) {
			$current = (string) key( $views );
		}

		return $current;
	}

	/**
	 * Render the endpoint content.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_endpoint() {
		Frontend::enqueue_assets();

		$views   = bafw_get_account_auction_views();
		$current = self::get_current_view( $views );

		/**
		 * Lets an add-on render its own My Account auctions tab.
		 *
		 * The tab is added with the `bafw_account_auction_views` filter. When a callback is
		 * hooked here, it replaces the auction table for that tab.
		 *
		 * @since 1.3.0
		 * @param string $current Slug of the view being displayed.
		 */
		$has_custom_view = has_action( 'bafw_account_auctions_view_' . $current );

		bafw_get_template(
			'myaccount/auctions.php',
			array(
				'views'       => $views,
				'current'     => $current,
				'auctions'    => $has_custom_view ? array() : self::get_auctions( $current ),
				'custom_view' => (bool) $has_custom_view,
			)
		);
	}

	/**
	 * Get the auctions for a view.
	 *
	 * @param string $view    View slug.
	 * @param int    $user_id Optional. User ID. Defaults to the current user.
	 *
	 * @since 1.0.0
	 * @since 1.3.0 Public and static; added the `active` and `lost` views and the `$user_id` parameter.
	 * @return \BidraAuctionsForWooCommerce\Products\AuctionProduct[] Array of auction objects.
	 */
	public static function get_auctions( $view, $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		switch ( $view ) {
			case 'won':
				$ids = self::query_auction_ids(
					array(
						array(
							'key'   => '_bafw_winner_id',
							'value' => $user_id,
						),
					)
				);
				break;

			case 'watchlist':
				$ids = self::query_auction_ids(
					array(
						array(
							'key'   => '_bafw_watcher',
							'value' => $user_id,
						),
					)
				);
				break;

			case 'lost':
			case 'active':
			case 'bids':
			case 'winning':
			default:
				$ids = Bids::get_bidded_auction_ids( $user_id );
				break;
		}

		/**
		 * Filters the auctions listed in a My Account auctions tab.
		 *
		 * @since 1.3.0
		 * @param int[]  $ids     Auction product IDs.
		 * @param string $view    View slug (`active`, `won`, `watchlist`, `lost`).
		 * @param int    $user_id User ID.
		 */
		$ids      = array_map( 'absint', (array) apply_filters( 'bafw_account_auction_ids', $ids, $view, $user_id ) );
		$auctions = array();

		foreach ( $ids as $id ) {
			$auction = bafw_get_auction( $id );

			if ( ! $auction || 'publish' !== $auction->get_status() ) {
				continue;
			}

			// The bid-based tabs split on whether the auction is still open.
			if ( 'active' === $view && $auction->is_closed() ) {
				continue;
			}

			if ( 'winning' === $view && ( $auction->is_closed() || $auction->get_current_bidder() !== $user_id ) ) {
				continue;
			}

			if ( 'lost' === $view && ( ! $auction->is_closed() || $auction->is_winner( $user_id ) ) ) {
				continue;
			}

			$auctions[] = $auction;

			if ( count( $auctions ) >= 100 ) {
				break;
			}
		}

		return $auctions;
	}

	/**
	 * Query auction IDs by meta.
	 *
	 * @param array $meta_query Meta query clauses.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs.
	 */
	private static function query_auction_ids( $meta_query ) {
		$query = new \WP_Query(
			array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'posts_per_page'      => 100,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'auction' ),
					),
				),
				'meta_query'          => array_merge( array( 'relation' => 'AND' ), $meta_query ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		return array_map( 'absint', $query->posts );
	}
}
