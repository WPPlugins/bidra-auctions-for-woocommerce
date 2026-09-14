<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifies a bidder that they have been outbid.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class Outbid extends AbstractAuctionEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id             = 'bafw_outbid';
		$this->title          = __( 'Auction: outbid', 'bidra-auctions-for-woocommerce' );
		$this->description    = __( 'Sent to a bidder when someone places a higher bid on an auction they were winning.', 'bidra-auctions-for-woocommerce' );
		$this->customer_email = true;
		$this->template_html  = 'emails/bafw-outbid.php';
		$this->template_plain = 'emails/plain/bafw-outbid.php';
		$this->placeholders   = array(
			'{auction_title}' => '',
			'{auction_price}' => '',
			'{site_title}'    => '',
		);

		add_action( 'bafw_bidder_outbid_notification', array( $this, 'trigger' ), 10, 3 );

		parent::__construct();
	}

	/**
	 * Get the default email subject.
	 *
	 * @since 1.0.0
	 * @return string Email subject.
	 */
	public function get_default_subject() {
		return __( 'You have been outbid on "{auction_title}"', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the default email heading.
	 *
	 * @since 1.0.0
	 * @return string Email heading.
	 */
	public function get_default_heading() {
		return __( 'You have been outbid', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Send the email.
	 *
	 * @param int    $user_id Bidder who was outbid.
	 * @param object $auction Auction product object.
	 * @param float  $amount  The new highest bid.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function trigger( $user_id, $auction, $amount ) {
		$this->amount = (float) $amount;

		$this->send_for_auction( $auction, $this->get_user_email( $user_id ) );
	}
}
