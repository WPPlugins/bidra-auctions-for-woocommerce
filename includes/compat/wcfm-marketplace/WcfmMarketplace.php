<?php

namespace BidraAuctionsForWooCommerce\Compat;

use BidraAuctionsForWooCommerce\AuctionData;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Compatibility with WCFM Marketplace (and its WCFM – Frontend Manager core).
 *
 * Makes auctions owned by a vendor work end to end in the free plugin:
 *
 * - the vendor gets the admin auction emails (new bid, finished, failed);
 * - a vendor editing an auction in the WCFM product manager cannot turn it into a simple
 *   product or overwrite its auction price.
 *
 * WCFM does not split orders per vendor, so the order handling needs no changes.
 * Creating and managing auctions from the vendor dashboard is part of Bidra Auctions Pro,
 * which declares support with the `bafw_wcfm_vendor_auctions_enabled` filter.
 *
 * Loaded by {@see \BidraAuctionsForWooCommerce\CompatLoader} only when WCFM Marketplace is active.
 *
 * @since 1.2.0
 * @package BidraAuctionsForWooCommerce\Compat
 */
class WcfmMarketplace {

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 */
	public function __construct() {
		add_filter( 'bafw_marketplace_active', '__return_true' );
		add_filter( 'bafw_auction_vendor_id', array( $this, 'get_vendor_id' ), 10, 2 );

		// Protect auctions edited from the WCFM product manager.
		add_filter( 'wcfm_product_types', array( $this, 'product_types' ), 600 );
		add_filter( 'wcfm_product_manage_fields_pricing', array( $this, 'hide_pricing_for_auctions' ), 50 );
		add_action( 'begin_wcfm_products_manage_form', array( $this, 'editor_notice' ) );
		add_action( 'wp_ajax_wcfm_ajax_controller', array( $this, 'keep_product_type' ), 1 );
		add_action( 'after_wcfm_products_manage_meta_save', array( $this, 'resync_auction' ), 500 );
	}

	/**
	 * Whether vendors may create and edit auction settings from the WCFM dashboard.
	 *
	 * @since 1.2.0
	 * @return bool True when an add-on (Bidra Auctions Pro) provides the vendor auction editor.
	 */
	public static function vendors_can_edit_auctions() {
		/**
		 * Filters whether vendors can create and edit auctions in the WCFM product manager.
		 *
		 * The free plugin only protects existing auctions there. Bidra Auctions Pro returns
		 * true and adds the auction fields to the product manager.
		 *
		 * @since 1.2.0
		 * @param bool $enabled Whether vendor auction editing is enabled. Default false.
		 */
		return (bool) apply_filters( 'bafw_wcfm_vendor_auctions_enabled', false );
	}

	/**
	 * Map an auction to the vendor who sells it.
	 *
	 * @param int $vendor_id  Vendor user ID.
	 * @param int $auction_id Auction product ID.
	 *
	 * @since 1.2.0
	 * @return int Vendor user ID, or 0 for store-owned auctions.
	 */
	public function get_vendor_id( $vendor_id, $auction_id ) {
		if ( ! function_exists( 'wcfm_get_vendor_id_by_post' ) ) {
			return $vendor_id;
		}

		$store_vendor = absint( wcfm_get_vendor_id_by_post( $auction_id ) );

		return $store_vendor && wcfm_is_vendor( $store_vendor ) ? $store_vendor : $vendor_id;
	}

	/**
	 * Get the product shown in the WCFM product manager, when it is an auction.
	 *
	 * @since 1.2.0
	 * @return \BidraAuctionsForWooCommerce\Products\AuctionProduct|false Auction, or false.
	 */
	private function get_managed_auction() {
		global $wp;

		$product_id = isset( $wp->query_vars['wcfm-products-manage'] ) ? absint( $wp->query_vars['wcfm-products-manage'] ) : 0;

		return $product_id ? bafw_get_auction( $product_id ) : false;
	}

	/**
	 * Offer the "Auction" type in the product manager when it shows an existing auction.
	 *
	 * Without it the type field would fall back to "Simple" and save the auction as a simple product.
	 *
	 * @param array $types Product types keyed by type.
	 *
	 * @since 1.2.0
	 * @return array Product types.
	 */
	public function product_types( $types ) {
		if ( ! self::vendors_can_edit_auctions() && $this->get_managed_auction() ) {
			$types['auction'] = __( 'Auction', 'bidra-auctions-for-woocommerce' );
		}

		return $types;
	}

	/**
	 * Hide the regular/sale price fields when the product type is "Auction".
	 *
	 * WCFM shows the fields of the "Simple" type for types it does not know; fields with a
	 * `non-auction` class are hidden for auctions, whose price follows the bids.
	 *
	 * @param array $fields Pricing fields.
	 *
	 * @since 1.2.0
	 * @return array Pricing fields.
	 */
	public function hide_pricing_for_auctions( $fields ) {
		foreach ( (array) $fields as $key => $field ) {
			if ( is_array( $field ) ) {
				foreach ( array( 'class', 'label_class', 'desc_class' ) as $attribute ) {
					if ( isset( $field[ $attribute ] ) ) {
						$fields[ $key ][ $attribute ] .= ' non-auction';
					}
				}
			}
		}

		return $fields;
	}

	/**
	 * Explain in the product manager that auction settings are managed by the store admin.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function editor_notice() {
		if ( self::vendors_can_edit_auctions() || ! $this->get_managed_auction() ) {
			return;
		}

		printf(
			'<div class="wcfm-message wcfm-info" style="display:block;">%s</div>',
			esc_html__( 'This product is an auction. Its auction settings (prices and dates) are managed by the store admin.', 'bidra-auctions-for-woocommerce' )
		);
	}

	/**
	 * Keep the product type of an auction saved through the WCFM product manager.
	 *
	 * WCFM posts the whole form as one serialized string and stores its `product_type`
	 * field, so the type is corrected in that string before WCFM's own handler runs.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function keep_product_type() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WCFM verifies its form nonce; the form is only re-encoded here.
		if ( self::vendors_can_edit_auctions() || ! isset( $_POST['controller'], $_POST['wcfm_products_manage_form'] ) ) {
			return;
		}

		if ( 'wcfm-products-manage' !== sanitize_key( wp_unslash( $_POST['controller'] ) ) || ! is_string( $_POST['wcfm_products_manage_form'] ) ) {
			return;
		}

		$form = array();
		parse_str( wp_unslash( $_POST['wcfm_products_manage_form'] ), $form );

		$product_id = isset( $form['pro_id'] ) ? absint( $form['pro_id'] ) : 0;

		if ( ! $product_id || ! bafw_get_auction( $product_id ) || ( isset( $form['product_type'] ) && 'auction' === $form['product_type'] ) ) {
			return;
		}

		$form['product_type'] = 'auction';

		// The value is URL-encoded, so it contains no characters that WordPress slashing would alter.
		$_POST['wcfm_products_manage_form'] = http_build_query( $form );
		// phpcs:enable
	}

	/**
	 * Restore an auction's type and price after a vendor saved it in the product manager.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function resync_auction( $product_id ) {
		AuctionData::restore_after_external_save( $product_id, ! self::vendors_can_edit_auctions() );
	}
}
