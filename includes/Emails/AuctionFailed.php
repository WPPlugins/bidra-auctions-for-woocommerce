<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifies the store admin that an auction closed without selling.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class AuctionFailed extends AbstractAuctionEmail {

	/**
	 * The reason the auction failed.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $fail_reason = '';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id             = 'bafw_auction_failed';
		$this->title          = __( 'Auction: failed', 'bidra-auctions-for-woocommerce' );
		$this->description    = __( 'Sent to the store admin when an auction closes with no bids or without meeting its reserve price.', 'bidra-auctions-for-woocommerce' );
		$this->customer_email = false;
		$this->template_html  = 'emails/bafw-auction-failed.php';
		$this->template_plain = 'emails/plain/bafw-auction-failed.php';
		$this->placeholders   = array(
			'{auction_title}' => '',
			'{auction_price}' => '',
			'{site_title}'    => '',
		);

		add_action( 'bafw_auction_failed_notification', array( $this, 'trigger' ), 10, 2 );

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
		return __( '[{site_title}] Auction "{auction_title}" did not sell', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the default email heading.
	 *
	 * @since 1.0.0
	 * @return string Email heading.
	 */
	public function get_default_heading() {
		return __( 'Auction did not sell', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the template arguments.
	 *
	 * @since 1.0.0
	 * @return array Template arguments.
	 */
	protected function get_template_args() {
		$args                = parent::get_template_args();
		$args['fail_reason'] = $this->fail_reason;

		return $args;
	}

	/**
	 * Send the email.
	 *
	 * @param object $auction     Auction product object.
	 * @param string $fail_reason Either `no_bids` or `reserve_not_met`.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function trigger( $auction, $fail_reason ) {
		$this->fail_reason = sanitize_key( $fail_reason );

		$this->send_for_auction( $auction );
	}
}
