<?php
/**
 * Auction bid form.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-bid-form.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_is_winning = is_user_logged_in() && $auction->get_current_bidder() === get_current_user_id();
$bafw_minimum    = $auction->get_minimum_bid();
?>
<div class="bafw-auction" data-bafw-auction="<?php echo esc_attr( $auction->get_id() ); ?>">

	<div class="bafw-auction__summary">
		<p class="bafw-auction__price" data-bafw-field="price_html">
			<?php echo wp_kses_post( $auction->get_price_html() ); ?>
		</p>
		<p class="bafw-auction__bids">
			<span data-bafw-field="bid_count"><?php echo esc_html( number_format_i18n( $auction->get_bid_count() ) ); ?></span>
			<?php esc_html_e( 'bids placed', 'bidra-auctions-for-woocommerce' ); ?>
		</p>
	</div>

	<?php
	/**
	 * Fires before the auction bid form.
	 *
	 * @since 1.0.0
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 */
	do_action( 'bafw_before_bid_form', $auction );
	?>

	<?php if ( $auction->is_closed() ) : ?>

		<div class="bafw-auction__closed woocommerce-info">
			<?php if ( $auction->is_winner() ) : ?>
				<?php esc_html_e( 'Congratulations, you won this auction!', 'bidra-auctions-for-woocommerce' ); ?>
			<?php elseif ( $auction->get_winner_id() ) : ?>
				<?php esc_html_e( 'This auction has ended and the item has been sold.', 'bidra-auctions-for-woocommerce' ); ?>
			<?php elseif ( 'reserve_not_met' === $auction->get_fail_reason() ) : ?>
				<?php esc_html_e( 'This auction has ended without reaching its reserve price.', 'bidra-auctions-for-woocommerce' ); ?>
			<?php else : ?>
				<?php esc_html_e( 'This auction has ended without any bids.', 'bidra-auctions-for-woocommerce' ); ?>
			<?php endif; ?>
		</div>

	<?php elseif ( $auction->is_scheduled() ) : ?>

		<div class="bafw-auction__scheduled woocommerce-info">
			<?php
			printf(
				/* translators: %s: the date bidding opens. */
				esc_html__( 'Bidding on this auction opens on %s.', 'bidra-auctions-for-woocommerce' ),
				esc_html( bafw_format_date( $auction->get_start_date() ) )
			);
			?>
		</div>

	<?php elseif ( ! $auction->is_in_stock() ) : ?>

		<div class="bafw-auction__unavailable woocommerce-info">
			<?php esc_html_e( 'This auction is no longer available.', 'bidra-auctions-for-woocommerce' ); ?>
		</div>

	<?php elseif ( ! is_user_logged_in() ) : ?>

		<div class="bafw-auction__login woocommerce-info">
			<a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'myaccount' ) ) ); ?>" class="button">
				<?php esc_html_e( 'Log in', 'bidra-auctions-for-woocommerce' ); ?>
			</a>
			<?php esc_html_e( 'You need an account to place a bid on this auction.', 'bidra-auctions-for-woocommerce' ); ?>
		</div>

	<?php else : ?>

		<?php if ( $bafw_is_winning ) : ?>
			<p class="bafw-auction__winning woocommerce-message" data-bafw-field="winning_notice">
				<?php esc_html_e( 'You are currently the highest bidder.', 'bidra-auctions-for-woocommerce' ); ?>
			</p>
		<?php endif; ?>

		<form class="bafw-bid-form" method="post" action="<?php echo esc_url( get_permalink( $auction->get_id() ) ); ?>">
			<p class="bafw-bid-form__hint">
				<?php
				printf(
					/* translators: %s: the minimum acceptable bid. */
					esc_html__( 'Enter %s or more', 'bidra-auctions-for-woocommerce' ),
					'<strong data-bafw-field="minimum_bid_html">' . esc_html( wp_strip_all_tags( wc_price( $bafw_minimum ) ) ) . '</strong>'
				);
				?>
			</p>

			<div class="bafw-bid-form__row">
				<label class="screen-reader-text" for="bafw_bid_value">
					<?php esc_html_e( 'Your bid', 'bidra-auctions-for-woocommerce' ); ?>
				</label>
				<input
					type="number"
					class="bafw-bid-form__input input-text"
					name="bafw_bid_value"
					id="bafw_bid_value"
					value="<?php echo esc_attr( $bafw_minimum ); ?>"
					min="<?php echo esc_attr( $bafw_minimum ); ?>"
					data-bafw-field="minimum_bid_input"
					step="any"
					required
				/>
				<button type="submit" class="button alt bafw-bid-form__button">
					<?php esc_html_e( 'Place bid', 'bidra-auctions-for-woocommerce' ); ?>
				</button>
			</div>

			<input type="hidden" name="bafw_place_bid" value="<?php echo esc_attr( $auction->get_id() ); ?>" />
			<?php wp_nonce_field( 'bafw_place_bid', 'bafw_bid_nonce' ); ?>
		</form>

	<?php endif; ?>

	<?php
	/**
	 * Fires after the auction bid form.
	 *
	 * @since 1.0.0
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 */
	do_action( 'bafw_after_bid_form', $auction );
	?>
</div>
