<?php
/**
 * The setup wizard screen.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 *
 * @var bool       $is_done Whether the wizard has just run.
 * @var array|bool $result  IDs created by the last run.
 * @var int        $page_id ID of the existing auctions page, or 0.
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

?>
<div class="wrap bafw-wrap bafw-setup">
	<h1><?php esc_html_e( 'Set up your auctions', 'bidra-auctions-for-woocommerce' ); ?></h1>

	<?php if ( $is_done ) : ?>

		<div class="bafw-setup__card">
			<h2><?php esc_html_e( 'You are ready to run auctions', 'bidra-auctions-for-woocommerce' ); ?></h2>
			<ul class="bafw-setup__results">
				<?php if ( ! empty( $result['page_id'] ) ) : ?>
					<li>
						<?php esc_html_e( 'The Auctions page is ready.', 'bidra-auctions-for-woocommerce' ); ?>
						<a href="<?php echo esc_url( get_permalink( $result['page_id'] ) ); ?>"><?php esc_html_e( 'View page', 'bidra-auctions-for-woocommerce' ); ?></a>
						&middot;
						<a href="<?php echo esc_url( get_edit_post_link( $result['page_id'] ) ); ?>"><?php esc_html_e( 'Edit page', 'bidra-auctions-for-woocommerce' ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( ! empty( $result['auction_id'] ) ) : ?>
					<li>
						<?php esc_html_e( 'A sample auction was saved as a draft.', 'bidra-auctions-for-woocommerce' ); ?>
						<a href="<?php echo esc_url( get_edit_post_link( $result['auction_id'] ) ); ?>"><?php esc_html_e( 'Open the sample auction', 'bidra-auctions-for-woocommerce' ); ?></a>
					</li>
				<?php endif; ?>
				<li><?php esc_html_e( 'Your settings were saved.', 'bidra-auctions-for-woocommerce' ); ?></li>
			</ul>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Create an auction', 'bidra-auctions-for-woocommerce' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=settings' ) ); ?>"><?php esc_html_e( 'All auction settings', 'bidra-auctions-for-woocommerce' ); ?></a>
			</p>
			<p class="description"><?php esc_html_e( 'To create an auction, add a product and choose "Auction" as the product type. The start price, bid increment and end date are in the Auction tab.', 'bidra-auctions-for-woocommerce' ); ?></p>
		</div>

	<?php else : ?>

		<p class="bafw-setup__intro"><?php esc_html_e( 'Three quick choices and you are done. Everything here is optional and can be changed later in WooCommerce → Auctions → Settings.', 'bidra-auctions-for-woocommerce' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bafw-setup__form">

			<div class="bafw-setup__card">
				<h2><?php esc_html_e( '1. Auctions page', 'bidra-auctions-for-woocommerce' ); ?></h2>
				<?php if ( $page_id ) : ?>
					<p>
						<?php
						printf(
							/* translators: %s: page title. */
							esc_html__( 'Your auctions page is "%s".', 'bidra-auctions-for-woocommerce' ),
							esc_html( get_the_title( $page_id ) )
						);
						?>
						<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>"><?php esc_html_e( 'View page', 'bidra-auctions-for-woocommerce' ); ?></a>
					</p>
				<?php else : ?>
					<label for="bafw_create_page">
						<input type="checkbox" name="bafw_create_page" id="bafw_create_page" value="1" checked />
						<?php esc_html_e( 'Create an "Auctions" page that lists the live auctions', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'The page is published with an auction grid and a Live / Upcoming / Ended filter. Add it to your menu when you are ready.', 'bidra-auctions-for-woocommerce' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="bafw-setup__card">
				<h2><?php esc_html_e( '2. Storefront', 'bidra-auctions-for-woocommerce' ); ?></h2>
				<p>
					<label for="bafw_ajax_refresh_enabled">
						<input type="checkbox" name="bafw_ajax_refresh_enabled" id="bafw_ajax_refresh_enabled" value="yes" <?php checked( get_option( 'bafw_ajax_refresh_enabled', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show new bids live, without reloading the page', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</p>
				<p>
					<label for="bafw_bid_confirmation">
						<input type="checkbox" name="bafw_bid_confirmation" id="bafw_bid_confirmation" value="yes" <?php checked( get_option( 'bafw_bid_confirmation', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Ask bidders to confirm the amount before a bid is placed', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</p>
				<p>
					<label for="bafw_watchlist_enabled">
						<input type="checkbox" name="bafw_watchlist_enabled" id="bafw_watchlist_enabled" value="yes" <?php checked( get_option( 'bafw_watchlist_enabled', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Let customers save auctions to a watchlist', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</p>
				<p>
					<label for="bafw_show_future">
						<input type="checkbox" name="bafw_show_future" id="bafw_show_future" value="yes" <?php checked( get_option( 'bafw_show_future', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show auctions that have not started yet in the shop', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</p>
				<p>
					<label for="bafw_show_finished">
						<input type="checkbox" name="bafw_show_finished" id="bafw_show_finished" value="yes" <?php checked( get_option( 'bafw_show_finished', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Keep finished auctions visible in the shop', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</p>
			</div>

			<div class="bafw-setup__card">
				<h2><?php esc_html_e( '3. Sample auction', 'bidra-auctions-for-woocommerce' ); ?></h2>
				<label for="bafw_create_sample">
					<input type="checkbox" name="bafw_create_sample" id="bafw_create_sample" value="1" />
					<?php esc_html_e( 'Add a sample auction as a draft', 'bidra-auctions-for-woocommerce' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'A draft product with the auction fields filled in, so you can see how an auction is set up. It is not visible to customers until you publish it.', 'bidra-auctions-for-woocommerce' ); ?></p>
			</div>

			<p class="bafw-setup__actions">
				<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Finish setup', 'bidra-auctions-for-woocommerce' ); ?></button>
				<a class="bafw-setup__skip" href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=settings' ) ); ?>"><?php esc_html_e( 'Skip for now', 'bidra-auctions-for-woocommerce' ); ?></a>
			</p>

			<input type="hidden" name="action" value="bafw_run_setup" />
			<?php wp_nonce_field( 'bafw_run_setup' ); ?>
		</form>

	<?php endif; ?>
</div>
