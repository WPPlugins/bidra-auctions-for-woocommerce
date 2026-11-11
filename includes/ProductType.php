<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the auction product type and the catalog rules around it.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class ProductType {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_taxonomy' ), 5 );
		add_filter( 'product_type_selector', array( $this, 'add_product_type' ) );
		add_filter( 'woocommerce_product_class', array( $this, 'product_class' ), 10, 2 );
		add_filter( 'woocommerce_product_query_tax_query', array( $this, 'filter_tax_query' ) );

		self::register_class_alias();
	}

	/**
	 * Make `WC_Product_Auction` resolve to the auction product class.
	 *
	 * The WooCommerce REST API (and REST-based editors such as Dokan's vendor product editor)
	 * turn a `type` into a class name with `WC_Product_Factory::get_classname_from_product_type()`,
	 * which ignores the `woocommerce_product_class` filter and falls back to a simple product
	 * when `WC_Product_Auction` does not exist. Skipped when another plugin already defines it.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function register_class_alias() {
		if ( ! class_exists( 'WC_Product_Auction', false ) ) {
			class_alias( AuctionProduct::class, 'WC_Product_Auction' );
		}
	}

	/**
	 * Register the auction visibility taxonomy.
	 *
	 * The taxonomy mirrors the way WooCommerce uses `product_visibility`: it keeps the
	 * catalog queries on indexed term relationships instead of slow meta lookups.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_taxonomy() {
		register_taxonomy(
			'auction_visibility',
			array( 'product' ),
			array(
				'hierarchical'      => false,
				'show_ui'           => false,
				'show_in_nav_menus' => false,
				'show_admin_column' => false,
				'query_var'         => is_admin(),
				'rewrite'           => false,
				'public'            => false,
			)
		);
	}

	/**
	 * Add the auction type to the product type selector.
	 *
	 * @param array $types Existing product types.
	 *
	 * @since 1.0.0
	 * @return array Product types including the auction type.
	 */
	public function add_product_type( $types ) {
		$types['auction'] = __( 'Auction', 'bidra-auctions-for-woocommerce' );

		return $types;
	}

	/**
	 * Map the auction product type to its class.
	 *
	 * @param string $classname    Class name WooCommerce resolved.
	 * @param string $product_type Product type.
	 *
	 * @since 1.0.0
	 * @return string Class name to instantiate.
	 */
	public function product_class( $classname, $product_type ) {
		if ( 'auction' === $product_type ) {
			$classname = AuctionProduct::class;
		}

		return $classname;
	}

	/**
	 * Apply the catalog visibility rules to the product query.
	 *
	 * @param array $tax_query Existing tax query.
	 *
	 * @since 1.0.0
	 * @return array Modified tax query.
	 */
	public function filter_tax_query( $tax_query ) {
		if ( is_admin() ) {
			return $tax_query;
		}

		// Keep auctions off the main shop page when the store asks for it.
		if ( is_shop() && 'yes' === get_option( 'bafw_hide_from_shop', 'no' ) && ! self::get_main_query_status() ) {
			$tax_query[] = array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => array( 'auction' ),
				'operator' => 'NOT IN',
			);

			return $tax_query;
		}

		// An explicit `?auction_status=` filter decides what is listed.
		$status = self::get_main_query_status();

		if ( $status ) {
			return array_merge( $tax_query, self::get_status_tax_query( $status ) );
		}

		$hidden = array();

		if ( 'yes' !== get_option( 'bafw_show_finished', 'no' ) ) {
			$hidden[] = 'finished';
		}

		if ( 'yes' !== get_option( 'bafw_show_future', 'yes' ) ) {
			$hidden[] = 'future';
		}

		if ( ! empty( $hidden ) ) {
			$tax_query[] = array(
				'taxonomy' => 'auction_visibility',
				'field'    => 'slug',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			);
		}

		return $tax_query;
	}

	/**
	 * Get the auction status filter requested for the main shop or product archive query.
	 *
	 * @since 1.3.0
	 * @return string `live`, `upcoming`, `ended`, or an empty string.
	 */
	public static function get_main_query_status() {
		if ( is_admin() || ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return '';
		}

		return bafw_get_requested_auction_status();
	}

	/**
	 * Get the tax query clauses that limit a product query to auctions in one state.
	 *
	 * @param string $status `live`, `upcoming` or `ended`.
	 *
	 * @since 1.3.0
	 * @return array[] Tax query clauses.
	 */
	public static function get_status_tax_query( $status ) {
		$clauses = array(
			array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => array( 'auction' ),
			),
		);

		switch ( $status ) {
			case 'live':
				$clauses[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished', 'future' ),
					'operator' => 'NOT IN',
				);
				break;

			case 'upcoming':
				$clauses[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'future' ),
				);
				break;

			case 'ended':
				$clauses[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished' ),
				);
				break;
		}

		return $clauses;
	}

	/**
	 * Synchronise the auction visibility terms with the auction state.
	 *
	 * @param AuctionProduct $auction Auction product object.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function sync_visibility( $auction ) {
		if ( ! $auction instanceof AuctionProduct ) {
			return;
		}

		$terms = array();

		if ( $auction->is_scheduled() ) {
			$terms[] = 'future';
		}

		if ( $auction->is_closed() ) {
			$terms[] = 'finished';

			if ( $auction->is_sold() ) {
				$terms[] = 'sold';
			}
		}

		if ( $auction->is_buy_now_available() ) {
			$terms[] = 'buy-now';
		}

		wp_set_post_terms( $auction->get_id(), $terms, 'auction_visibility', false );
	}
}
