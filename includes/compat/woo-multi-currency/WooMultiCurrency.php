<?php

namespace BidraAuctionsForWooCommerce\Compat;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Compatibility with CURCY – Multi Currency for WooCommerce (free and premium).
 *
 * Bids, prices and reports stay in the store's base currency, so bidders using different
 * currencies compete on one ledger. This integration only converts what the visitor sees
 * (base → visitor currency) and what the visitor types (visitor currency → base).
 *
 * Loaded by {@see \BidraAuctionsForWooCommerce\CompatLoader} only when CURCY is active.
 *
 * @since 1.1.0
 * @package BidraAuctionsForWooCommerce\Compat
 */
class WooMultiCurrency {

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		add_filter( 'bafw_display_amount', array( $this, 'to_display_currency' ), 10, 2 );
		add_filter( 'bafw_input_amount', array( $this, 'to_base_currency' ), 10, 2 );
	}

	/**
	 * Get CURCY's settings object.
	 *
	 * @since 1.1.0
	 * @return object|null CURCY data instance, or null when unavailable.
	 */
	private function get_settings() {
		foreach ( array( 'WOOMULTI_CURRENCY_F_Data', 'WOOMULTI_CURRENCY_Data' ) as $class ) {
			if ( class_exists( $class ) && method_exists( $class, 'get_ins' ) ) {
				return call_user_func( array( $class, 'get_ins' ) );
			}
		}

		return null;
	}

	/**
	 * Whether the visitor currently sees a currency other than the base currency.
	 *
	 * @since 1.1.0
	 * @return bool True when amounts must be converted.
	 */
	private function is_switched() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}

		$settings = $this->get_settings();

		if ( ! $settings || ! method_exists( $settings, 'get_current_currency' ) || ! method_exists( $settings, 'get_default_currency' ) ) {
			return false;
		}

		$current = $settings->get_current_currency();

		return $current && $current !== $settings->get_default_currency();
	}

	/**
	 * Convert a base-currency amount to the visitor's currency.
	 *
	 * @param float       $amount  Amount in the base currency.
	 * @param object|null $auction Auction the amount belongs to.
	 *
	 * @since 1.1.0
	 * @return float Amount in the visitor's currency.
	 */
	public function to_display_currency( $amount, $auction = null ) {
		if ( ! $amount || ! $this->is_switched() || ! function_exists( 'wmc_get_price' ) ) {
			return $amount;
		}

		/**
		 * Filters whether CURCY converts an auction amount for display.
		 *
		 * @since 1.1.0
		 * @param bool        $convert Whether to convert. Default true.
		 * @param float       $amount  Amount in the base currency.
		 * @param object|null $auction Auction the amount belongs to.
		 */
		if ( ! apply_filters( 'bafw_curcy_convert_amount', true, $amount, $auction ) ) {
			return $amount;
		}

		// CURCY applies its exchange rate and rounding rules ("price settle") here.
		return (float) wmc_get_price( $amount );
	}

	/**
	 * Convert an amount typed by the visitor back to the base currency.
	 *
	 * @param float       $amount  Amount in the visitor's currency.
	 * @param object|null $auction Auction the amount belongs to.
	 *
	 * @since 1.1.0
	 * @return float Amount in the base currency.
	 */
	public function to_base_currency( $amount, $auction = null ) {
		if ( ! $amount || ! $this->is_switched() ) {
			return $amount;
		}

		/** This filter is documented in includes/compat/woo-multi-currency/WooMultiCurrency.php */
		if ( ! apply_filters( 'bafw_curcy_convert_amount', true, $amount, $auction ) ) {
			return $amount;
		}

		$settings = $this->get_settings();
		$currency = $settings ? $settings->get_current_currency() : '';
		$rate     = function_exists( 'wmc_get_exchange_rate' ) ? (float) wmc_get_exchange_rate( $currency ) : 0.0;

		// A plain division keeps the exact value; CURCY's own revert applies display rounding.
		if ( $rate <= 0 ) {
			return $amount;
		}

		return (float) $amount / $rate;
	}
}
