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
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_scheduled = $auction->is_scheduled();
$bafw_seconds   = $bafw_scheduled ? $auction->get_seconds_to_start() : $auction->get_seconds_remaining();

if ( $bafw_seconds < 1 ) {
	return;
}

// Below this many seconds the countdown is highlighted as urgent. Not used before the start.
$bafw_urgent = $bafw_scheduled ? 0 : bafw_get_ending_soon_seconds();
?>
<div class="bafw-countdown-wrap" data-bafw-auction="<?php echo esc_attr( $auction->get_id() ); ?>">
	<span class="bafw-countdown__label">
		<?php
		echo $bafw_scheduled
			? esc_html__( 'Bidding opens in:', 'bidra-auctions-for-woocommerce' )
			: esc_html__( 'Time left:', 'bidra-auctions-for-woocommerce' );
		?>
	</span>
	<span
		class="bafw-countdown<?php echo $bafw_urgent && $bafw_seconds <= $bafw_urgent ? ' bafw-countdown--urgent' : ''; ?>"
		data-bafw-countdown
		data-seconds="<?php echo esc_attr( $bafw_seconds ); ?>"
		data-urgent="<?php echo esc_attr( $bafw_urgent ); ?>"
		role="timer"
	><?php echo esc_html( bafw_format_duration( $bafw_seconds ) ); ?></span>
</div>
