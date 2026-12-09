<?php
/**
 * The settings view.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\views
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

?>
<div class="bafw-settings">
	<form id="bafw-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<div class="bafw-form__content">

			<div class="field-group field-section">
				<h3><?php esc_html_e( 'Catalog', 'bidra-auctions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Control where auctions appear in your store.', 'bidra-auctions-for-woocommerce' ); ?></p>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Auctions page', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'bafw_auction_page_id',
							'id'                => 'bafw_auction_page_id',
							'selected'          => absint( get_option( 'bafw_auction_page_id' ) ),
							'show_option_none'  => esc_html__( '— Select a page —', 'bidra-auctions-for-woocommerce' ),
							'option_none_value' => '0',
						)
					);
					?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: the auctions shortcode. */
							esc_html__( 'The page that lists your auctions. Add the %s shortcode to that page to display the auction grid.', 'bidra-auctions-for-woocommerce' ),
							'<code>[bafw_auctions]</code>'
						);
						?>
					</p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Finished auctions', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_show_finished">
						<input name="bafw_show_finished" id="bafw_show_finished" type="checkbox" value="yes" <?php checked( get_option( 'bafw_show_finished' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show finished auctions in the catalog', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'When disabled, auctions disappear from the shop and category pages once they close.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Scheduled auctions', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_show_future">
						<input name="bafw_show_future" id="bafw_show_future" type="checkbox" value="yes" <?php checked( get_option( 'bafw_show_future' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show auctions that have not started yet', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Let shoppers preview upcoming auctions before bidding opens.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Shop page', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_hide_from_shop">
						<input name="bafw_hide_from_shop" id="bafw_hide_from_shop" type="checkbox" value="yes" <?php checked( get_option( 'bafw_hide_from_shop' ), 'yes' ); ?> />
						<?php esc_html_e( 'Do not mix auctions with regular products on the shop page', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Auctions stay available on their own page, on category pages and through the shortcodes.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group field-section">
				<h3><?php esc_html_e( 'Bidding', 'bidra-auctions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Rules that apply to every auction in your store.', 'bidra-auctions-for-woocommerce' ); ?></p>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Maximum bid amount', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<input
						name="bafw_max_bid_amount"
						id="bafw_max_bid_amount"
						type="text"
						class="regular-text"
						value="<?php echo esc_attr( get_option( 'bafw_max_bid_amount' ) ); ?>"
					/>
					<p class="description"><?php esc_html_e( 'The highest amount a single bid may be. Leave empty for no limit. Useful to catch mistyped bids.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Buy It Now', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_allow_buy_now_after_bid">
						<input name="bafw_allow_buy_now_after_bid" id="bafw_allow_buy_now_after_bid" type="checkbox" value="yes" <?php checked( get_option( 'bafw_allow_buy_now_after_bid' ), 'yes' ); ?> />
						<?php esc_html_e( 'Keep Buy It Now available after bidding has started', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'When disabled, the Buy It Now option disappears as soon as the first bid is placed.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Increase a winning bid', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_current_bidder_can_bid">
						<input name="bafw_current_bidder_can_bid" id="bafw_current_bidder_can_bid" type="checkbox" value="yes" <?php checked( get_option( 'bafw_current_bidder_can_bid' ), 'yes' ); ?> />
						<?php esc_html_e( 'Let the highest bidder raise their own winning bid', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'The bidder who is winning can place a higher bid, for example to stay ahead of last-minute bids. When disabled, they are told they are already winning. Sellers can never bid on their own auctions.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Bidder privacy', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_mask_bidder_names">
						<input name="bafw_mask_bidder_names" id="bafw_mask_bidder_names" type="checkbox" value="yes" <?php checked( get_option( 'bafw_mask_bidder_names' ), 'yes' ); ?> />
						<?php esc_html_e( 'Mask bidder names in the public bid history', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Names are shown as the first and last character only, for example B*******e.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Watchlist', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_watchlist_enabled">
						<input name="bafw_watchlist_enabled" id="bafw_watchlist_enabled" type="checkbox" value="yes" <?php checked( get_option( 'bafw_watchlist_enabled' ), 'yes' ); ?> />
						<?php esc_html_e( 'Let customers save auctions to a watchlist', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<br />
					<label for="bafw_show_watchers_count">
						<input name="bafw_show_watchers_count" id="bafw_show_watchers_count" type="checkbox" value="yes" <?php checked( get_option( 'bafw_show_watchers_count', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show how many people are watching on the auction page', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Quick bids', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_quick_bids_enabled">
						<input name="bafw_quick_bids_enabled" id="bafw_quick_bids_enabled" type="checkbox" value="yes" <?php checked( get_option( 'bafw_quick_bids_enabled', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show quick-bid buttons under the bid field', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'One-click amounts for the next bid, one increment further and four increments further.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Bid confirmation', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_bid_confirmation">
						<input name="bafw_bid_confirmation" id="bafw_bid_confirmation" type="checkbox" value="yes" <?php checked( get_option( 'bafw_bid_confirmation', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Ask bidders to confirm the amount before a bid is placed', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Prevents mistyped bids. The question appears inside the bid form, not in a browser pop-up.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Auction terms', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'bafw_terms_page_id',
							'id'                => 'bafw_terms_page_id',
							'selected'          => absint( get_option( 'bafw_terms_page_id' ) ),
							'show_option_none'  => esc_html__( '— No terms page —', 'bidra-auctions-for-woocommerce' ),
							'option_none_value' => '0',
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'When a page is selected, bidders must tick "I agree to the auction terms" before their first bid. The date of their consent is stored with their account.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group field-section">
				<h3><?php esc_html_e( 'Display', 'bidra-auctions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'How auctions behave on the storefront.', 'bidra-auctions-for-woocommerce' ); ?></p>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Countdown in product lists', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_countdown_in_loop">
						<input name="bafw_countdown_in_loop" id="bafw_countdown_in_loop" type="checkbox" value="yes" <?php checked( get_option( 'bafw_countdown_in_loop' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show the countdown timer on shop and category pages', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Badges in product lists', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<?php
					$bafw_enabled_badges = get_option( 'bafw_loop_badges', array_keys( bafw_get_badge_types() ) );
					$bafw_enabled_badges = is_array( $bafw_enabled_badges ) ? $bafw_enabled_badges : array();
					?>
					<?php foreach ( bafw_get_badge_types() as $bafw_badge_slug => $bafw_badge_label ) : ?>
						<label for="bafw_loop_badge_<?php echo esc_attr( $bafw_badge_slug ); ?>" class="bafw-inline-checkbox">
							<input name="bafw_loop_badges[]" id="bafw_loop_badge_<?php echo esc_attr( $bafw_badge_slug ); ?>" type="checkbox" value="<?php echo esc_attr( $bafw_badge_slug ); ?>" <?php checked( in_array( $bafw_badge_slug, $bafw_enabled_badges, true ) ); ?> />
							<?php echo esc_html( $bafw_badge_label ); ?>
						</label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Badges shown on auctions in the shop, category pages and auction grids. Colours can be changed with CSS custom properties, for example --bafw-badge-live-bg.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Ending soon', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<input
						name="bafw_ending_soon_minutes"
						id="bafw_ending_soon_minutes"
						type="number"
						min="0"
						step="1"
						class="small-text"
						value="<?php echo esc_attr( get_option( 'bafw_ending_soon_minutes', 60 ) ); ?>"
					/>
					<span><?php esc_html_e( 'minutes', 'bidra-auctions-for-woocommerce' ); ?></span>
					<p class="description"><?php esc_html_e( 'In the last minutes of an auction the countdown turns red and the "Ending soon" badge is shown. Enter 0 to switch this off.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Local time', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_local_time_enabled">
						<input name="bafw_local_time_enabled" id="bafw_local_time_enabled" type="checkbox" value="yes" <?php checked( get_option( 'bafw_local_time_enabled', 'yes' ), 'yes' ); ?> />
						<?php esc_html_e( 'Show auction times in the visitor\'s timezone and an "Add to calendar" link', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'The visitor\'s own time is only added when their timezone differs from the store\'s.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Live bid updates', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_ajax_refresh_enabled">
						<input name="bafw_ajax_refresh_enabled" id="bafw_ajax_refresh_enabled" type="checkbox" value="yes" <?php checked( get_option( 'bafw_ajax_refresh_enabled' ), 'yes' ); ?> />
						<?php esc_html_e( 'Refresh the current bid without reloading the page', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Updates pause automatically while the browser tab is in the background. Disable this on very busy stores to reduce server load.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Update interval', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<input
						name="bafw_ajax_refresh_interval"
						id="bafw_ajax_refresh_interval"
						type="number"
						min="5"
						step="1"
						class="small-text"
						value="<?php echo esc_attr( get_option( 'bafw_ajax_refresh_interval', 10 ) ); ?>"
					/>
					<span><?php esc_html_e( 'seconds', 'bidra-auctions-for-woocommerce' ); ?></span>
					<p class="description"><?php esc_html_e( 'How often the browser checks for a new bid. Longer intervals mean less load on your server. Minimum 5 seconds.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="field-group field-section">
				<h3><?php esc_html_e( 'Advanced', 'bidra-auctions-for-woocommerce' ); ?></h3>
			</div>

			<div class="field-group">
				<div class="field-label">
					<strong><?php esc_html_e( 'Remove data on uninstall', 'bidra-auctions-for-woocommerce' ); ?></strong>
				</div>
				<div class="field">
					<label for="bafw_delete_data_on_uninstall">
						<input name="bafw_delete_data_on_uninstall" id="bafw_delete_data_on_uninstall" type="checkbox" value="yes" <?php checked( get_option( 'bafw_delete_data_on_uninstall' ), 'yes' ); ?> />
						<?php esc_html_e( 'Delete all auction data when the plugin is deleted', 'bidra-auctions-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'This removes the bid history, the auction settings and the auction product data. It cannot be undone.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<?php
			/**
			 * Fires after the built-in settings fields.
			 *
			 * @since 1.0.0
			 */
			do_action( 'bafw_after_settings_fields' );
			?>

			<div class="field-group">
				<div class="field-submit-btn">
					<button class="button button-primary"><?php esc_html_e( 'Save changes', 'bidra-auctions-for-woocommerce' ); ?></button>
				</div>
			</div>

			<input type="hidden" name="action" value="bafw_update_settings" />
			<?php wp_nonce_field( 'bafw_update_settings' ); ?>
		</div>

		<div class="bafw-form__aside">
			<div class="bafw-sidebar">
				<div class="bafw-sidebar__header">
					<h2><?php esc_html_e( 'Shortcodes', 'bidra-auctions-for-woocommerce' ); ?></h2>
				</div>
				<div class="bafw-sidebar__body">
					<p><?php esc_html_e( 'Drop these into any page or post:', 'bidra-auctions-for-woocommerce' ); ?></p>
					<ul class="bafw-shortcode-list">
						<li><code>[bafw_auctions]</code></li>
						<li><code>[bafw_ending_soon_auctions]</code></li>
						<li><code>[bafw_future_auctions]</code></li>
						<li><code>[bafw_finished_auctions]</code></li>
						<li><code>[bafw_my_auctions]</code></li>
						<li><code>[bafw_watchlist]</code></li>
						<li><code>[bafw_recent_bids]</code></li>
						<li><code>[bafw_auction_status_filter]</code></li>
					</ul>
					<p><?php esc_html_e( 'Prefer blocks? Search for "auction" in the block inserter.', 'bidra-auctions-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="bafw-sidebar">
				<div class="bafw-sidebar__header">
					<h2><?php esc_html_e( 'Setup wizard', 'bidra-auctions-for-woocommerce' ); ?></h2>
				</div>
				<div class="bafw-sidebar__body">
					<p><?php esc_html_e( 'Create the auctions page, pick sensible defaults and add a sample auction.', 'bidra-auctions-for-woocommerce' ); ?></p>
					<p>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=bafw-setup' ) ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Run the setup wizard', 'bidra-auctions-for-woocommerce' ); ?>
						</a>
					</p>
				</div>
			</div>

			<div class="bafw-sidebar">
				<div class="bafw-sidebar__header">
					<h2><?php esc_html_e( 'Support', 'bidra-auctions-for-woocommerce' ); ?></h2>
				</div>
				<div class="bafw-sidebar__body">
					<p><?php esc_html_e( 'Need a hand setting up your first auction?', 'bidra-auctions-for-woocommerce' ); ?></p>
					<p>
						<a href="https://beautifulplugins.com/contact/" target="_blank" rel="noopener noreferrer" class="button button-secondary">
							<?php esc_html_e( 'Contact support', 'bidra-auctions-for-woocommerce' ); ?>
						</a>
					</p>
				</div>
			</div>

			<?php if ( ! defined( 'BAFW_PRO_VERSION' ) ) : ?>
				<div class="bafw-sidebar">
					<div class="bafw-sidebar__header">
						<h2><?php esc_html_e( 'Upgrade to Pro', 'bidra-auctions-for-woocommerce' ); ?></h2>
					</div>
					<div class="bafw-sidebar__body">
						<p><?php esc_html_e( 'Unlock the auction types and automation that serious sellers rely on:', 'bidra-auctions-for-woocommerce' ); ?></p>
						<ul class="bafw-feature-list">
							<li><?php esc_html_e( 'Proxy (automatic) bidding', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Sealed-bid auctions', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Anti-sniping auto-extend', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Automatic relisting', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Payment deadlines and second-chance offers', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Closing soon and payment reminder emails', 'bidra-auctions-for-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Auction reports and CSV export', 'bidra-auctions-for-woocommerce' ); ?></li>
						</ul>
						<p>
							<a href="https://beautifulplugins.com/plugins/bidra-auctions-for-woocommerce-pro/?utm_source=plugin&#038;utm_medium=settings&#038;utm_campaign=upgrade" target="_blank" rel="noopener noreferrer" class="button button-primary">
								<?php esc_html_e( 'Upgrade to Pro', 'bidra-auctions-for-woocommerce' ); ?>
							</a>
						</p>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</form>
</div>
