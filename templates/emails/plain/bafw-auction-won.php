<?php
/**
 * Auction won email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/plain/bafw-auction-won.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.3.4
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Winning bid.
 * @var string                                              $email_heading Email heading.
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( $email_heading ) . " =\n\n";

printf(
	/* translators: 1: auction name, 2: winning bid. */
	esc_html__( 'Congratulations! You won %1$s with a bid of %2$s.', 'bidra-auctions-for-woocommerce' ),
	esc_html( $auction->get_name() ),
	esc_html( bafw_price_text( $amount, array( 'convert' => false ) ) )
);

echo "\n\n";

/** This action is documented in templates/emails/bafw-auction-won.php */
do_action( 'bafw_email_auction_details', $auction, $email, true );

echo esc_html__( 'Complete your purchase to secure the item:', 'bidra-auctions-for-woocommerce' ) . "\n";
echo esc_url( $auction->get_pay_url() ) . "\n\n";

echo "\n----------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
