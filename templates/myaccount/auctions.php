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
 * @version 1.3.4
 *
 * @var array  $views       Available views, keyed by slug.
 * @var string $current     Slug of the view being displayed.
 * @var array  $auctions    Auction product objects to list.
 * @var bool   $custom_view Whether an add-on renders this view itself.
 */

defined( 'ABSPATH' ) || exit;

$bafw_custom_view = ! empty( $custom_view );
?>
<div class="bafw-account">

	<nav class="bafw-account__nav" aria-label="<?php esc_attr_e( 'Auction lists', 'bidra-auctions-for-woocommerce' ); ?>">
		<ul>
			<?php foreach ( $views as $bafw_slug => $bafw_label ) : ?>
				<li class="<?php echo $bafw_slug === $current ? 'is-active' : ''; ?>">
					<a href="<?php echo esc_url( bafw_get_account_auctions_url( $bafw_slug ) ); ?>"<?php echo $bafw_slug === $current ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $bafw_label ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<?php
	/**
	 * Fires above the auction list of a My Account auctions tab.
	 *
	 * @since 1.3.0
	 * @param string $current  Slug of the view being displayed.
	 * @param array  $auctions Auction product objects being listed.
	 */
	do_action( 'bafw_account_auctions_before_table', $current, $auctions );
	?>

	<?php if ( $bafw_custom_view ) : ?>

		<?php
		/** This action is documented in includes/Frontend/MyAccount.php */
		do_action( 'bafw_account_auctions_view_' . $current, $current );
		?>

	<?php elseif ( empty( $auctions ) ) : ?>

		<div class="woocommerce-info">
			<?php
			switch ( $current ) {
				case 'won':
					esc_html_e( 'You have not won any auctions yet.', 'bidra-auctions-for-woocommerce' );
					break;
				case 'watchlist':
					esc_html_e( 'Your watchlist is empty.', 'bidra-auctions-for-woocommerce' );
					break;
				case 'lost':
					esc_html_e( 'No auctions here. Auctions you bid on but did not win are listed in this tab.', 'bidra-auctions-for-woocommerce' );
					break;
				default:
					esc_html_e( 'You have no active bids right now.', 'bidra-auctions-for-woocommerce' );
					break;
			}
			?>
		</div>

	<?php else : ?>

		<table class="woocommerce-orders-table shop_table shop_table_responsive bafw-account__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th scope="col">
						<?php
						echo 'won' === $current || 'lost' === $current
							? esc_html__( 'Final bid', 'bidra-auctions-for-woocommerce' )
							: esc_html__( 'Current bid', 'bidra-auctions-for-woocommerce' );
						?>
					</th>
					<th scope="col"><?php esc_html_e( 'Status', 'bidra-auctions-for-woocommerce' ); ?></th>
					<th scope="col">
						<?php
						echo 'won' === $current || 'lost' === $current
							? esc_html__( 'Ended', 'bidra-auctions-for-woocommerce' )
							: esc_html__( 'Ends', 'bidra-auctions-for-woocommerce' );
						?>
					</th>
					<th scope="col"><?php esc_html_e( 'Actions', 'bidra-auctions-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $auctions as $bafw_auction ) : ?>
					<?php
					$bafw_status     = bafw_get_bid_status( $bafw_auction );
					$bafw_needs_pay  = $bafw_auction->is_winner() && ! $bafw_auction->is_paid();
					$bafw_is_running = $bafw_auction->is_running();
					?>
					<tr data-bafw-auction="<?php echo esc_attr( $bafw_auction->get_id() ); ?>">
						<td data-title="<?php esc_attr_e( 'Auction', 'bidra-auctions-for-woocommerce' ); ?>">
							<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>">
								<?php echo esc_html( $bafw_auction->get_name() ); ?>
							</a>
						</td>
						<td data-title="<?php esc_attr_e( 'Current bid', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php echo wp_kses_post( bafw_price( $bafw_auction->get_auction_price() ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Status', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php if ( $bafw_status ) : ?>
								<?php echo wp_kses_post( bafw_get_bid_status_html( $bafw_auction ) ); ?>
								<?php if ( 'won' === $bafw_status ) : ?>
									<span class="bafw-account__paid bafw-account__paid--<?php echo $bafw_auction->is_paid() ? 'yes' : 'no'; ?>">
										<?php
										echo $bafw_auction->is_paid()
											? esc_html__( 'Paid', 'bidra-auctions-for-woocommerce' )
											: esc_html__( 'Awaiting payment', 'bidra-auctions-for-woocommerce' );
										?>
									</span>
								<?php endif; ?>
								<?php
								/**
								 * Fires after the bid status of an auction in the My Account auction lists.
								 *
								 * @since 1.3.4
								 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $bafw_auction Auction product object.
								 * @param string                                               $current      Slug of the view being displayed.
								 */
								do_action( 'bafw_account_auction_status', $bafw_auction, $current );
								?>
							<?php elseif ( $bafw_auction->is_closed() ) : ?>
								<?php esc_html_e( 'Ended', 'bidra-auctions-for-woocommerce' ); ?>
							<?php elseif ( $bafw_auction->is_scheduled() ) : ?>
								<?php esc_html_e( 'Not started', 'bidra-auctions-for-woocommerce' ); ?>
							<?php else : ?>
								<?php esc_html_e( 'Running', 'bidra-auctions-for-woocommerce' ); ?>
							<?php endif; ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Ends', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php echo esc_html( bafw_format_date( $bafw_auction->get_end_date() ) ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Actions', 'bidra-auctions-for-woocommerce' ); ?>">
							<?php if ( $bafw_needs_pay ) : ?>
								<a href="<?php echo esc_url( $bafw_auction->add_to_cart_url() ); ?>" class="woocommerce-button button bafw-account__pay">
									<?php esc_html_e( 'Pay now', 'bidra-auctions-for-woocommerce' ); ?>
								</a>
							<?php elseif ( $bafw_is_running && 'outbid' === $bafw_status ) : ?>
								<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>" class="woocommerce-button button">
									<?php esc_html_e( 'Bid again', 'bidra-auctions-for-woocommerce' ); ?>
								</a>
							<?php else : ?>
								<a href="<?php echo esc_url( $bafw_auction->get_permalink() ); ?>" class="woocommerce-button button">
									<?php esc_html_e( 'View', 'bidra-auctions-for-woocommerce' ); ?>
								</a>
							<?php endif; ?>
							<?php
							/**
							 * Fires after the action buttons of an auction in the My Account auction lists.
							 *
							 * @since 1.3.4
							 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $bafw_auction Auction product object.
							 * @param string                                               $current      Slug of the view being displayed.
							 */
							do_action( 'bafw_account_auction_actions', $bafw_auction, $current );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

	<?php endif; ?>
</div>
