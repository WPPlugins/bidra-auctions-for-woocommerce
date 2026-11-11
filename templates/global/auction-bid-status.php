<?php
/**
 * Bid status badge: tells a bidder where they stand in an auction.
 *
 * The element is printed even without a status (hidden), so the live refresh can show
 * "You have been outbid" the moment it happens. It is a polite live region: screen
 * readers announce the change without interrupting.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/global/auction-bid-status.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.3.0
 * @version 1.3.0
 *
 * @var \BidraAuctionsForWooCommerce\Products\AuctionProduct $auction Auction product object.
 * @var string                                               $status  Status slug, or an empty string.
 * @var array                                                $labels  Status labels keyed by slug.
 */

defined( 'ABSPATH' ) || exit;

$bafw_label = isset( $labels[ $status ] ) ? $labels[ $status ] : '';
?>
<span
	class="bafw-bid-status<?php echo $status ? ' bafw-bid-status--' . esc_attr( $status ) : ''; ?>"
	data-bafw-field="bid_status"
	data-status="<?php echo esc_attr( $status ); ?>"
	role="status"
	aria-live="polite"
	<?php echo $bafw_label ? '' : 'hidden'; ?>
><?php echo esc_html( wp_strip_all_tags( html_entity_decode( $bafw_label, ENT_QUOTES, 'UTF-8' ) ) ); ?></span>
