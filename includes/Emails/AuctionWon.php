<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifies the winning bidder that they won an auction.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class AuctionWon extends AbstractAuctionEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id             = 'bafw_auction_won';
		$this->title          = __( 'Auction: won', 'bidra-auctions-for-woocommerce' );
		$this->description    = __( 'Sent to the winning bidder when an auction closes, with a link to complete the purchase.', 'bidra-auctions-for-woocommerce' );
		$this->customer_email = true;
		$this->template_html  = 'emails/bafw-auction-won.php';
		$this->template_plain = 'emails/plain/bafw-auction-won.php';
		$this->placeholders   = array(
			'{auction_title}' => '',
			'{auction_price}' => '',
			'{site_title}'    => '',
		);

		add_action( 'bafw_auction_won_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	/**
	 * Get the default email subject.
	 *
	 * @since 1.0.0
	 * @return string Email subject.
	 */
	public function get_default_subject() {
		return __( 'Congratulations! You won "{auction_title}"', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the default email heading.
	 *
	 * @since 1.0.0
	 * @return string Email heading.
	 */
	public function get_default_heading() {
		return __( 'You won the auction', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Send the email.
	 *
	 * @param object $auction   Auction product object.
	 * @param int    $winner_id Winner user ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function trigger( $auction, $winner_id ) {
		$auction = bafw_get_auction( $auction );

		if ( $auction ) {
			$this->amount = $auction->get_current_bid();
		}

		$this->send_for_auction( $auction, $this->get_user_email( $winner_id ) );
	}
}
