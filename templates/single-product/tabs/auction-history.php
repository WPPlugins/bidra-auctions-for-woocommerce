<?php
/**
 * Auction bid history tab.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/tabs/auction-history.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filters how many bids are listed in the bid history tab.
 *
 * @since 1.0.0
 * @param int $limit Number of bids to list.
 */
$bafw_limit = (int) apply_filters( 'bafw_history_limit', 25 );

$bafw_bids = \BidraAuctionsForWooCommerce\Bids::query(
	array(
		'auction_id' => $auction->get_id(),
		'orderby'    => 'bid',
		// The leading bid comes first: the highest, or the lowest when bids move down.
		'order'      => 'down' === $auction->get_bid_direction() ? 'ASC' : 'DESC',
		'per_page'   => $bafw_limit,
	)
);
?>
<h2><?php esc_html_e( 'Bid history', 'bidra-auctions-for-woocommerce' ); ?></h2>

<?php if ( empty( $bafw_bids ) ) : ?>

	<p class="bafw-history__empty"><?php esc_html_e( 'No bids have been placed on this auction yet. Be the first!', 'bidra-auctions-for-woocommerce' ); ?></p>

<?php else : ?>

	<table class="shop_table shop_table_responsive bafw-history">
		<thead>
			<tr>
				<th class="bafw-history__bidder"><?php esc_html_e( 'Bidder', 'bidra-auctions-for-woocommerce' ); ?></th>
				<th class="bafw-history__bid"><?php esc_html_e( 'Bid', 'bidra-auctions-for-woocommerce' ); ?></th>
				<th class="bafw-history__date"><?php esc_html_e( 'Date', 'bidra-auctions-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $bafw_bids as $bafw_index => $bafw_bid ) : ?>
				<tr class="<?php echo 0 === $bafw_index ? 'bafw-history__row--highest' : ''; ?>">
					<td class="bafw-history__bidder" data-title="<?php esc_attr_e( 'Bidder', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo esc_html( bafw_get_bidder_name( $bafw_bid->user_id ) ); ?>
						<?php if ( 0 === $bafw_index && ! $auction->is_closed() ) : ?>
							<span class="bafw-history__badge">
								<?php
								echo 'down' === $auction->get_bid_direction()
									? esc_html__( 'Lowest bid', 'bidra-auctions-for-woocommerce' )
									: esc_html__( 'Highest bid', 'bidra-auctions-for-woocommerce' );
								?>
							</span>
						<?php endif; ?>
					</td>
					<td class="bafw-history__bid" data-title="<?php esc_attr_e( 'Bid', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo wp_kses_post( bafw_price( $bafw_bid->bid ) ); ?>
					</td>
					<td class="bafw-history__date" data-title="<?php esc_attr_e( 'Date', 'bidra-auctions-for-woocommerce' ); ?>">
						<?php echo esc_html( bafw_format_date( $bafw_bid->date_created ) ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

<?php endif; ?>
