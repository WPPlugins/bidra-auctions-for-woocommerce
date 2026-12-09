<?php
/**
 * Auction add to cart area.
 *
 * Renders the Buy It Now button while the auction is running, and the pay button for
 * the winner once it has closed.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/add-to-cart/auction.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.3.4
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $auction->is_purchasable() || ! $auction->is_in_stock() ) {
	return;
}

$bafw_is_buy_now = $auction->is_buy_now_available();
?>
<div class="bafw-add-to-cart">
	<?php if ( $bafw_is_buy_now ) : ?>
		<p class="bafw-add-to-cart__price">
			<?php esc_html_e( 'Skip the auction and buy it now for', 'bidra-auctions-for-woocommerce' ); ?>
			<strong><?php echo wp_kses_post( bafw_price( $auction->get_buy_now_price() ) ); ?></strong>
		</p>
	<?php else : ?>
		<p class="bafw-add-to-cart__price">
			<?php esc_html_e( 'You won this auction with a bid of', 'bidra-auctions-for-woocommerce' ); ?>
			<strong><?php echo wp_kses_post( bafw_price( $auction->get_current_bid() ) ); ?></strong>
		</p>
	<?php endif; ?>

	<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $auction->get_permalink() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook. ?>" method="post" enctype="multipart/form-data">
		<?php do_action( 'woocommerce_before_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook. ?>

		<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $auction->get_id() ); ?>" />
		<input type="hidden" name="quantity" value="1" />

		<button type="submit" name="bafw-add-to-cart" value="<?php echo esc_attr( $auction->get_id() ); ?>" class="single_add_to_cart_button button alt">
			<?php echo esc_html( $auction->single_add_to_cart_text() ); ?>
		</button>

		<?php do_action( 'woocommerce_after_add_to_cart_button' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook. ?>
	</form>

	<?php
	/**
	 * Fires after the auction add to cart form (the winner's pay button or Buy It Now).
	 *
	 * Use it for content that has its own form, which cannot sit inside the cart form.
	 *
	 * @since 1.3.4
	 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
	 */
	do_action( 'bafw_after_auction_add_to_cart_form', $auction );
	?>
</div>
