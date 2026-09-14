<?php
/**
 * Auction dates.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-dates.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_start = $auction->get_start_date();
$bafw_end   = $auction->get_end_date();

if ( ! $bafw_start && ! $bafw_end ) {
	return;
}
?>
<div class="bafw-auction-dates">
	<?php if ( $bafw_start && $auction->is_scheduled() ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--start">
			<span class="bafw-auction-dates__label"><?php esc_html_e( 'Bidding opens:', 'bidra-auctions-for-woocommerce' ); ?></span>
			<span class="bafw-auction-dates__value"><?php echo esc_html( bafw_format_date( $bafw_start ) ); ?></span>
		</p>
	<?php endif; ?>

	<?php if ( $bafw_end ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--end">
			<span class="bafw-auction-dates__label">
				<?php
				echo $auction->is_closed()
					? esc_html__( 'Ended:', 'bidra-auctions-for-woocommerce' )
					: esc_html__( 'Ends:', 'bidra-auctions-for-woocommerce' );
				?>
			</span>
			<span class="bafw-auction-dates__value"><?php echo esc_html( bafw_format_date( $bafw_end ) ); ?></span>
		</p>
	<?php endif; ?>

	<?php if ( $auction->get_item_condition_label() ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--condition">
			<span class="bafw-auction-dates__label"><?php esc_html_e( 'Condition:', 'bidra-auctions-for-woocommerce' ); ?></span>
			<span class="bafw-auction-dates__value"><?php echo esc_html( $auction->get_item_condition_label() ); ?></span>
		</p>
	<?php endif; ?>
</div>
