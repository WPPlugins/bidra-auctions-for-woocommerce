<?php

namespace BidraAuctionsForWooCommerce\Admin;

use BidraAuctionsForWooCommerce\AuctionData;
use BidraAuctionsForWooCommerce\ProductType;
use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * A one-screen setup wizard.
 *
 * Opens once after the plugin is installed for the first time (never after an update),
 * and can be run again from the settings screen. It creates the auctions page, sets a few
 * storefront defaults and can add a sample auction as a draft. Everything is optional.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class SetupWizard {

	/**
	 * Admin page slug.
	 *
	 * @var string
	 * @since 1.3.0
	 */
	const PAGE = 'bafw-setup';

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 20 );
		add_action( 'admin_head', array( $this, 'hide_menu_item' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_post_bafw_run_setup', array( $this, 'handle' ) );
		add_filter( 'bafw_screen_ids', array( $this, 'add_screen_id' ) );
	}

	/**
	 * Register the wizard page.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Auctions setup', 'bidra-auctions-for-woocommerce' ),
			__( 'Auctions setup', 'bidra-auctions-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Keep the wizard out of the WooCommerce menu; it is reached by link.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function hide_menu_item() {
		remove_submenu_page( 'woocommerce', self::PAGE );
	}

	/**
	 * Load the plugin's admin styles on the wizard page.
	 *
	 * @param array $screen_ids Plugin screen IDs.
	 *
	 * @since 1.3.0
	 * @return array Plugin screen IDs.
	 */
	public function add_screen_id( $screen_ids ) {
		$screen_ids[] = 'woocommerce_page_' . self::PAGE;

		return $screen_ids;
	}

	/**
	 * Open the wizard once after a first-time install.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function maybe_redirect() {
		if ( 'yes' !== get_transient( 'bafw_setup_redirect' ) ) {
			return;
		}

		// Leave bulk activations, AJAX and background requests alone; try again on the next page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() || isset( $_GET['activate-multi'] ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		delete_transient( 'bafw_setup_redirect' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && self::PAGE === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Render the wizard.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'bidra-auctions-for-woocommerce' ) );
		}

		$result = get_transient( 'bafw_setup_result_' . get_current_user_id() );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only switch.
		$is_done = isset( $_GET['step'] ) && 'done' === sanitize_key( wp_unslash( $_GET['step'] ) ) && is_array( $result );
		$page_id = absint( get_option( 'bafw_auction_page_id' ) );
		$page_id = $page_id && 'publish' === get_post_status( $page_id ) ? $page_id : 0;

		require __DIR__ . '/views/setup.php';
	}

	/**
	 * Run the setup.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function handle() {
		check_admin_referer( 'bafw_run_setup' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'bidra-auctions-for-woocommerce' ) );
		}

		$result = array(
			'page_id'    => 0,
			'auction_id' => 0,
		);

		// The nonce is verified by check_admin_referer() above.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( array( 'bafw_show_finished', 'bafw_show_future', 'bafw_watchlist_enabled', 'bafw_ajax_refresh_enabled', 'bafw_bid_confirmation' ) as $option ) {
			update_option( $option, isset( $_POST[ $option ] ) ? 'yes' : 'no' );
		}

		if ( isset( $_POST['bafw_create_page'] ) ) {
			$result['page_id'] = self::create_auctions_page();
		}

		if ( isset( $_POST['bafw_create_sample'] ) ) {
			$result['auction_id'] = self::create_sample_auction();
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		set_transient( 'bafw_setup_result_' . get_current_user_id(), $result, HOUR_IN_SECONDS );

		/**
		 * Fires after the setup wizard has run.
		 *
		 * @since 1.3.0
		 * @param array $result IDs of the page and the sample auction that were created (0 when skipped).
		 */
		do_action( 'bafw_setup_completed', $result );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&step=done' ) );
		exit;
	}

	/**
	 * Create the page that lists the auctions and store it in the settings.
	 *
	 * @since 1.3.0
	 * @return int Page ID, or 0 on failure.
	 */
	public static function create_auctions_page() {
		$existing = absint( get_option( 'bafw_auction_page_id' ) );

		if ( $existing && 'publish' === get_post_status( $existing ) ) {
			return $existing;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Auctions', 'bidra-auctions-for-woocommerce' ),
				'post_content'   => '<!-- wp:bafw/auction-status-filter /-->' . "\n\n" . '<!-- wp:bafw/auction-grid {"status":"running","limit":12,"columns":4} /-->',
				'comment_status' => 'closed',
			)
		);

		if ( ! $page_id || is_wp_error( $page_id ) ) {
			return 0;
		}

		update_option( 'bafw_auction_page_id', $page_id );

		return absint( $page_id );
	}

	/**
	 * Create a sample auction as a draft, so the store owner can see how one is set up.
	 *
	 * @since 1.3.0
	 * @return int Product ID, or 0 on failure.
	 */
	public static function create_sample_auction() {
		$product = new AuctionProduct();

		$product->set_name( __( 'Sample auction', 'bidra-auctions-for-woocommerce' ) );
		$product->set_status( 'draft' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_short_description( __( 'This is a sample auction. Edit the title, description, images and the Auction tab, then publish it.', 'bidra-auctions-for-woocommerce' ) );
		$product->set_auction_type( 'normal' );

		$result = AuctionData::apply(
			$product,
			array(
				'item_condition' => 'new',
				'start_price'    => '10',
				'bid_increment'  => '1',
				'reserve_price'  => '',
				'buy_now_price'  => '',
				'start_date'     => '',
				'end_date'       => wp_date( 'Y-m-d H:i', time() + WEEK_IN_SECONDS ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return 0;
		}

		$product_id = $product->save();

		if ( ! $product_id ) {
			return 0;
		}

		ProductType::sync_visibility( bafw_get_auction( $product_id ) );

		return absint( $product_id );
	}
}
