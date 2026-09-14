<?php
/**
 * The Bidra Auctions admin page wrapper.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\views
 *
 * @var array  $tabs        Available tabs, keyed by slug.
 * @var string $current_tab Slug of the tab being viewed.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

?>
<div class="wrap bafw-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Auctions', 'bidra-auctions-for-woocommerce' ); ?></h1>

	<nav class="nav-tab-wrapper bafw-nav-tabs">
		<?php foreach ( $tabs as $bafw_slug => $bafw_label ) : ?>
			<a
				href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=' . $bafw_slug ) ); ?>"
				class="nav-tab <?php echo $bafw_slug === $current_tab ? 'nav-tab-active' : ''; ?>"
			>
				<?php echo esc_html( $bafw_label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="bafw-tab-content bafw-tab-content--<?php echo esc_attr( $current_tab ); ?>">
		<?php
		$bafw_view = __DIR__ . '/' . $current_tab . '.php';

		if ( file_exists( $bafw_view ) ) {
			require $bafw_view;
		} else {
			/**
			 * Fires when a tab registered by an add-on is rendered.
			 *
			 * @since 1.0.0
			 * @param string $current_tab Slug of the tab being viewed.
			 */
			do_action( 'bafw_admin_tab_' . $current_tab, $current_tab );
		}
		?>
	</div>
</div>
