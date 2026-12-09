<?php
/**
 * Auction failed email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/bafw-auction-failed.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var string                                              $fail_reason   Failure reason.
 * @var string                                              $email_heading Email heading.
 * @var \WC_Email                                           $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<p>
	<?php
	printf(
		/* translators: %s: auction name. */
		esc_html__( 'The auction %s has closed without selling.', 'bidra-auctions-for-woocommerce' ),
		'<strong>' . esc_html( $auction->get_name() ) . '</strong>'
	);
	?>
</p>

<p>
	<?php
	if ( 'reserve_not_met' === $fail_reason ) {
		printf(
			/* translators: 1: highest bid, 2: reserve price. */
			esc_html__( 'The highest bid was %1$s, which did not reach the reserve price of %2$s.', 'bidra-auctions-for-woocommerce' ),
			wp_kses_post( bafw_price( $auction->get_current_bid(), array( 'convert' => false ) ) ),
			wp_kses_post( bafw_price( $auction->get_reserve_price(), array( 'convert' => false ) ) )
		);
	} else {
		esc_html_e( 'No bids were placed on this auction.', 'bidra-auctions-for-woocommerce' );
	}
	?>
</p>

<p><?php esc_html_e( 'You may want to relist the item with a lower start price or a longer bidding window.', 'bidra-auctions-for-woocommerce' ); ?></p>

<p>
	<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $auction->get_id() . '&action=edit' ) ); ?>">
		<?php esc_html_e( 'Manage the auction', 'bidra-auctions-for-woocommerce' ); ?>
	</a>
</p>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
