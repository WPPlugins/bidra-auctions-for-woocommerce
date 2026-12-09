<?php
/**
 * Auction failed email (plain text).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/plain/bafw-auction-failed.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var string                                              $fail_reason   Failure reason.
 * @var string                                              $email_heading Email heading.
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( $email_heading ) . " =\n\n";

printf(
	/* translators: %s: auction name. */
	esc_html__( 'The auction %s has closed without selling.', 'bidra-auctions-for-woocommerce' ),
	esc_html( $auction->get_name() )
);

echo "\n\n";

if ( 'reserve_not_met' === $fail_reason ) {
	printf(
		/* translators: 1: highest bid, 2: reserve price. */
		esc_html__( 'The highest bid was %1$s, which did not reach the reserve price of %2$s.', 'bidra-auctions-for-woocommerce' ),
		esc_html( bafw_price_text( $auction->get_current_bid(), array( 'convert' => false ) ) ),
		esc_html( bafw_price_text( $auction->get_reserve_price(), array( 'convert' => false ) ) )
	);
} else {
	esc_html_e( 'No bids were placed on this auction.', 'bidra-auctions-for-woocommerce' );
}

echo "\n\n";

echo esc_url( admin_url( 'post.php?post=' . $auction->get_id() . '&action=edit' ) ) . "\n\n";

echo "\n----------------------------------------\n\n";

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
