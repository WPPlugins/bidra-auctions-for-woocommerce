<?php
/**
 * Auction badges shown in the product loop.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/loop/auction-badge.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 * @var array                                               $badges  Badge labels keyed by badge slug.
 */

defined( 'ABSPATH' ) || exit;

$bafw_badges = isset( $badges ) ? (array) $badges : bafw_get_auction_badges( $auction );
$bafw_status = bafw_get_bid_status_html( $auction );

if ( empty( $bafw_badges ) && ! $bafw_status ) {
	return;
}
?>
<span class="bafw-badges" data-bafw-auction="<?php echo esc_attr( $auction->get_id() ); ?>">
	<?php foreach ( $bafw_badges as $bafw_slug => $bafw_label ) : ?>
		<span class="bafw-badge bafw-badge--<?php echo esc_attr( str_replace( '_', '-', $bafw_slug ) ); ?>">
			<?php echo esc_html( $bafw_label ); ?>
		</span>
	<?php endforeach; ?>
	<?php
	// Where the logged-in bidder stands: winning, outbid, won or not won.
	echo wp_kses_post( $bafw_status );
	?>
</span>
