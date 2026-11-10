<?php

namespace BidraAuctionsForWooCommerce\Emails;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Shared behaviour for the auction emails.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Emails
 */
abstract class AbstractAuctionEmail extends \WC_Email {

	/**
	 * The auction the email is about.
	 *
	 * @var AuctionProduct|null
	 * @since 1.0.0
	 */
	protected $auction;

	/**
	 * The bid amount relevant to the email.
	 *
	 * @var float
	 * @since 1.0.0
	 */
	protected $amount = 0;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->template_base = BAFW_PATH . 'templates/';

		parent::__construct();
	}

	/**
	 * Add a recipient field to the admin emails.
	 *
	 * WooCommerce only adds this field to its own admin email classes, so the auction
	 * admin emails would otherwise be locked to the site administrator address.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init_form_fields() {
		parent::init_form_fields();

		if ( $this->customer_email ) {
			return;
		}

		$this->form_fields = array_merge(
			array(
				'recipient' => array(
					'title'       => __( 'Recipients', 'bidra-auctions-for-woocommerce' ),
					'type'        => 'text',
					/* translators: %s: the site administrator email address. */
					'description' => sprintf( __( 'Enter recipients (comma separated) for this email. Defaults to %s.', 'bidra-auctions-for-woocommerce' ), '<code>' . esc_attr( get_option( 'admin_email' ) ) . '</code>' ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			$this->form_fields
		);

		// On marketplaces, the vendor who sells the auction can get a copy of the admin email.
		if ( bafw_is_marketplace_active() ) {
			$this->form_fields = array_merge(
				array_slice( $this->form_fields, 0, 2, true ),
				array(
					'notify_vendor' => array(
						'title'       => __( 'Notify the vendor', 'bidra-auctions-for-woocommerce' ),
						'type'        => 'checkbox',
						'label'       => __( 'Also send this email to the marketplace vendor who sells the auction', 'bidra-auctions-for-woocommerce' ),
						'default'     => 'yes',
						'desc_tip'    => false,
						'description' => '',
					),
				),
				array_slice( $this->form_fields, 2, null, true )
			);
		}
	}

	/**
	 * Get the recipients of this email for an auction.
	 *
	 * Admin emails also go to the marketplace vendor who sells the auction, unless the
	 * "Notify the vendor" setting is turned off.
	 *
	 * @since 1.2.0
	 * @return string Comma-separated recipients.
	 */
	protected function get_auction_recipients() {
		$recipients = array_filter( array_map( 'trim', explode( ',', (string) $this->get_recipient() ) ) );

		if ( ! $this->customer_email && $this->auction && 'no' !== $this->get_option( 'notify_vendor', 'yes' ) ) {
			$vendor_email = $this->get_user_email( bafw_get_auction_vendor_id( $this->auction ) );

			if ( $vendor_email && ! in_array( $vendor_email, $recipients, true ) ) {
				$recipients[] = $vendor_email;
			}
		}

		/**
		 * Filters the recipients of an auction email.
		 *
		 * @since 1.2.0
		 * @param string[]            $recipients Email addresses.
		 * @param AbstractAuctionEmail $email     Email object.
		 * @param AuctionProduct      $auction    Auction the email is about.
		 */
		$recipients = (array) apply_filters( 'bafw_auction_email_recipient', $recipients, $this, $this->auction );

		return implode( ', ', array_unique( array_filter( $recipients ) ) );
	}

	/**
	 * Get the template arguments shared by every auction email.
	 *
	 * @since 1.0.0
	 * @return array Template arguments.
	 */
	protected function get_template_args() {
		return array(
			'auction'       => $this->auction,
			'amount'        => $this->amount,
			'email_heading' => $this->get_heading(),
			'sent_to_admin' => ! $this->customer_email,
			'plain_text'    => false,
			'email'         => $this,
		);
	}

	/**
	 * Get the HTML content of the email.
	 *
	 * @since 1.0.0
	 * @return string Email content.
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->get_template_args(), '', $this->template_base );
	}

	/**
	 * Get the plain text content of the email.
	 *
	 * @since 1.0.0
	 * @return string Email content.
	 */
	public function get_content_plain() {
		$args               = $this->get_template_args();
		$args['plain_text'] = true;

		return wc_get_template_html( $this->template_plain, $args, '', $this->template_base );
	}

	/**
	 * Prepare the email for an auction and send it.
	 *
	 * @param AuctionProduct|int $auction   Auction product object or ID.
	 * @param string             $recipient Recipient email address.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function send_for_auction( $auction, $recipient = '' ) {
		$this->setup_locale();

		$this->auction = bafw_get_auction( $auction );

		// WooCommerce passes the email object to `woocommerce_email_recipient_{id}` filters.
		$this->object = $this->auction;

		if ( $this->auction ) {
			$this->placeholders['{auction_title}'] = $this->auction->get_name();
			$this->placeholders['{auction_price}'] = bafw_price_text( $this->auction->get_current_bid(), array( 'convert' => false ) );
			$this->placeholders['{site_title}']    = $this->get_blogname();

			if ( $recipient ) {
				$this->recipient = $recipient;
			}

			$recipients = $this->get_auction_recipients();

			if ( $this->is_enabled() && $recipients ) {
				$this->send( $recipients, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			}
		}

		$this->restore_locale();
	}

	/**
	 * Get the email address of a user.
	 *
	 * @param int $user_id User ID.
	 *
	 * @since 1.0.0
	 * @return string Email address, or an empty string when the user does not exist.
	 */
	protected function get_user_email( $user_id ) {
		$user = get_userdata( absint( $user_id ) );

		return $user ? $user->user_email : '';
	}
}
