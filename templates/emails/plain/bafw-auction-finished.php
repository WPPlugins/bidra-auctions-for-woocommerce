<?php
/**
 * Auction finished email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/plain/bafw-auction-finished.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Winning bid.
 * @var int                                                 $winner_id     Winner user ID.
 * @var string                                              $email_heading Email heading.
 */

defined( 'ABSPATH' ) || exit;

$bafw_winner = get_userdata( $winner_id );

echo '= ' . esc_html( $email_heading ) . " =\n\n";

printf(
	/* translators: %s: auction name. */
	esc_html__( 'The auction %s has closed with a winning bidder.', 'bidra-auctions-for-woocommerce' ),
	esc_html( $auction->get_name() )
);

echo "\n\n";

echo esc_html__( 'Winning bid:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( bafw_price_text( $amount, array( 'convert' => false ) ) ) . "\n";
echo esc_html__( 'Winner:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( $bafw_winner ? $bafw_winner->display_name . ' (' . $bafw_winner->user_email . ')' : __( 'Unknown', 'bidra-auctions-for-woocommerce' ) ) . "\n";
echo esc_html__( 'Total bids:', 'bidra-auctions-for-woocommerce' ) . ' ' . esc_html( number_format_i18n( $auction->get_bid_count() ) ) . "\n\n";

echo esc_url( admin_url( 'post.php?post=' . $auction->get_id() . '&action=edit' ) ) . "\n\n";

echo "\n----------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
