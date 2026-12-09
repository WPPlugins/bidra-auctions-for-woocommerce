<?php
/**
 * Outbid email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/plain/bafw-outbid.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        The new highest bid.
 * @var string                                              $email_heading Email heading.
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( $email_heading ) . " =\n\n";

printf(
	/* translators: %s: auction name. */
	esc_html__( 'Someone has placed a higher bid on %s.', 'bidra-auctions-for-woocommerce' ),
	esc_html( $auction->get_name() )
);

echo "\n\n";

echo esc_html__( 'Current bid:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_price_text( $amount, array( 'convert' => false ) ) ) . "\n";
echo esc_html__( 'Your next bid must be at least:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_price_text( $auction->get_minimum_bid(), array( 'convert' => false ) ) ) . "\n";
echo esc_html__( 'Auction ends:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_format_date( $auction->get_end_date() ) ) . "\n\n";

echo esc_html__( 'There is still time to win. Place a new bid before the auction closes.', 'bidra-auctions-for-woocommerce' ) . "\n\n";

echo esc_url( $auction->get_permalink() ) . "\n\n";

echo "\n----------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
