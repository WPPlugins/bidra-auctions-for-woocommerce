<?php
/**
 * Auction reserve price notice.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-reserve.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_met = $auction->is_reserve_met();
?>
<p class="bafw-reserve bafw-reserve--<?php echo $bafw_met ? 'met' : 'not-met'; ?>" data-bafw-field="reserve">
	<?php
	echo $bafw_met
		? esc_html__( 'The reserve price has been met.', 'bidra-auctions-for-woocommerce' )
		: esc_html__( 'The reserve price has not been met yet.', 'bidra-auctions-for-woocommerce' );
	?>
</p>
