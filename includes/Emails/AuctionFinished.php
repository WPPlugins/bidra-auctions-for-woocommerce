<?php

namespace BidraAuctionsForWooCommerce\Emails;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Notifies the store admin that an auction sold.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
class AuctionFinished extends AbstractAuctionEmail {

	/**
	 * The winning bidder user ID.
	 *
	 * @var int
	 * @since 1.0.0
	 */
	protected $winner_id = 0;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id             = 'bafw_auction_finished';
		$this->title          = __( 'Auction: finished', 'bidra-auctions-for-woocommerce' );
		$this->description    = __( 'Sent to the store admin when an auction closes with a winning bidder.', 'bidra-auctions-for-woocommerce' );
		$this->customer_email = false;
		$this->template_html  = 'emails/bafw-auction-finished.php';
		$this->template_plain = 'emails/plain/bafw-auction-finished.php';
		$this->placeholders   = array(
			'{auction_title}' => '',
			'{auction_price}' => '',
			'{site_title}'    => '',
		);

		add_action( 'bafw_auction_won_notification', array( $this, 'trigger' ), 20, 2 );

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
		return __( '[{site_title}] Auction "{auction_title}" has finished', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the default email heading.
	 *
	 * @since 1.0.0
	 * @return string Email heading.
	 */
	public function get_default_heading() {
		return __( 'Auction finished', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Get the template arguments.
	 *
	 * @since 1.0.0
	 * @return array Template arguments.
	 */
	protected function get_template_args() {
		$args              = parent::get_template_args();
		$args['winner_id'] = $this->winner_id;

		return $args;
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
		$auction         = bafw_get_auction( $auction );
		$this->winner_id = absint( $winner_id );

		if ( $auction ) {
			$this->amount = $auction->get_current_bid();
		}

		$this->send_for_auction( $auction );
	}
}
