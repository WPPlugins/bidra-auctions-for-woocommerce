<?php
/**
 * Auction countdown timer.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-countdown.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_scheduled = $auction->is_scheduled();
$bafw_seconds   = $bafw_scheduled ? $auction->get_seconds_to_start() : $auction->get_seconds_remaining();

if ( $bafw_seconds < 1 ) {
	return;
}
?>
<div class="bafw-countdown-wrap">
	<span class="bafw-countdown__label">
		<?php
		echo $bafw_scheduled
			? esc_html__( 'Bidding opens in:', 'bidra-auctions-for-woocommerce' )
			: esc_html__( 'Time left:', 'bidra-auctions-for-woocommerce' );
		?>
	</span>
	<span
		class="bafw-countdown"
		data-bafw-countdown
		data-seconds="<?php echo esc_attr( $bafw_seconds ); ?>"
		aria-live="polite"
	><?php echo esc_html( bafw_format_duration( $bafw_seconds ) ); ?></span>
</div>
