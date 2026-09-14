<?php
/**
 * The bids list table view.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\views
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$bafw_table = new \BidraAuctionsForWooCommerce\Admin\ListTables\BidsTable();
$bafw_table->prepare_items();

// Reading the filter value is a navigation concern, so no nonce is required.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$bafw_auction_id = isset( $_GET['auction_id'] ) ? absint( wp_unslash( $_GET['auction_id'] ) ) : 0;
$bafw_auction    = $bafw_auction_id ? bafw_get_auction( $bafw_auction_id ) : false;
?>
<p class="bafw-tab-description">
	<?php esc_html_e( 'Every bid placed in your store. Deleting a bid recalculates the auction from the bids that remain.', 'bidra-auctions-for-woocommerce' ); ?>
</p>

<?php if ( $bafw_auction ) : ?>
	<div class="notice notice-info inline">
		<p>
			<?php
			printf(
				/* translators: %s: auction name. */
				esc_html__( 'Showing bids for "%s" only.', 'bidra-auctions-for-woocommerce' ),
				esc_html( $bafw_auction->get_name() )
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=bids' ) ); ?>">
				<?php esc_html_e( 'Show all bids', 'bidra-auctions-for-woocommerce' ); ?>
			</a>
		</p>
	</div>
<?php endif; ?>

<form id="bafw-bids-form" method="get">
	<input type="hidden" name="page" value="bafw" />
	<input type="hidden" name="tab" value="bids" />
	<?php if ( $bafw_auction_id ) : ?>
		<input type="hidden" name="auction_id" value="<?php echo esc_attr( $bafw_auction_id ); ?>" />
	<?php endif; ?>

	<?php
	$bafw_table->search_box( __( 'Search bids', 'bidra-auctions-for-woocommerce' ), 'bafw-bid-search' );
	$bafw_table->display();
	?>
</form>
