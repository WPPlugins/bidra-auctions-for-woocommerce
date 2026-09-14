<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifies the store admin that a bid has been placed.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class NewBid extends AbstractAuctionEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id             = 'bafw_new_bid';
		$this->title          = __( 'Auction: new bid', 'bidra-auctions-for-woocommerce' );
		$this->description    = __( 'Sent to the store admin whenever a bid is placed on an auction.', 'bidra-auctions-for-woocommerce' );
		$this->customer_email = false;
		$this->template_html  = 'emails/bafw-new-bid.php';
		$this->template_plain = 'emails/plain/bafw-new-bid.php';
		$this->placeholders   = array(
			'{auction_title}' => '',
			'{auction_price}' => '',
			'{site_title}'    => '',
		);

		add_action( 'bafw_bid_placed_notification', array( $this, 'trigger' ), 10, 4 );

		parent::__construct();

		$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
	}

	/**
	 * Get the default email subject.
	 *
	 * @since 1.0.0
	 * @return string Email subject.
	 */
	public function get_default_subject() {
		return __( '[{site_title}] New bid on "{auction_title}"', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the default email heading.
	 *
	 * @since 1.0.0
	 * @return string Email heading.
	 */
	public function get_default_heading() {
		return __( 'New bid received', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Send the email.
	 *
	 * @param int    $bid_id  Bid ID.
	 * @param object $auction Auction product object.
	 * @param float  $amount  Bid amount.
	 * @param int    $user_id Bidder user ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function trigger( $bid_id, $auction, $amount, $user_id ) {
		$this->amount = (float) $amount;

		$this->send_for_auction( $auction );
	}
}
