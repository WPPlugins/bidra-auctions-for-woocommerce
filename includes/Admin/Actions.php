<?php

namespace BidraAuctionsForWooCommerce\Admin;

use BidraAuctionsForWooCommerce\Bidding;
use BidraAuctionsForWooCommerce\Bids;
use BidraAuctionsForWooCommerce\Scheduler;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Handles the admin form submissions.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class Actions {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_post_bafw_update_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_bid_actions' ) );
		add_action( 'admin_post_bafw_close_auction', array( __CLASS__, 'handle_close_auction' ) );
		add_action( 'delete_post', array( __CLASS__, 'delete_auction_bids' ) );
	}

	/**
	 * Save the plugin settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_settings() {
		check_admin_referer( 'bafw_update_settings' );

		$referer = wp_get_referer();
		$referer = $referer ? $referer : admin_url( 'admin.php?page=bafw&tab=settings' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			bidra_auctions_for_woocommerce()->flash_notice( __( 'You do not have permission to perform this action.', 'bidra-auctions-for-woocommerce' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		$checkboxes = array(
			'bafw_show_finished',
			'bafw_show_future',
			'bafw_hide_from_shop',
			'bafw_watchlist_enabled',
			'bafw_allow_buy_now_after_bid',
			'bafw_current_bidder_can_bid',
			'bafw_mask_bidder_names',
			'bafw_countdown_in_loop',
			'bafw_ajax_refresh_enabled',
			'bafw_delete_data_on_uninstall',
		);

		// The nonce is verified by check_admin_referer() above.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( $checkboxes as $option ) {
			update_option( $option, isset( $_POST[ $option ] ) ? 'yes' : 'no' );
		}

		update_option(
			'bafw_auction_page_id',
			isset( $_POST['bafw_auction_page_id'] ) ? absint( wp_unslash( $_POST['bafw_auction_page_id'] ) ) : 0
		);

		update_option(
			'bafw_max_bid_amount',
			isset( $_POST['bafw_max_bid_amount'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['bafw_max_bid_amount'] ) ) ) : ''
		);

		update_option(
			'bafw_ajax_refresh_interval',
			isset( $_POST['bafw_ajax_refresh_interval'] ) ? max( 5, absint( wp_unslash( $_POST['bafw_ajax_refresh_interval'] ) ) ) : 10
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		/**
		 * Fires after the plugin settings have been saved.
		 *
		 * @since 1.0.0
		 */
		do_action( 'bafw_settings_saved' );

		bidra_auctions_for_woocommerce()->flash_notice( __( 'Settings saved successfully.', 'bidra-auctions-for-woocommerce' ), 'success' );

		wp_safe_redirect( $referer );
		exit;
	}

	/**
	 * Handle the bid delete actions triggered from the bids list table.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_bid_actions() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_REQUEST['page'] ) || 'bafw' !== sanitize_key( wp_unslash( $_REQUEST['page'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $action || '-1' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = isset( $_REQUEST['action2'] ) ? sanitize_key( wp_unslash( $_REQUEST['action2'] ) ) : '';
		}

		if ( 'delete_bid' !== $action ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'bidra-auctions-for-woocommerce' ) );
		}

		$bid_ids = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['bid_id'] ) ) {
			check_admin_referer( 'bafw_delete_bid' );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$bid_ids[] = absint( wp_unslash( $_REQUEST['bid_id'] ) );
		} elseif ( isset( $_REQUEST['bid'] ) ) {
			check_admin_referer( 'bulk-bids' );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$bid_ids = array_map( 'absint', (array) wp_unslash( $_REQUEST['bid'] ) );
		}

		$bid_ids = array_filter( $bid_ids );

		if ( empty( $bid_ids ) ) {
			return;
		}

		$auction_ids = array();
		$deleted     = 0;

		foreach ( $bid_ids as $bid_id ) {
			$bid = Bids::get( $bid_id );

			if ( ! $bid ) {
				continue;
			}

			if ( Bids::delete( $bid_id ) ) {
				++$deleted;
				$auction_ids[ (int) $bid->auction_id ] = true;
			}
		}

		foreach ( array_keys( $auction_ids ) as $auction_id ) {
			Bidding::recalculate( $auction_id );
		}

		bidra_auctions_for_woocommerce()->flash_notice(
			sprintf(
				/* translators: %s: number of deleted bids. */
				_n( '%s bid deleted.', '%s bids deleted.', $deleted, 'bidra-auctions-for-woocommerce' ),
				number_format_i18n( $deleted )
			),
			'success'
		);

		wp_safe_redirect(
			remove_query_arg(
				array( 'action', 'action2', 'bid_id', 'bid', '_wpnonce', '_wp_http_referer' ),
				wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=bafw&tab=bids' )
			)
		);
		exit;
	}

	/**
	 * Get the URL that closes an auction manually.
	 *
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 * @param string                                               $outcome Either `end` (resolve the bids now) or `sold` (sold outside the store).
	 *
	 * @since 1.0.5
	 * @return string Action URL.
	 */
	public static function get_close_auction_url( $auction, $outcome ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'     => 'bafw_close_auction',
					'auction_id' => $auction->get_id(),
					'outcome'    => $outcome,
				),
				admin_url( 'admin-post.php' )
			),
			'bafw_close_auction_' . $auction->get_id()
		);
	}

	/**
	 * Close an auction from the admin, either ending it now or marking it as sold.
	 *
	 * @since 1.0.5
	 * @return void
	 */
	public static function handle_close_auction() {
		$auction_id = isset( $_GET['auction_id'] ) ? absint( wp_unslash( $_GET['auction_id'] ) ) : 0;

		check_admin_referer( 'bafw_close_auction_' . $auction_id );

		$referer = wp_get_referer();
		$referer = $referer ? $referer : admin_url( 'edit.php?post_type=product' );
		$outcome = isset( $_GET['outcome'] ) ? sanitize_key( wp_unslash( $_GET['outcome'] ) ) : '';
		$auction = bafw_get_auction( $auction_id );

		if ( ! $auction || ! current_user_can( 'edit_product', $auction_id ) ) {
			bidra_auctions_for_woocommerce()->flash_notice( __( 'You do not have permission to perform this action.', 'bidra-auctions-for-woocommerce' ), 'error' );
			wp_safe_redirect( $referer );
			exit;
		}

		if ( 'end' === $outcome && ! $auction->is_closed() ) {
			Scheduler::end_now( $auction );

			$auction = bafw_get_auction( $auction_id );

			bidra_auctions_for_woocommerce()->flash_notice(
				$auction->is_sold()
					? __( 'The auction has ended and the highest bidder has won.', 'bidra-auctions-for-woocommerce' )
					: __( 'The auction has ended without a winner.', 'bidra-auctions-for-woocommerce' ),
				'success'
			);
		} elseif ( 'sold' === $outcome && ! $auction->is_sold() ) {
			Scheduler::mark_sold_offline( $auction );

			bidra_auctions_for_woocommerce()->flash_notice( __( 'The auction has been closed and marked as sold.', 'bidra-auctions-for-woocommerce' ), 'success' );
		} else {
			bidra_auctions_for_woocommerce()->flash_notice( __( 'This auction has already closed.', 'bidra-auctions-for-woocommerce' ), 'error' );
		}

		wp_safe_redirect( $referer );
		exit;
	}

	/**
	 * Delete the bids of an auction when the auction itself is deleted.
	 *
	 * @param int $post_id Post ID being deleted.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function delete_auction_bids( $post_id ) {
		if ( 'product' !== get_post_type( $post_id ) ) {
			return;
		}

		Bids::delete_by_auction( $post_id );
	}
}
