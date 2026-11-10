<?php
/**
 * Recent bids shortcode output.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/shortcodes/recent-bids.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var object[] $bids Bid rows.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $bids ) ) : ?>
	<div class="woocommerce"><div class="woocommerce-info"><?php esc_html_e( 'No bids have been placed yet.', 'bidra-auctions-for-woocommerce' ); ?></div></div>
	<?php
	return;
endif;
?>
<div class="woocommerce bafw-recent-bids">
	<table class="shop_table shop_table_responsive">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Bidder', 'bidra-auctions-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Bid', 'bidra-auctions-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Date', 'bidra-auctions-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $bids as $bafw_bid ) : ?>
				<?php
				$bafw_auction = bafw_get_auction( $bafw_bid->auction_id );

				if ( ! $bafw_auction ) {
					continue;
				}
				?>
				<tr>
					<td data-title="<?php esc_attr_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?>">
						<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>">
							<?php echo esc_html( $bafw_auction->get_name() ); ?>
						</a>
					</td>
					<td data-title="<?php esc_attr_e( 'Bidder', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo esc_html( bafw_get_bidder_name( $bafw_bid->user_id ) ); ?>
					</td>
					<td data-title="<?php esc_attr_e( 'Bid', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo wp_kses_post( bafw_price( $bafw_bid->bid ) ); ?>
					</td>
					<td data-title="<?php esc_attr_e( 'Date', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo esc_html( bafw_format_date( $bafw_bid->date_created ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
