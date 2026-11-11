<?php
/**
 * Number of people watching an auction.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-watchers.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.3.0
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 * @var int                                                  $count   Number of watchers.
 */

defined( 'ABSPATH' ) || exit;

if ( $count < 1 ) {
	return;
}
?>
<p class="bafw-watchers">
	<?php
	printf(
		/* translators: %s: number of people watching the auction. */
		esc_html( _n( '%s person is watching this auction', '%s people are watching this auction', $count, 'bidra-auctions-for-woocommerce' ) ),
		'<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>'
	);
	?>
</p>
