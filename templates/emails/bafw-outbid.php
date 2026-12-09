<?php
/**
 * Outbid email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/bafw-outbid.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        The new highest bid.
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
		esc_html__( 'Someone has placed a higher bid on %s.', 'bidra-auctions-for-woocommerce' ),
		'<strong>' . esc_html( $auction->get_name() ) . '</strong>'
	);
	?>
</p>

<ul>
	<li><?php esc_html_e( 'Current bid:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo wp_kses_post( bafw_price( $amount, array( 'convert' => false ) ) ); ?></li>
	<li><?php esc_html_e( 'Your next bid must be at least:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo wp_kses_post( bafw_price( $auction->get_minimum_bid(), array( 'convert' => false ) ) ); ?></li>
	<li><?php esc_html_e( 'Auction ends:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo esc_html( bafw_format_date( $auction->get_end_date() ) ); ?></li>
</ul>

<p><?php esc_html_e( 'There is still time to win. Place a new bid before the auction closes.', 'bidra-auctions-for-woocommerce' ); ?></p>

<p>
	<a href="<?php echo esc_url( $auction->get_permalink() ); ?>">
		<?php esc_html_e( 'Place a new bid', 'bidra-auctions-for-woocommerce' ); ?>
	</a>
</p>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
