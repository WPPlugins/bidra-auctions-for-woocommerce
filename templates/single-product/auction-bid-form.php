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
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_minimum = $auction->get_minimum_bid();

// Bids move up in a regular auction; add-ons may add auction types where they move down.
$bafw_is_down = 'down' === $auction->get_bid_direction();

// Follow the visitor's WooCommerce currency for the bid field (a currency switcher may change it).
$bafw_decimals        = wc_get_price_decimals();
$bafw_minimum_value   = wc_format_decimal( bafw_display_amount( $bafw_minimum, $auction ), $bafw_decimals );
$bafw_step            = $bafw_decimals > 0 ? '0.' . str_repeat( '0', $bafw_decimals - 1 ) . '1' : '1';
$bafw_price_format    = get_woocommerce_price_format();
$bafw_symbol_first    = strpos( $bafw_price_format, '%1$s' ) < strpos( $bafw_price_format, '%2$s' );
$bafw_currency_pos    = $bafw_symbol_first ? 'left' : 'right';
$bafw_currency_symbol = bafw_get_currency_symbol();
$bafw_quick_bids      = bafw_get_quick_bids( $auction );
$bafw_terms_page_id   = bafw_is_terms_consent_required() ? bafw_get_terms_page_id() : 0;
?>
<div class="bafw-auction" data-bafw-auction="<?php echo esc_attr( $auction->get_id() ); ?>" data-bafw-direction="<?php echo esc_attr( $auction->get_bid_direction() ); ?>">

	<div class="bafw-auction__summary">
		<p class="bafw-auction__price" data-bafw-field="price_html">
			<?php echo wp_kses_post( $auction->get_price_html() ); ?>
		</p>
		<p class="bafw-auction__bids">
			<span data-bafw-field="bid_count"><?php echo esc_html( number_format_i18n( $auction->get_bid_count() ) ); ?></span>
			<span data-bafw-field="bid_count_label"><?php echo esc_html( _n( 'bid placed', 'bids placed', $auction->get_bid_count(), 'bidra-auctions-for-woocommerce' ) ); ?></span>
		</p>
		<?php
		// Where the logged-in bidder stands: winning, outbid, won or not won.
		echo wp_kses_post( bafw_get_bid_status_html( $auction ) );
		?>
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
			<?php elseif ( $auction->is_sold() ) : ?>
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

		<form class="bafw-bid-form" method="post" action="<?php echo esc_url( get_permalink( $auction->get_id() ) ); ?>">
			<p class="bafw-bid-form__hint">
				<?php
				printf(
					$bafw_is_down
						/* translators: %s: the highest acceptable bid. */
						? esc_html__( 'Enter %s or less', 'bidra-auctions-for-woocommerce' )
						/* translators: %s: the minimum acceptable bid. */
						: esc_html__( 'Enter %s or more', 'bidra-auctions-for-woocommerce' ),
					'<strong data-bafw-field="minimum_bid_html">' . esc_html( bafw_price_text( $bafw_minimum ) ) . '</strong>'
				);
				?>
			</p>

			<div class="bafw-bid-form__row">
				<label class="screen-reader-text" for="bafw_bid_value">
					<?php esc_html_e( 'Your bid', 'bidra-auctions-for-woocommerce' ); ?>
				</label>
				<span class="bafw-bid-form__field bafw-bid-form__field--<?php echo esc_attr( $bafw_currency_pos ); ?>">
					<?php if ( $bafw_symbol_first ) : ?>
						<span class="bafw-bid-form__currency" aria-hidden="true"><?php echo esc_html( $bafw_currency_symbol ); ?></span>
					<?php endif; ?>
					<input
						type="number"
						class="bafw-bid-form__input input-text"
						name="bafw_bid_value"
						id="bafw_bid_value"
						value="<?php echo esc_attr( $bafw_minimum_value ); ?>"
						<?php if ( $bafw_is_down ) : ?>
							min="<?php echo esc_attr( $bafw_step ); ?>"
							max="<?php echo esc_attr( $bafw_minimum_value ); ?>"
						<?php else : ?>
							min="<?php echo esc_attr( $bafw_minimum_value ); ?>"
						<?php endif; ?>
						data-bafw-field="minimum_bid_input"
						step="<?php echo esc_attr( $bafw_step ); ?>"
						inputmode="decimal"
						required
					/>
					<?php if ( ! $bafw_symbol_first ) : ?>
						<span class="bafw-bid-form__currency" aria-hidden="true"><?php echo esc_html( $bafw_currency_symbol ); ?></span>
					<?php endif; ?>
				</span>
				<button type="submit" class="button alt bafw-bid-form__button">
					<?php esc_html_e( 'Place bid', 'bidra-auctions-for-woocommerce' ); ?>
				</button>
			</div>

			<?php if ( ! empty( $bafw_quick_bids ) ) : ?>
				<div class="bafw-quick-bids" data-bafw-field="quick_bids" role="group" aria-label="<?php esc_attr_e( 'Quick bid amounts', 'bidra-auctions-for-woocommerce' ); ?>">
					<span class="bafw-quick-bids__label"><?php esc_html_e( 'Quick bid:', 'bidra-auctions-for-woocommerce' ); ?></span>
					<?php foreach ( $bafw_quick_bids as $bafw_quick_bid ) : ?>
						<button type="button" class="bafw-quick-bids__button" data-bafw-quick-bid="<?php echo esc_attr( $bafw_quick_bid['value'] ); ?>">
							<?php echo esc_html( $bafw_quick_bid['label'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $bafw_terms_page_id ) : ?>
				<p class="bafw-bid-form__terms">
					<label for="bafw_accept_terms">
						<input type="checkbox" name="bafw_accept_terms" id="bafw_accept_terms" value="1" required />
						<?php
						printf(
							/* translators: %s: link to the auction terms page. */
							esc_html__( 'I have read and agree to the %s.', 'bidra-auctions-for-woocommerce' ),
							'<a href="' . esc_url( get_permalink( $bafw_terms_page_id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'auction terms', 'bidra-auctions-for-woocommerce' ) . '</a>'
						);
						?>
					</label>
				</p>
			<?php endif; ?>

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
