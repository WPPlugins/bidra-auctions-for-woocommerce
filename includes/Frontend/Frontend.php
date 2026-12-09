<?php

namespace BidraAuctionsForWooCommerce\Frontend;

use BidraAuctionsForWooCommerce\Scheduler;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Renders the auction interface on the storefront.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Frontend
 */
class Frontend {

	/**
	 * Whether the front end assets have been enqueued for this request.
	 *
	 * @var bool
	 * @since 1.0.0
	 */
	private static $enqueued = false;

	/**
	 * Parts of the auction box already printed, keyed by product ID.
	 *
	 * Classic themes print the box through the `woocommerce_single_product_summary` hooks.
	 * Block themes may not fire those hooks, so the box is printed with the add to cart
	 * area instead. This record makes sure it is never printed twice.
	 *
	 * @var array
	 * @since 1.3.0
	 */
	private static $rendered = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'woocommerce_before_single_product', array( $this, 'transition_auction' ) );
		add_action( 'template_redirect', array( $this, 'maybe_download_calendar' ) );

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
	 * Start or close the auction being viewed if its time has come.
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
	 * Enqueue the front end assets on WooCommerce pages.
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
	 * Enqueue the front end assets.
	 *
	 * Shortcodes and blocks call this directly so that the assets are available on any page.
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
				'confirmBids'     => 'yes' === get_option( 'bafw_bid_confirmation', 'yes' ),
				'localTime'       => 'yes' === get_option( 'bafw_local_time_enabled', 'yes' ),
				'siteUtcOffset'   => (int) round( (float) get_option( 'gmt_offset', 0 ) * 60 ),
				'price'           => bafw_get_price_format_settings(),
				'i18n'            => array(
					'days'          => __( 'd', 'bidra-auctions-for-woocommerce' ),
					'hours'         => __( 'h', 'bidra-auctions-for-woocommerce' ),
					'minutes'       => __( 'm', 'bidra-auctions-for-woocommerce' ),
					'seconds'       => __( 's', 'bidra-auctions-for-woocommerce' ),
					'ended'         => __( 'This auction has ended.', 'bidra-auctions-for-woocommerce' ),
					'error'         => __( 'Something went wrong. Please try again.', 'bidra-auctions-for-woocommerce' ),
					/* translators: %s: the bid amount. */
					'confirmBid'    => __( 'Confirm your bid of %s?', 'bidra-auctions-for-woocommerce' ),
					'confirmButton' => __( 'Confirm bid', 'bidra-auctions-for-woocommerce' ),
					'cancelButton'  => __( 'Cancel', 'bidra-auctions-for-woocommerce' ),
					/* translators: %s: a date and time in the visitor's timezone. */
					'yourTime'      => __( 'Your time: %s', 'bidra-auctions-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Send the calendar (.ics) reminder for an auction.
	 *
	 * An auction that has not started yet gets a reminder for the moment bidding opens,
	 * a running auction for the moment it ends.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function maybe_download_calendar() {
		// Downloading a public reminder changes nothing, so no nonce is required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['bafw_calendar'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$auction = bafw_get_auction( absint( wp_unslash( $_GET['bafw_calendar'] ) ) );

		if ( ! $auction || 'publish' !== $auction->get_status() || ! $auction->is_visible() || ! bafw_get_calendar_url( $auction ) ) {
			return;
		}

		$scheduled = $auction->is_scheduled();
		$timestamp = $scheduled ? $auction->get_start_timestamp() : $auction->get_end_timestamp();
		$title     = $scheduled
			/* translators: %s: auction name. */
			? sprintf( __( 'Bidding opens: %s', 'bidra-auctions-for-woocommerce' ), $auction->get_name() )
			/* translators: %s: auction name. */
			: sprintf( __( 'Auction ends: %s', 'bidra-auctions-for-woocommerce' ), $auction->get_name() );

		$escape = static function ( $text ) {
			$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );

			return preg_replace( '/\r\n|\r|\n/', '\n', addcslashes( $text, '\\;,' ) );
		};

		$host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Bidra Auctions for WooCommerce//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:bafw-' . $auction->get_id() . '-' . ( $scheduled ? 'start' : 'end' ) . '@' . ( $host ? $host : 'localhost' ),
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			// The reminder covers the last 15 minutes before the moment itself.
			'DTSTART:' . gmdate( 'Ymd\THis\Z', $timestamp - 15 * MINUTE_IN_SECONDS ),
			'DTEND:' . gmdate( 'Ymd\THis\Z', $timestamp ),
			'SUMMARY:' . $escape( $title ),
			'DESCRIPTION:' . $escape( $auction->get_permalink() ),
			'URL:' . esc_url_raw( $auction->get_permalink() ),
			'BEGIN:VALARM',
			'ACTION:DISPLAY',
			'DESCRIPTION:' . $escape( $title ),
			'TRIGGER:-PT15M',
			'END:VALARM',
			'END:VEVENT',
			'END:VCALENDAR',
		);

		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="auction-' . $auction->get_id() . '.ics"' );
		header( 'X-Robots-Tag: noindex' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- iCalendar text, escaped per RFC 5545 above.
		echo implode( "\r\n", $lines ) . "\r\n";
		exit;
	}

	/**
	 * Get the auction a single product hook is running for.
	 *
	 * @since 1.3.0
	 * @return \BidraAuctionsForWooCommerce\Products\AuctionProduct|false Auction product object, or false.
	 */
	private static function get_current_auction() {
		return bafw_get_auction( $GLOBALS['product'] ?? 0 );
	}

	/**
	 * Record that a part of the auction box is being printed.
	 *
	 * @param int    $auction_id Auction product ID.
	 * @param string $part       Part name.
	 *
	 * @since 1.3.0
	 * @return bool False when the part has been printed before in this request.
	 */
	private static function claim( $auction_id, $part ) {
		if ( isset( self::$rendered[ $auction_id ][ $part ] ) ) {
			return false;
		}

		self::$rendered[ $auction_id ][ $part ] = true;

		return true;
	}

	/**
	 * Render the auction start and end dates.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_dates() {
		$auction = self::get_current_auction();

		if ( ! $auction || ! self::claim( $auction->get_id(), 'dates' ) ) {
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
		$auction = self::get_current_auction();

		if ( ! $auction || ! self::claim( $auction->get_id(), 'countdown' ) || $auction->is_closed() ) {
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
		$auction = self::get_current_auction();

		if ( ! $auction || ! self::claim( $auction->get_id(), 'reserve' ) || ! $auction->has_reserve() ) {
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
		$auction = self::get_current_auction();

		if ( ! $auction || ! self::claim( $auction->get_id(), 'bid_form' ) ) {
			return;
		}

		self::enqueue_assets();

		bafw_get_template( 'single-product/auction-bid-form.php', array( 'auction' => $auction ) );

		if ( bafw_is_watchlist_enabled() && is_user_logged_in() ) {
			bafw_get_template( 'single-product/auction-watchlist.php', array( 'auction' => $auction ) );
		}

		if ( bafw_is_watchlist_enabled() && 'yes' === get_option( 'bafw_show_watchers_count', 'no' ) ) {
			bafw_get_template(
				'single-product/auction-watchers.php',
				array(
					'auction' => $auction,
					'count'   => $auction->get_watcher_count(),
				)
			);
		}
	}

	/**
	 * Render the whole auction box: dates, countdown, reserve notice and bid form.
	 *
	 * Parts that were already printed for this product are skipped.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function render_auction_box() {
		$this->render_dates();
		$this->render_countdown();
		$this->render_reserve();
		$this->render_bid_form();
	}

	/**
	 * Get the markup of the whole auction box for any auction.
	 *
	 * Used by the bid form block to show an auction outside its own product page. The
	 * global product is switched for the duration, because the templates and the hooks
	 * inside them expect it.
	 *
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 *
	 * @since 1.3.0
	 * @return string Auction box markup.
	 */
	public static function get_auction_box_html( $auction ) {
		$auction = bafw_get_auction( $auction );

		if ( ! $auction ) {
			return '';
		}

		Scheduler::maybe_transition( $auction );

		$auction  = bafw_get_auction( $auction->get_id() );
		$previous = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		$GLOBALS['product'] = $auction; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restored below.

		self::enqueue_assets();

		ob_start();

		bafw_get_template( 'single-product/auction-dates.php', array( 'auction' => $auction ) );

		if ( ! $auction->is_closed() ) {
			bafw_get_template( 'single-product/auction-countdown.php', array( 'auction' => $auction ) );
		}

		if ( $auction->has_reserve() ) {
			bafw_get_template( 'single-product/auction-reserve.php', array( 'auction' => $auction ) );
		}

		bafw_get_template( 'single-product/auction-bid-form.php', array( 'auction' => $auction ) );

		if ( bafw_is_watchlist_enabled() && is_user_logged_in() ) {
			bafw_get_template( 'single-product/auction-watchlist.php', array( 'auction' => $auction ) );
		}

		bafw_get_template( 'single-product/add-to-cart/auction.php', array( 'auction' => $auction ) );

		$html = ob_get_clean();

		$GLOBALS['product'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restores the product replaced above.

		return $html;
	}

	/**
	 * Render the Buy It Now / pay button area.
	 *
	 * On block themes the WooCommerce "Add to Cart with Options" block is the one place
	 * the auction product type is asked to print itself, so the auction box is printed
	 * here when the classic summary hooks did not already print it.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_add_to_cart() {
		$auction = self::get_current_auction();

		if ( ! $auction ) {
			return;
		}

		$this->render_auction_box();

		bafw_get_template( 'single-product/add-to-cart/auction.php', array( 'auction' => $auction ) );
	}

	/**
	 * Add the bid history tab.
	 *
	 * @param array $tabs Product tabs.
	 *
	 * @since 1.0.0
	 * @return array Product tabs.
	 */
	public function add_history_tab( $tabs ) {
		$auction = self::get_current_auction();

		if ( ! $auction ) {
			return $tabs;
		}

		$tabs['bafw_history'] = array(
			'title'    => esc_html(
				sprintf(
					/* translators: %s: number of bids. */
					__( 'Bid history (%s)', 'bidra-auctions-for-woocommerce' ),
					number_format_i18n( $auction->get_bid_count() )
				)
			),
			'priority' => 25,
			'callback' => array( $this, 'render_history_tab' ),
		);

		return $tabs;
	}

	/**
	 * Render the bid history tab content.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_history_tab() {
		$auction = self::get_current_auction();

		if ( ! $auction ) {
			return;
		}

		bafw_get_template( 'single-product/tabs/auction-history.php', array( 'auction' => $auction ) );
	}

	/**
	 * Render the auction badges in the product loop.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_loop_badge() {
		$auction = self::get_current_auction();

		if ( ! $auction ) {
			return;
		}

		self::enqueue_assets();

		bafw_get_template(
			'loop/auction-badge.php',
			array(
				'auction' => $auction,
				'badges'  => bafw_get_auction_badges( $auction ),
			)
		);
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

		$auction = self::get_current_auction();

		if ( ! $auction || $auction->is_closed() ) {
			return;
		}

		bafw_get_template( 'loop/auction-countdown.php', array( 'auction' => $auction ) );
	}
}
