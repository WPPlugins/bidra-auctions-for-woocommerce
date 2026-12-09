<?php
/**
 * Auction finished email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/bafw-auction-finished.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Winning bid.
 * @var int                                                 $winner_id     Winner user ID.
 * @var string                                              $email_heading Email heading.
 * @var \WC_Email                                           $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

$bafw_winner = get_userdata( $winner_id );

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<p>
	<?php
	printf(
		/* translators: %s: auction name. */
		esc_html__( 'The auction %s has closed with a winning bidder.', 'bidra-auctions-for-woocommerce' ),
		'<strong>' . esc_html( $auction->get_name() ) . '</strong>'
	);
	?>
</p>

<ul>
	<li><?php esc_html_e( 'Winning bid:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo wp_kses_post( bafw_price( $amount, array( 'convert' => false ) ) ); ?></li>
	<li>
		<?php esc_html_e( 'Winner:', 'bidra-auctions-for-woocommerce' ); ?>
		<?php echo $bafw_winner ? esc_html( $bafw_winner->display_name . ' (' . $bafw_winner->user_email . ')' ) : esc_html__( 'Unknown', 'bidra-auctions-for-woocommerce' ); ?>
	</li>
	<li><?php esc_html_e( 'Total bids:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo esc_html( number_format_i18n( $auction->get_bid_count() ) ); ?></li>
</ul>

<p><?php esc_html_e( 'The winner has been emailed a link to complete the purchase.', 'bidra-auctions-for-woocommerce' ); ?></p>

<p>
	<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $auction->get_id() . '&action=edit' ) ); ?>">
		<?php esc_html_e( 'Manage the auction', 'bidra-auctions-for-woocommerce' ); ?>
	</a>
</p>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
