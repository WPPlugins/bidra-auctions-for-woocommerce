<?php
/**
 * Auction won email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/bafw-auction-won.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.3.4
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Winning bid.
 * @var string                                              $email_heading Email heading.
 * @var \WC_Email                                           $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<p>
	<?php
	printf(
		/* translators: 1: auction name, 2: winning bid. */
		esc_html__( 'Congratulations! You won %1$s with a bid of %2$s.', 'bidra-auctions-for-woocommerce' ),
		'<strong>' . esc_html( $auction->get_name() ) . '</strong>',
		wp_kses_post( bafw_price( $amount, array( 'convert' => false ) ) )
	);
	?>
</p>

<?php
/**
 * Fires after the auction details of an auction email, before the call to action.
 *
 * @since 1.3.0
 * @param \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction    Auction product object.
 * @param \WC_Email                                            $email      Email object.
 * @param bool                                                 $plain_text Whether the email is plain text.
 */
do_action( 'bafw_email_auction_details', $auction, $email, false );
?>

<p><?php esc_html_e( 'Complete your purchase to secure the item.', 'bidra-auctions-for-woocommerce' ); ?></p>

<p>
	<a href="<?php echo esc_url( $auction->get_pay_url() ); ?>">
		<?php esc_html_e( 'Pay for your auction', 'bidra-auctions-for-woocommerce' ); ?>
	</a>
</p>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
