<?php

namespace BidraAuctionsForWooCommerce\Frontend;

use BidraAuctionsForWooCommerce\Bids;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds the auctions area to the WooCommerce My Account page.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Frontend
 */
class MyAccount {

	/**
	 * Endpoint slug.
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
	 * Register the rewrite endpoint.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Register the endpoint query variable.
	 *
	 * @param array $vars Registered query variables.
	 *
	 * @since 1.0.0
	 * @return array Query variables including the endpoint.
	 */
	public function add_query_var( $vars ) {
		$vars[] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Add the auctions item to the My Account menu.
	 *
	 * @param array $items Existing menu items.
	 *
	 * @since 1.0.0
	 * @return array Menu items including the auctions item.
	 */
	public function add_menu_item( $items ) {
		$new_items = array();

		foreach ( $items as $key => $label ) {
			$new_items[ $key ] = $label;

			// Place the auctions item right after the orders item.
			if ( 'orders' === $key ) {
				$new_items[ self::ENDPOINT ] = __( 'Auctions', 'bidra-auctions-for-woocommerce' );
			}
		}

		if ( ! isset( $new_items[ self::ENDPOINT ] ) ) {
			$new_items[ self::ENDPOINT ] = __( 'Auctions', 'bidra-auctions-for-woocommerce' );
		}

		return $new_items;
	}

	/**
	 * Set the page title on the endpoint.
	 *
	 * @param string $title Current title.
	 *
	 * @since 1.0.0
	 * @return string Endpoint title.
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

		return __( 'Auctions', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Render the endpoint contents.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_endpoint() {
		Frontend::enqueue_assets();

		$views = bafw_get_account_auction_views();

		// The view is a display-only switch, so no nonce is required here.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';

		if ( ! isset( $views[ $current ] ) ) {
			$current = key( $views );
		}

		bafw_get_template(
			'myaccount/auctions.php',
			array(
				'views'    => $views,
				'current'  => $current,
				'auctions' => $this->get_auctions( $current ),
			)
		);
	}

	/**
	 * Get the auctions shown for a My Account view.
	 *
	 * @param string $view View slug.
	 *
	 * @since 1.0.0
	 * @return \WC_Product[] Array of auction product objects.
	 */
	private function get_auctions( $view ) {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		switch ( $view ) {
			case 'winning':
				$ids = $this->query_auction_ids(
					array(
						array(
							'key'   => '_bafw_current_bidder',
							'value' => $user_id,
						),
						array(
							'relation' => 'OR',
							array(
								'key'     => '_bafw_closed',
								'compare' => 'NOT EXISTS',
							),
							array(
								'key'     => '_bafw_closed',
								'value'   => 'yes',
								'compare' => '!=',
							),
						),
					)
				);
				break;

			case 'won':
				$ids = $this->query_auction_ids(
					array(
						array(
							'key'   => '_bafw_winner_id',
							'value' => $user_id,
						),
					)
				);
				break;

			case 'watchlist':
				$ids = $this->query_auction_ids(
					array(
						array(
							'key'   => '_bafw_watcher',
							'value' => $user_id,
						),
					)
				);
				break;

			case 'bids':
			default:
				$ids = Bids::get_bidded_auction_ids( $user_id );
				break;
		}

		$auctions = array();

		foreach ( $ids as $id ) {
			$auction = bafw_get_auction( $id );

			if ( $auction ) {
				$auctions[] = $auction;
			}
		}

		return $auctions;
	}

	/**
	 * Query auction product IDs by meta.
	 *
	 * @param array $meta_query Meta query clauses.
	 *
	 * @since 1.0.0
	 * @return int[] Array of auction product IDs.
	 */
	private function query_auction_ids( $meta_query ) {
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
