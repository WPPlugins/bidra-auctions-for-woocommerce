<?php
/**
 * My Account auctions.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/myaccount/auctions.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var array  $views    Available views, keyed by slug.
 * @var string $current  Slug of the view being displayed.
 * @var array  $auctions Auction product objects to list.
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="bafw-account">

	<nav class="bafw-account__nav">
		<ul>
			<?php foreach ( $views as $bafw_slug => $bafw_label ) : ?>
				<li class="<?php echo $bafw_slug === $current ? 'is-active' : ''; ?>">
					<a href="<?php echo esc_url( bafw_get_account_auctions_url( $bafw_slug ) ); ?>">
						<?php echo esc_html( $bafw_label ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<?php if ( empty( $auctions ) ) : ?>

		<div class="woocommerce-info">
			<?php
			switch ( $current ) {
				case 'winning':
					esc_html_e( 'You are not the highest bidder on any auction right now.', 'bidra-auctions-for-woocommerce' );
					break;
				case 'won':
					esc_html_e( 'You have not won any auctions yet.', 'bidra-auctions-for-woocommerce' );
					break;
				case 'watchlist':
					esc_html_e( 'Your watchlist is empty.', 'bidra-auctions-for-woocommerce' );
					break;
				default:
					esc_html_e( 'You have not placed any bids yet.', 'bidra-auctions-for-woocommerce' );
					break;
			}
			?>
		</div>

	<?php else : ?>

		<table class="woocommerce-orders-table shop_table shop_table_responsive bafw-account__table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Current bid', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Ends', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'bidra-auctions-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $auctions as $bafw_auction ) : ?>
					<tr>
						<td data-title="<?php esc_attr_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?>">
							<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>">
								<?php echo esc_html( $bafw_auction->get_name() ); ?>
							</a>
						</td>
						<td data-title="<?php esc_attr_e( 'Current bid', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php echo wp_kses_post( bafw_price( $bafw_auction->get_auction_price() ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Status', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php
							if ( $bafw_auction->is_winner() ) {
								esc_html_e( 'You won', 'bidra-auctions-for-woocommerce' );
							} elseif ( $bafw_auction->is_closed() ) {
								esc_html_e( 'Ended', 'bidra-auctions-for-woocommerce' );
							} elseif ( $bafw_auction->get_current_bidder() === get_current_user_id() ) {
								esc_html_e( 'You are winning', 'bidra-auctions-for-woocommerce' );
							} elseif ( $bafw_auction->is_scheduled() ) {
								esc_html_e( 'Not started', 'bidra-auctions-for-woocommerce' );
							} else {
								esc_html_e( 'Outbid', 'bidra-auctions-for-woocommerce' );
							}
							?>
						</td>
						<td data-title="<?php esc_attr_e( 'Ends', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php echo esc_html( bafw_format_date( $bafw_auction->get_end_date() ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Actions', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php if ( $bafw_auction->is_winner() && ! $bafw_auction->is_paid() ) : ?>
								<a href="<?php echo esc_url( $bafw_auction->add_to_cart_url() ); ?>" class="woocommerce-button button">
									<?php esc_html_e( 'Pay now', 'bidra-auctions-for-woocommerce' ); ?>
								</a>
							<?php else : ?>
								<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>" class="woocommerce-button button">
									<?php esc_html_e( 'View', 'bidra-auctions-for-woocommerce' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

	<?php endif; ?>
</div>
