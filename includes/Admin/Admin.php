<?php

namespace BidraAuctionsForWooCommerce\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Class Admin
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class Admin {

	/**
	 * Admin constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_filter( 'woocommerce_screen_ids', array( $this, 'screen_ids' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Register the auctions submenu under WooCommerce.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Auctions', 'bidra-auctions-for-woocommerce' ),
			__( 'Auctions', 'bidra-auctions-for-woocommerce' ),
			'manage_woocommerce',
			'bafw',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the plugin screens with WooCommerce.
	 *
	 * @param array $screen_ids Registered WooCommerce screen IDs.
	 *
	 * @since 1.0.0
	 * @return array Screen IDs including the plugin screens.
	 */
	public function screen_ids( $screen_ids ) {
		return array_merge( $screen_ids, self::get_screen_ids() );
	}

	/**
	 * Get the plugin screen IDs.
	 *
	 * @since 1.0.0
	 * @return array Array of screen IDs.
	 */
	public static function get_screen_ids() {
		/**
		 * Filters the plugin admin screen IDs.
		 *
		 * @since 1.0.0
		 * @param array $screen_ids Array of screen IDs.
		 */
		return apply_filters( 'bafw_screen_ids', array( 'woocommerce_page_bafw' ) );
	}

	/**
	 * Get the available admin tabs.
	 *
	 * @since 1.0.0
	 * @return array Array of tab labels keyed by tab slug.
	 */
	public static function get_tabs() {
		/**
		 * Filters the plugin admin tabs.
		 *
		 * @since 1.0.0
		 * @param array $tabs Array of tab labels keyed by tab slug.
		 */
		return apply_filters(
			'bafw_admin_tabs',
			array(
				'bids'     => __( 'Bids', 'bidra-auctions-for-woocommerce' ),
				'winners'  => __( 'Winners', 'bidra-auctions-for-woocommerce' ),
				'settings' => __( 'Settings', 'bidra-auctions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Get the tab currently being viewed.
	 *
	 * @since 1.0.0
	 * @return string Tab slug.
	 */
	public static function get_current_tab() {
		$tabs = self::get_tabs();

		// Reading the tab is a navigation concern, so no nonce is required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );
	}

	/**
	 * Enqueue the admin assets on the plugin screens.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts() {
		$screen    = get_current_screen();
		$screen_id = $screen ? $screen->id : '';

		$is_plugin_screen  = in_array( $screen_id, self::get_screen_ids(), true );
		$is_product_screen = in_array( $screen_id, array( 'product', 'edit-product' ), true );

		// The dashboard only needs the styles of the Auctions widget.
		if ( ! $is_plugin_screen && ! $is_product_screen && 'dashboard' !== $screen_id ) {
			return;
		}

		wp_enqueue_style( 'bafw-admin', BAFW_ASSETS_URL . 'css/admin.css', array(), BAFW_VERSION );
		wp_style_add_data( 'bafw-admin', 'rtl', 'replace' );

		if ( 'dashboard' === $screen_id ) {
			return;
		}

		wp_enqueue_script( 'bafw-admin', BAFW_ASSETS_URL . 'js/admin.js', array( 'jquery' ), BAFW_VERSION, true );

		wp_localize_script(
			'bafw-admin',
			'bafwAdmin',
			array(
				'confirmDeleteBid' => __( 'Are you sure you want to delete this bid? The auction will be recalculated from the remaining bids.', 'bidra-auctions-for-woocommerce' ),
				'confirmRestart'   => __( 'Restart this auction? It starts again from now without bids, winner or order. The current bids are archived and no longer count.', 'bidra-auctions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Render the auctions admin page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bidra-auctions-for-woocommerce' ) );
		}

		$tabs        = self::get_tabs();
		$current_tab = self::get_current_tab();

		require_once __DIR__ . '/views/page.php';
	}
}
