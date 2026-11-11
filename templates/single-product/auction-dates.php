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
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_start = $auction->get_start_date();
$bafw_end   = $auction->get_end_date();

if ( ! $bafw_start && ! $bafw_end ) {
	return;
}

// The visitor's own time is added by JavaScript when their timezone differs from the store's.
$bafw_local_time   = 'yes' === get_option( 'bafw_local_time_enabled', 'yes' ) && ! $auction->is_closed();
$bafw_calendar_url = $bafw_local_time ? bafw_get_calendar_url( $auction ) : '';
?>
<div class="bafw-auction-dates">
	<?php if ( $bafw_start && $auction->is_scheduled() ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--start">
			<span class="bafw-auction-dates__label"><?php esc_html_e( 'Bidding opens:', 'bidra-auctions-for-woocommerce' ); ?></span>
			<time class="bafw-auction-dates__value" datetime="<?php echo esc_attr( bafw_get_iso_date( $bafw_start ) ); ?>"<?php echo $bafw_local_time ? ' data-bafw-local-time' : ''; ?>><?php echo esc_html( bafw_format_date( $bafw_start ) ); ?></time>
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
			<time class="bafw-auction-dates__value" datetime="<?php echo esc_attr( bafw_get_iso_date( $bafw_end ) ); ?>"<?php echo $bafw_local_time ? ' data-bafw-local-time' : ''; ?>><?php echo esc_html( bafw_format_date( $bafw_end ) ); ?></time>
		</p>
	<?php endif; ?>

	<?php if ( $bafw_calendar_url ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--calendar">
			<a class="bafw-auction-dates__calendar" href="<?php echo esc_url( $bafw_calendar_url ); ?>" rel="nofollow">
				<?php esc_html_e( 'Add to calendar', 'bidra-auctions-for-woocommerce' ); ?>
			</a>
		</p>
	<?php endif; ?>

	<?php if ( $auction->get_item_condition_label() ) : ?>
		<p class="bafw-auction-dates__item bafw-auction-dates__item--condition">
			<span class="bafw-auction-dates__label"><?php esc_html_e( 'Condition:', 'bidra-auctions-for-woocommerce' ); ?></span>
			<span class="bafw-auction-dates__value"><?php echo esc_html( $auction->get_item_condition_label() ); ?></span>
		</p>
	<?php endif; ?>
</div>
