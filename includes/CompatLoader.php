<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Loads third-party plugin integrations.
 *
 * Each integration lives in `includes/compat/<plugin-slug>/` and is never autoloaded: its
 * file is only included, and its class only instantiated, when the target plugin is active.
 * Sites without the target plugin never load that code.
 *
 * @since 1.1.0
 * @package BidraAuctionsForWooCommerce
 */
class CompatLoader {

	/**
	 * Integrations booted on this request, keyed by folder.
	 *
	 * @since 1.1.0
	 * @var array<string, object>
	 */
	private static $loaded = array();

	/**
	 * Constructor.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		$this->load();
	}

	/**
	 * Get the registered integrations.
	 *
	 * @since 1.1.0
	 * @return array<string, array{file: string, class: string, is_active: callable}> Integrations keyed by folder.
	 */
	public static function get_integrations() {
		$integrations = array(
			// CURCY – Multi Currency for WooCommerce (free `woo-multi-currency` and premium `woocommerce-multi-currency`).
			'woo-multi-currency' => array(
				'file'      => BAFW_PATH . 'includes/compat/woo-multi-currency/WooMultiCurrency.php',
				'class'     => Compat\WooMultiCurrency::class,
				'is_active' => static function () {
					return function_exists( 'wmc_get_price' ) && ( defined( 'WOOMULTI_CURRENCY_F_VERSION' ) || defined( 'WOOMULTI_CURRENCY_VERSION' ) );
				},
			),
			// Dokan (Lite `dokan-lite`, optionally with Pro `dokan-pro`).
			'dokan'              => array(
				'file'      => BAFW_PATH . 'includes/compat/dokan/Dokan.php',
				'class'     => Compat\Dokan::class,
				'is_active' => static function () {
					return function_exists( 'dokan' ) && class_exists( 'WeDevs_Dokan' );
				},
			),
			// WCFM Marketplace (`wc-multivendor-marketplace`, with the `wc-frontend-manager` core).
			'wcfm-marketplace'   => array(
				'file'      => BAFW_PATH . 'includes/compat/wcfm-marketplace/WcfmMarketplace.php',
				'class'     => Compat\WcfmMarketplace::class,
				'is_active' => static function () {
					return class_exists( 'WCFMmp' ) && function_exists( 'wcfm_is_vendor' );
				},
			),
		);

		/**
		 * Filters the third-party plugin integrations.
		 *
		 * Each entry is keyed by folder (the target plugin's slug) and holds the absolute
		 * `file` path, the `class` to instantiate and an `is_active` callback that returns
		 * true when the target plugin is active.
		 *
		 * @since 1.1.0
		 * @param array $integrations Integrations keyed by folder.
		 */
		return (array) apply_filters( 'bafw_compat_integrations', $integrations );
	}

	/**
	 * Boot every integration whose target plugin is active.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	private function load() {
		foreach ( self::get_integrations() as $folder => $integration ) {
			if ( isset( self::$loaded[ $folder ] ) || empty( $integration['file'] ) || empty( $integration['class'] ) ) {
				continue;
			}

			if ( empty( $integration['is_active'] ) || ! is_callable( $integration['is_active'] ) || ! call_user_func( $integration['is_active'] ) ) {
				continue;
			}

			if ( ! is_readable( $integration['file'] ) ) {
				continue;
			}

			require_once $integration['file'];

			if ( ! class_exists( $integration['class'], false ) ) {
				continue;
			}

			self::$loaded[ $folder ] = new $integration['class']();

			/**
			 * Fires after a third-party plugin integration has been booted.
			 *
			 * @since 1.1.0
			 * @param string $folder   Integration folder (target plugin slug).
			 * @param object $instance Integration instance.
			 */
			do_action( 'bafw_compat_loaded', $folder, self::$loaded[ $folder ] );
		}
	}

	/**
	 * Check whether an integration is active on this request.
	 *
	 * @param string $folder Integration folder (target plugin slug).
	 *
	 * @since 1.1.0
	 * @return bool Whether the integration was booted.
	 */
	public static function is_loaded( $folder ) {
		return isset( self::$loaded[ $folder ] );
	}
}
