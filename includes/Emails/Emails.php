<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the auction emails with the WooCommerce email system.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class Emails {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_email_classes', array( $this, 'register_emails' ) );
		add_filter( 'woocommerce_prepare_email_for_preview', array( $this, 'prepare_preview' ) );

		$this->register_triggers();
	}

	/**
	 * Give the auction emails an auction to render in the WooCommerce email preview.
	 *
	 * The preview renders an email without triggering it, so the auction the templates
	 * expect is never set and they would fail on a missing object.
	 *
	 * @param \WC_Email $email Email being previewed.
	 *
	 * @since 1.3.3
	 * @return \WC_Email Email ready for the preview.
	 */
	public function prepare_preview( $email ) {
		if ( $email instanceof AbstractAuctionEmail ) {
			$email->set_up_preview();
		}

		return $email;
	}

	/**
	 * Add the auction emails to the WooCommerce email list.
	 *
	 * @param array $emails Registered email classes.
	 *
	 * @since 1.0.0
	 * @return array Email classes including the auction emails.
	 */
	public function register_emails( $emails ) {
		$emails['BAFW_Email_New_Bid']          = new NewBid();
		$emails['BAFW_Email_Outbid']           = new Outbid();
		$emails['BAFW_Email_Auction_Won']      = new AuctionWon();
		$emails['BAFW_Email_Auction_Finished'] = new AuctionFinished();
		$emails['BAFW_Email_Auction_Failed']   = new AuctionFailed();

		return $emails;
	}

	/**
	 * Route the plugin actions into the WooCommerce transactional email pipeline.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_triggers() {
		$actions = array(
			'bafw_bid_placed',
			'bafw_bidder_outbid',
			'bafw_auction_won',
			'bafw_auction_failed',
		);

		foreach ( $actions as $action ) {
			add_action( $action, array( 'WC_Emails', 'send_transactional_email' ), 10, 10 );
		}
	}
}
