<?php
/**
 * New bid email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/plain/bafw-new-bid.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Bid amount.
 * @var string                                              $email_heading Email heading.
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( $email_heading ) . " =\n\n";

printf(
	/* translators: 1: bid amount, 2: auction name. */
	esc_html__( 'A new bid of %1$s has been placed on %2$s.', 'bidra-auctions-for-woocommerce' ),
	esc_html( bafw_price_text( $amount, array( 'convert' => false ) ) ),
	esc_html( $auction->get_name() )
);

echo "\n\n";

echo esc_html__( 'Current bid:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_price_text( $auction->get_current_bid(), array( 'convert' => false ) ) ) . "\n";
echo esc_html__( 'Total bids:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( number_format_i18n( $auction->get_bid_count() ) ) . "\n";
echo esc_html__( 'Auction ends:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_format_date( $auction->get_end_date() ) ) . "\n\n";

echo esc_url( $auction->get_permalink() ) . "\n\n";

echo "\n----------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
