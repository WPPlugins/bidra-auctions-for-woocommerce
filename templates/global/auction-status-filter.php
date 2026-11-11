<?php
/**
 * Auction status filter: links that narrow a product archive to live, upcoming or
 * ended auctions.
 *
 * This template can be overridden by copying it to
 * yourtheme/woocommerce/global/auction-status-filter.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package BidraAuctionsForWooCommerce/Templates
 * @since 1.3.0
 * @version 1.3.0
 *
 * @var array  $filters Filter labels keyed by the `auction_status` query value.
 * @var string $current The active filter, or an empty string.
 * @var string $base    URL the filter links are built from.
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="bafw-status-filter" aria-label="<?php esc_attr_e( 'Filter auctions by status', 'bidra-auctions-for-woocommerce' ); ?>">
	<ul>
		<li class="<?php echo '' === $current ? 'is-active' : ''; ?>">
			<a href="<?php echo esc_url( $base ); ?>"<?php echo '' === $current ? ' aria-current="true"' : ''; ?>>
				<?php esc_html_e( 'All', 'bidra-auctions-for-woocommerce' ); ?>
			</a>
		</li>
		<?php foreach ( $filters as $bafw_slug => $bafw_label ) : ?>
			<li class="<?php echo $bafw_slug === $current ? 'is-active' : ''; ?>">
				<a href="<?php echo esc_url( add_query_arg( 'auction_status', $bafw_slug, $base ) ); ?>"<?php echo $bafw_slug === $current ? ' aria-current="true"' : ''; ?>>
					<?php echo esc_html( $bafw_label ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
