<?php
/**
 * The auction winners list table view.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\views
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

$bafw_table = new \BidraAuctionsForWooCommerce\Admin\ListTables\WinnersTable();
$bafw_table->prepare_items();
?>
<p class="bafw-tab-description">
	<?php esc_html_e( 'Auctions that closed with a winning bidder, and whether the winner has paid.', 'bidra-auctions-for-woocommerce' ); ?>
</p>

<form id="bafw-winners-form" method="get">
	<input type="hidden" name="page" value="bafw" />
	<input type="hidden" name="tab" value="winners" />
	<?php $bafw_table->display(); ?>
</form>
