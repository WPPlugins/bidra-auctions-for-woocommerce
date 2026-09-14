<?php
/**
 * Auction badge shown in the product loop.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/loop/auction-badge.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

if ( $auction->is_closed() ) {
	$bafw_label = $auction->get_winner_id()
		? __( 'Sold', 'bidra-auctions-for-woocommerce' )
		: __( 'Ended', 'bidra-auctions-for-woocommerce' );
	$bafw_class = $auction->get_winner_id() ? 'sold' : 'ended';
} elseif ( $auction->is_scheduled() ) {
	$bafw_label = __( 'Coming soon', 'bidra-auctions-for-woocommerce' );
	$bafw_class = 'scheduled';
} else {
	$bafw_label = __( 'Auction', 'bidra-auctions-for-woocommerce' );
	$bafw_class = 'running';
}
?>
<span class="bafw-badge bafw-badge--<?php echo esc_attr( $bafw_class ); ?>">
	<?php echo esc_html( $bafw_label ); ?>
</span>
