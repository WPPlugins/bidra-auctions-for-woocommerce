<?php

namespace BidraAuctionsForWooCommerce\Compat;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Compatibility with Dokan (Lite and Pro).
 *
 * Makes auctions owned by a vendor work end to end in the free plugin:
 *
 * - the vendor gets the admin auction emails (new bid, finished, failed);
 * - the customer's parent order settles the auction, not the vendor sub-orders;
 * - a vendor editing an auction in the Dokan dashboard cannot turn it into a simple
 *   product or overwrite its auction price.
 *
 * Creating and managing auctions from the vendor dashboard is part of Bidra Auctions Pro,
 * which declares support with the `bafw_dokan_vendor_auctions_enabled` filter.
 *
 * Loaded by {@see \BidraAuctionsForWooCommerce\CompatLoader} only when Dokan is active.
 *
 * @since 1.2.0
 * @package BidraAuctionsForWooCommerce\Compat
 */
class Dokan {

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 */
	public function __construct() {
		add_filter( 'bafw_marketplace_active', '__return_true' );
		add_filter( 'bafw_auction_vendor_id', array( $this, 'get_vendor_id' ), 10, 2 );
		add_filter( 'bafw_order_is_auction_source', array( $this, 'is_auction_source' ), 10, 2 );

		// Protect auctions edited from the vendor dashboard.
		add_filter( 'dokan_product_editor_prepared_schema', array( $this, 'editor_schema' ), 20, 2 );
		add_filter( 'dokan_product_editor_price_visibilities', array( $this, 'hide_for_auctions' ) );
		add_filter( 'dokan_product_editor_digital_option_visibilities', array( $this, 'hide_for_auctions' ) );
		add_filter( 'rest_request_before_callbacks', array( $this, 'keep_rest_product_type' ), 10, 3 );
		add_filter( 'dokan_can_edit_product', array( $this, 'keep_legacy_product_type' ) );
		add_action( 'dokan_product_updated', array( $this, 'resync_auction' ), 20 );
		add_action( 'dokan_product_edit_after_title', array( $this, 'legacy_editor_notice' ), 5, 2 );
	}

	/**
	 * Whether vendors may create and edit auction settings from the Dokan dashboard.
	 *
	 * @since 1.2.0
	 * @return bool True when an add-on (Bidra Auctions Pro) provides the vendor auction editor.
	 */
	public static function vendors_can_edit_auctions() {
		/**
		 * Filters whether vendors can create and edit auctions in the Dokan dashboard.
		 *
		 * The free plugin only protects existing auctions there. Bidra Auctions Pro returns
		 * true and adds the auction fields to the vendor product editor.
		 *
		 * @since 1.2.0
		 * @param bool $enabled Whether vendor auction editing is enabled. Default false.
		 */
		return (bool) apply_filters( 'bafw_dokan_vendor_auctions_enabled', false );
	}

	/**
	 * Whether a user is a Dokan vendor (and not a store manager).
	 *
	 * @param int $user_id User ID.
	 *
	 * @since 1.2.0
	 * @return bool True for vendors.
	 */
	public static function is_vendor( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! function_exists( 'dokan_is_user_seller' ) || ! dokan_is_user_seller( $user_id ) ) {
			return false;
		}

		// Administrators can be Dokan sellers too; their auctions belong to the store.
		return ! user_can( $user_id, 'manage_woocommerce' );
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
		$seller_id = bafw_get_auction_seller_id( $auction_id );

		return self::is_vendor( $seller_id ) ? $seller_id : $vendor_id;
	}

	/**
	 * Let only the customer's order settle an auction, not Dokan's vendor sub-orders.
	 *
	 * With products from several vendors in one checkout, Dokan keeps the order the customer
	 * paid (the parent) and creates one sub-order per vendor holding copies of the items.
	 * The parent order links, pays and closes the auction; sub-orders are skipped, so the
	 * auction gets one order ID and one set of notes. Single-vendor orders are not split.
	 *
	 * @param bool      $is_source Whether the order settles the auction.
	 * @param \WC_Order $order     Order being processed.
	 *
	 * @since 1.2.0
	 * @return bool Whether the order settles the auction.
	 */
	public function is_auction_source( $is_source, $order ) {
		if ( ! $is_source || ! $order instanceof \WC_Order || ! $order->get_parent_id() ) {
			return $is_source;
		}

		$parent = wc_get_order( $order->get_parent_id() );

		if ( $parent && wc_string_to_bool( (string) $parent->get_meta( 'has_sub_order' ) ) ) {
			return false;
		}

		return $is_source;
	}

	/**
	 * Get the product a Dokan editor request is about, when it is an auction.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @since 1.2.0
	 * @return \BidraAuctionsForWooCommerce\Products\AuctionProduct|false Auction, or false.
	 */
	private function get_editable_auction( $product_id ) {
		return $product_id ? bafw_get_auction( absint( $product_id ) ) : false;
	}

	/**
	 * Adjust the new (schema-based) vendor product editor for an existing auction.
	 *
	 * Offers "Auction" in the product type field, so the editor keeps the type, and explains
	 * where the auction settings are managed.
	 *
	 * @param array $items      Flat schema items.
	 * @param int   $product_id Product being edited.
	 *
	 * @since 1.2.0
	 * @return array Schema items.
	 */
	public function editor_schema( $items, $product_id ) {
		if ( self::vendors_can_edit_auctions() || ! $this->get_editable_auction( $product_id ) ) {
			return $items;
		}

		foreach ( $items as &$item ) {
			if ( 'type' === ( $item['id'] ?? '' ) ) {
				$options = isset( $item['options'] ) && is_array( $item['options'] ) ? $item['options'] : array();

				if ( ! in_array( 'auction', wp_list_pluck( $options, 'value' ), true ) ) {
					$options[] = array(
						'label' => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
						'value' => 'auction',
					);
				}

				$item['options']     = $options;
				$item['value']       = 'auction';
				$item['description'] = __( 'This product is an auction. Its auction settings (prices and dates) are managed by the store admin.', 'bidra-auctions-for-woocommerce' );
			}
		}
		unset( $item );

		return $items;
	}

	/**
	 * Hide the regular/sale price and digital options for auctions in the vendor editor.
	 *
	 * Auction prices come from the bids, not from the product's regular price.
	 *
	 * @param array $visibilities Field visibility keyed by product type.
	 *
	 * @since 1.2.0
	 * @return array Field visibility keyed by product type.
	 */
	public function hide_for_auctions( $visibilities ) {
		$visibilities            = (array) $visibilities;
		$visibilities['auction'] = false;

		return $visibilities;
	}

	/**
	 * Keep the product type of an auction saved through the Dokan REST product endpoints.
	 *
	 * @param \WP_REST_Response|\WP_HTTP_Response|\WP_Error|mixed $response Result to send.
	 * @param array                                               $handler  Route handler.
	 * @param \WP_REST_Request                                    $request  Request.
	 *
	 * @since 1.2.0
	 * @return mixed Unchanged response.
	 */
	public function keep_rest_product_type( $response, $handler, $request ) {
		if ( ! $request instanceof \WP_REST_Request || self::vendors_can_edit_auctions() ) {
			return $response;
		}

		if ( ! in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			return $response;
		}

		if ( ! preg_match( '#^/dokan/v\d+/products/(\d+)/?$#', $request->get_route(), $matches ) ) {
			return $response;
		}

		if ( $this->get_editable_auction( $matches[1] ) && null !== $request->get_param( 'type' ) ) {
			$request->set_param( 'type', 'auction' );
		}

		return $response;
	}

	/**
	 * Keep the product type of an auction saved through the legacy Dokan product form.
	 *
	 * The legacy form only offers the types Dokan knows, so it would save an auction as a
	 * simple product. Runs on Dokan's own validation filter, just before the type is stored.
	 *
	 * @param array $errors Validation errors.
	 *
	 * @since 1.2.0
	 * @return array Unchanged validation errors.
	 */
	public function keep_legacy_product_type( $errors ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Dokan verifies its own form nonce before this filter.
		if ( self::vendors_can_edit_auctions() || empty( $_POST['dokan_product_id'] ) ) {
			return $errors;
		}

		if ( $this->get_editable_auction( absint( wp_unslash( $_POST['dokan_product_id'] ) ) ) ) {
			$_POST['product_type'] = 'auction';
		}
		// phpcs:enable

		return $errors;
	}

	/**
	 * Restore an auction's type and price after a vendor saved it in the Dokan dashboard.
	 *
	 * Dokan writes the regular/sale price fields of its form; an auction's price must follow
	 * its bids instead.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function resync_auction( $product_id ) {
		\BidraAuctionsForWooCommerce\AuctionData::restore_after_external_save( $product_id, ! self::vendors_can_edit_auctions() );
	}

	/**
	 * Explain on the legacy Dokan product form that auction settings are managed by the admin.
	 *
	 * @param \WP_Post $post    Product post.
	 * @param int      $post_id Product ID.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public function legacy_editor_notice( $post, $post_id ) {
		if ( self::vendors_can_edit_auctions() || ! $this->get_editable_auction( $post_id ) ) {
			return;
		}

		printf(
			'<div class="dokan-alert dokan-alert-info">%s</div>',
			esc_html__( 'This product is an auction. Its auction settings (prices and dates) are managed by the store admin.', 'bidra-auctions-for-woocommerce' )
		);
	}
}
