<?php
/**
 * Auction watchlist toggle.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/single-product/auction-watchlist.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.0.0
 * @version 1.0.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_watching = $auction->is_watched_by();
?>
<p class="bafw-watchlist">
	<button
		type="button"
		class="bafw-watchlist__toggle<?php echo $bafw_watching ? ' is-watching' : ''; ?>"
		data-bafw-watchlist="<?php echo esc_attr( $auction->get_id() ); ?>"
		aria-pressed="<?php echo $bafw_watching ? 'true' : 'false'; ?>"
	>
		<span class="bafw-watchlist__icon" aria-hidden="true">&#9733;</span>
		<span class="bafw-watchlist__label">
			<?php
			echo $bafw_watching
				? esc_html__( 'Remove from watchlist', 'bidra-auctions-for-woocommerce' )
				: esc_html__( 'Add to watchlist', 'bidra-auctions-for-woocommerce' );
			?>
		</span>
	</button>
</p>
