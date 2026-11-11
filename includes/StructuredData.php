<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Describes auctions correctly in the product structured data (JSON-LD).
 *
 * WooCommerce would otherwise describe an auction like a fixed-price product. Search
 * engines get the current bid as the price, the end of the auction as the date the price
 * is valid until, and an availability that follows the auction's state.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 */
class StructuredData {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_structured_data_product_offer', array( $this, 'filter_offer' ), 10, 2 );
	}

	/**
	 * Adjust the offer of an auction.
	 *
	 * @param array       $offer   Offer markup.
	 * @param \WC_Product $product Product object.
	 *
	 * @since 1.3.0
	 * @return array Offer markup.
	 */
	public function filter_offer( $offer, $product ) {
		if ( ! $product instanceof AuctionProduct || ! is_array( $offer ) ) {
			return $offer;
		}

		$price    = wc_format_decimal( $product->get_auction_price(), bafw_get_base_price_decimals() );
		$currency = bafw_get_base_currency();

		if ( $product->is_closed() ) {
			$availability = $product->is_sold() ? 'https://schema.org/SoldOut' : 'https://schema.org/Discontinued';
		} elseif ( $product->is_scheduled() ) {
			$availability = 'https://schema.org/PreOrder';
		} else {
			$availability = 'https://schema.org/InStock';
		}

		$offer['price']         = $price;
		$offer['priceCurrency'] = $currency;
		$offer['availability']  = $availability;

		// Amounts are stored in the base currency, whatever a currency switcher shows.
		$offer['priceSpecification'] = array(
			'@type'                 => 'UnitPriceSpecification',
			'price'                 => $price,
			'priceCurrency'         => $currency,
			'valueAddedTaxIncluded' => wc_prices_include_tax(),
		);

		if ( $product->get_end_timestamp() ) {
			$offer['priceValidUntil'] = gmdate( 'Y-m-d', $product->get_end_timestamp() );
		}

		if ( $product->is_scheduled() && $product->get_start_timestamp() ) {
			$offer['availabilityStarts'] = gmdate( 'c', $product->get_start_timestamp() );
		}

		if ( ! $product->is_closed() && $product->get_end_timestamp() ) {
			$offer['availabilityEnds'] = gmdate( 'c', $product->get_end_timestamp() );
		}

		unset( $offer['lowPrice'], $offer['highPrice'], $offer['offerCount'] );

		$offer['@type'] = 'Offer';

		/**
		 * Filters the structured data offer of an auction.
		 *
		 * @since 1.3.0
		 * @param array          $offer   Offer markup.
		 * @param AuctionProduct $product Auction product object.
		 */
		return (array) apply_filters( 'bafw_structured_data_offer', $offer, $product );
	}
}
