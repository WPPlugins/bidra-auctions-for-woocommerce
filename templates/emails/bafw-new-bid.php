<?php
/**
 * New bid email (HTML).
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/emails/bafw-new-bid.php.
 *
 * @package BidraAuctionsForWooCommerce/Templates/Emails
 * @since 1.0.0
 * @version 1.1.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction       Auction product object.
 * @var float                                               $amount        Bid amount.
 * @var string                                              $email_heading Email heading.
 * @var \WC_Email                                           $email         Email object.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<p>
	<?php
	printf(
		/* translators: 1: bid amount, 2: auction name. */
		esc_html__( 'A new bid of %1$s has been placed on %2$s.', 'bidra-auctions-for-woocommerce' ),
		wp_kses_post( bafw_price( $amount, array( 'convert' => false ) ) ),
		'<strong>' . esc_html( $auction->get_name() ) . '</strong>'
	);
	?>
</p>

<ul>
	<li><?php esc_html_e( 'Current bid:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo wp_kses_post( bafw_price( $auction->get_current_bid(), array( 'convert' => false ) ) ); ?></li>
	<li><?php esc_html_e( 'Total bids:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo esc_html( number_format_i18n( $auction->get_bid_count() ) ); ?></li>
	<?php if ( $auction->has_reserve() ) : ?>
		<li>
			<?php esc_html_e( 'Reserve price:', 'bidra-auctions-for-woocommerce' ); ?>
			<?php
			echo $auction->is_reserve_met()
				? esc_html__( 'met', 'bidra-auctions-for-woocommerce' )
				: esc_html__( 'not met', 'bidra-auctions-for-woocommerce' );
			?>
		</li>
	<?php endif; ?>
	<li><?php esc_html_e( 'Auction ends:', 'bidra-auctions-for-woocommerce' ); ?> <?php echo esc_html( bafw_format_date( $auction->get_end_date() ) ); ?></li>
</ul>

<p>
	<a href="<?php echo esc_url( $auction->get_permalink() ); ?>">
		<?php esc_html_e( 'View the auction', 'bidra-auctions-for-woocommerce' ); ?>
	</a>
</p>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
