<?php

namespace BidraAuctionsForWooCommerce\Frontend;

use BidraAuctionsForWooCommerce\Scheduler;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Renders the auction UI on the storefront.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Frontend
 */
class Frontend {

	/**
	 * Tracks whether the frontend assets have been enqueued already.
	 *
	 * @var bool
	 * @since 1.0.0
	 */
	private static $enqueued = false;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'woocommerce_before_single_product', array( $this, 'transition_auction' ) );

		// Single product page.
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_dates' ), 21 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_countdown' ), 22 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_reserve' ), 24 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_bid_form' ), 25 );
		add_action( 'woocommerce_auction_add_to_cart', array( $this, 'render_add_to_cart' ) );
		add_filter( 'woocommerce_product_tabs', array( $this, 'add_history_tab' ) );

		// Product loop.
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'render_loop_badge' ), 9 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'render_loop_countdown' ), 12 );
	}

	/**
	 * Close or start the auction being viewed if its state is out of date.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function transition_auction() {
		global $product;

		if ( bafw_is_auction( $product ) ) {
			Scheduler::maybe_transition( $product );
		}
	}

	/**
	 * Enqueue the frontend assets on WooCommerce pages.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function maybe_enqueue_assets() {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return;
		}

		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Enqueue the frontend stylesheet and script.
	 *
	 * Safe to call more than once; the work is done only on the first call.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( self::$enqueued ) {
			return;
		}

		self::$enqueued = true;

		wp_enqueue_style( 'bafw-frontend', BAFW_ASSETS_URL . 'css/frontend.css', array(), BAFW_VERSION );
		wp_style_add_data( 'bafw-frontend', 'rtl', 'replace' );

		wp_enqueue_script( 'bafw-frontend', BAFW_ASSETS_URL . 'js/frontend.js', array(), BAFW_VERSION, true );

		wp_localize_script(
			'bafw-frontend',
			'bafwFrontend',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'bafw_frontend' ),
				'refreshEnabled'  => 'yes' === get_option( 'bafw_ajax_refresh_enabled', 'yes' ),
				'refreshInterval' => max( 5, absint( get_option( 'bafw_ajax_refresh_interval', 10 ) ) ),
				'i18n'            => array(
					'days'    => __( 'd', 'bidra-auctions-for-woocommerce' ),
					'hours'   => __( 'h', 'bidra-auctions-for-woocommerce' ),
					'minutes' => __( 'm', 'bidra-auctions-for-woocommerce' ),
					'seconds' => __( 's', 'bidra-auctions-for-woocommerce' ),
					'ended'   => __( 'This auction has ended.', 'bidra-auctions-for-woocommerce' ),
					'error'   => __( 'Something went wrong. Please try again.', 'bidra-auctions-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Render the auction start and end dates.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_dates() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'single-product/auction-dates.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the countdown timer.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_countdown() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction || $auction->is_closed() ) {
			return;
		}

		bafw_get_template( 'single-product/auction-countdown.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the reserve price notice.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_reserve() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction || ! $auction->has_reserve() ) {
			return;
		}

		bafw_get_template( 'single-product/auction-reserve.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the bid form.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_bid_form() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'single-product/auction-bid-form.php', array( 'auction' => $auction ) );

		if ( bafw_is_watchlist_enabled() && is_user_logged_in() ) {
			bafw_get_template( 'single-product/auction-watchlist.php', array( 'auction' => $auction ) );
		}
	}

	/**
	 * Render the add to cart area for auctions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_add_to_cart() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'single-product/add-to-cart/auction.php', array( 'auction' => $auction ) );
	}

	/**
	 * Add the bid history tab to the product tabs.
	 *
	 * @param array $tabs Existing product tabs.
	 *
	 * @since 1.0.0
	 * @return array Product tabs including the bid history tab.
	 */
	public function add_history_tab( $tabs ) {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return $tabs;
		}

		$tabs['bafw_history'] = array(
			'title'    => sprintf(
				/* translators: %s: number of bids. */
				__( 'Bid history (%s)', 'bidra-auctions-for-woocommerce' ),
				number_format_i18n( $auction->get_bid_count() )
			),
			'priority' => 25,
			'callback' => array( $this, 'render_history_tab' ),
		);

		return $tabs;
	}

	/**
	 * Render the bid history tab contents.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_history_tab() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'single-product/tabs/auction-history.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the auction badge in the product loop.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_loop_badge() {
		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'loop/auction-badge.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the countdown in the product loop.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_loop_countdown() {
		if ( 'yes' !== get_option( 'bafw_countdown_in_loop', 'yes' ) ) {
			return;
		}

		$auction = bafw_get_auction( $GLOBALS['product'] ?? 0 );

		if ( ! $auction || $auction->is_closed() ) {
			return;
		}

		bafw_get_template( 'loop/auction-countdown.php', array( 'auction' => $auction ) );
	}
}
