<?php

namespace BidraAuctionsForWooCommerce\Admin;

use BidraAuctionsForWooCommerce\ProductType;
use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The Auction tab inside the WooCommerce Product Data metabox.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class ProductData {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}

	/**
	 * Add the auction tab to the product data metabox.
	 *
	 * @param array $tabs Existing product data tabs.
	 *
	 * @since 1.0.0
	 * @return array Product data tabs including the auction tab.
	 */
	public function add_tab( $tabs ) {
		$tabs['bafw_auction'] = array(
			'label'    => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
			'target'   => 'bafw_auction_data',
			'class'    => array( 'show_if_auction' ),
			'priority' => 15,
		);

		return $tabs;
	}

	/**
	 * Render the auction panel.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_panel() {
		global $post;

		$auction    = bafw_get_auction( $post->ID );
		$start_date = $auction ? $auction->get_start_date() : '';
		$end_date   = $auction ? $auction->get_end_date() : '';
		?>
		<div id="bafw_auction_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php
				woocommerce_wp_select(
					array(
						'id'          => '_bafw_item_condition',
						'value'       => $auction ? $auction->get_item_condition() : '',
						'label'       => __( 'Item condition', 'bidra-auctions-for-woocommerce' ),
						'options'     => bafw_get_item_conditions(),
						'desc_tip'    => true,
						'description' => __( 'Shown to bidders on the auction page.', 'bidra-auctions-for-woocommerce' ),
					)
				);
				?>
			</div>

			<div class="options_group">
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_bafw_start_price',
						'value'             => $auction ? wc_format_localized_price( $auction->get_start_price() ) : '',
						'class'             => 'wc_input_price short',
						'label'             => __( 'Start price', 'bidra-auctions-for-woocommerce' ) . ' (' . bafw_get_currency_symbol( bafw_get_base_currency() ) . ')',
						'data_type'         => 'price',
						'desc_tip'          => true,
						'description'       => __( 'The lowest amount the first bid may be.', 'bidra-auctions-for-woocommerce' ),
						'custom_attributes' => array(
							'step' => 'any',
							'min'  => '0',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_bafw_bid_increment',
						'value'             => $auction ? wc_format_localized_price( $auction->get_bid_increment() ) : '',
						'class'             => 'wc_input_price short',
						'label'             => __( 'Bid increment', 'bidra-auctions-for-woocommerce' ) . ' (' . bafw_get_currency_symbol( bafw_get_base_currency() ) . ')',
						'data_type'         => 'price',
						'desc_tip'          => true,
						'description'       => __( 'The minimum amount each new bid must add to the current bid. Defaults to 1 when empty.', 'bidra-auctions-for-woocommerce' ),
						'custom_attributes' => array(
							'step' => 'any',
							'min'  => '0',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_bafw_reserve_price',
						'value'             => $auction && $auction->has_reserve() ? wc_format_localized_price( $auction->get_reserve_price() ) : '',
						'class'             => 'wc_input_price short',
						'label'             => __( 'Reserve price', 'bidra-auctions-for-woocommerce' ) . ' (' . bafw_get_currency_symbol( bafw_get_base_currency() ) . ')',
						'data_type'         => 'price',
						'desc_tip'          => true,
						'description'       => __( 'The lowest price you are willing to accept. Bidders are told whether the reserve has been met, but never the amount. An auction that ends below its reserve does not sell. Leave empty for no reserve.', 'bidra-auctions-for-woocommerce' ),
						'custom_attributes' => array(
							'step' => 'any',
							'min'  => '0',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_bafw_buy_now_price',
						'value'             => $auction && $auction->has_buy_now() ? wc_format_localized_price( $auction->get_buy_now_price() ) : '',
						'class'             => 'wc_input_price short',
						'label'             => __( 'Buy It Now price', 'bidra-auctions-for-woocommerce' ) . ' (' . bafw_get_currency_symbol( bafw_get_base_currency() ) . ')',
						'data_type'         => 'price',
						'desc_tip'          => true,
						'description'       => __( 'Let buyers skip the auction and purchase immediately at this price. Leave empty to disable Buy It Now.', 'bidra-auctions-for-woocommerce' ),
						'custom_attributes' => array(
							'step' => 'any',
							'min'  => '0',
						),
					)
				);
				?>
			</div>

			<div class="options_group">
				<p class="form-field _bafw_start_date_field">
					<label for="_bafw_start_date"><?php esc_html_e( 'Auction starts', 'bidra-auctions-for-woocommerce' ); ?></label>
					<input
						type="datetime-local"
						class="short"
						name="_bafw_start_date"
						id="_bafw_start_date"
						value="<?php echo esc_attr( self::to_input_value( $start_date ) ); ?>"
					/>
					<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo wc_help_tip( __( 'When bidding opens. Leave empty to start immediately.', 'bidra-auctions-for-woocommerce' ) ); ?>
				</p>
				<p class="form-field _bafw_end_date_field">
					<label for="_bafw_end_date"><?php esc_html_e( 'Auction ends', 'bidra-auctions-for-woocommerce' ); ?></label>
					<input
						type="datetime-local"
						class="short"
						name="_bafw_end_date"
						id="_bafw_end_date"
						value="<?php echo esc_attr( self::to_input_value( $end_date ) ); ?>"
					/>
					<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo wc_help_tip( __( 'When bidding closes and the highest bidder wins.', 'bidra-auctions-for-woocommerce' ) ); ?>
				</p>
				<p class="form-field">
					<span class="description">
						<?php
						printf(
							/* translators: %s: the WordPress timezone string. */
							esc_html__( 'Dates use the site timezone (%s).', 'bidra-auctions-for-woocommerce' ),
							esc_html( wp_timezone_string() )
						);
						?>
					</span>
				</p>
			</div>

			<?php if ( $auction && $auction->get_bid_count() > 0 ) : ?>
				<div class="options_group bafw-auction-summary">
					<p class="form-field">
						<label><?php esc_html_e( 'Current bid', 'bidra-auctions-for-woocommerce' ); ?></label>
						<span class="bafw-auction-summary__value">
							<?php echo wp_kses_post( bafw_price( $auction->get_current_bid(), array( 'convert' => false ) ) ); ?>
							<?php if ( $auction->get_current_bidder() ) : ?>
								<?php
								printf(
									/* translators: %s: bidder display name. */
									esc_html__( 'by %s', 'bidra-auctions-for-woocommerce' ),
									esc_html( bafw_get_bidder_name( $auction->get_current_bidder() ) )
								);
								?>
							<?php endif; ?>
						</span>
					</p>
					<p class="form-field">
						<label><?php esc_html_e( 'Total bids', 'bidra-auctions-for-woocommerce' ); ?></label>
						<span class="bafw-auction-summary__value">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=bids&auction_id=' . $auction->get_id() ) ); ?>">
								<?php echo esc_html( number_format_i18n( $auction->get_bid_count() ) ); ?>
							</a>
						</span>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $auction && 'auto-draft' !== $auction->get_status() && ( ! $auction->is_closed() || $auction->is_failed() ) ) : ?>
				<div class="options_group bafw-auction-close">
					<p class="form-field">
						<label><?php esc_html_e( 'Close auction', 'bidra-auctions-for-woocommerce' ); ?></label>
						<?php if ( ! $auction->is_closed() ) : ?>
							<a class="button" href="<?php echo esc_url( Actions::get_close_auction_url( $auction, 'end' ) ); ?>">
								<?php esc_html_e( 'End auction now', 'bidra-auctions-for-woocommerce' ); ?>
							</a>
						<?php endif; ?>
						<a class="button" href="<?php echo esc_url( Actions::get_close_auction_url( $auction, 'sold' ) ); ?>">
							<?php esc_html_e( 'Mark as sold', 'bidra-auctions-for-woocommerce' ); ?>
						</a>
						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo wc_help_tip( __( 'End auction now closes bidding immediately and the highest bidder wins if the reserve is met. Mark as sold closes the auction as sold outside the store and takes it out of stock. Unsaved changes on this page are discarded.', 'bidra-auctions-for-woocommerce' ) ); ?>
					</p>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Fires at the end of the auction product data panel.
			 *
			 * @since 1.0.0
			 * @param AuctionProduct|false $auction Auction product object, or false for a new product.
			 */
			do_action( 'bafw_product_data_panel', $auction );
			?>

			<?php wp_nonce_field( 'bafw_save_auction_data', 'bafw_auction_nonce' ); ?>
		</div>
		<?php
	}

	/**
	 * Save the auction fields.
	 *
	 * @param \WC_Product $product Product object being saved.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function save( $product ) {
		if ( ! $product instanceof AuctionProduct ) {
			return;
		}

		if ( ! isset( $_POST['bafw_auction_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bafw_auction_nonce'] ) ), 'bafw_save_auction_data' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		$start_date = isset( $_POST['_bafw_start_date'] ) ? self::to_stored_value( sanitize_text_field( wp_unslash( $_POST['_bafw_start_date'] ) ) ) : '';
		$end_date   = isset( $_POST['_bafw_end_date'] ) ? self::to_stored_value( sanitize_text_field( wp_unslash( $_POST['_bafw_end_date'] ) ) ) : '';

		$start_price   = isset( $_POST['_bafw_start_price'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_bafw_start_price'] ) ) ) : '';
		$bid_increment = isset( $_POST['_bafw_bid_increment'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_bafw_bid_increment'] ) ) ) : '';
		$reserve_price = isset( $_POST['_bafw_reserve_price'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_bafw_reserve_price'] ) ) ) : '';
		$buy_now_price = isset( $_POST['_bafw_buy_now_price'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_bafw_buy_now_price'] ) ) ) : '';
		$condition     = isset( $_POST['_bafw_item_condition'] ) ? sanitize_key( wp_unslash( $_POST['_bafw_item_condition'] ) ) : '';

		$errors = self::validate( $start_date, $end_date, $start_price, $reserve_price, $buy_now_price );

		if ( ! empty( $errors ) ) {
			foreach ( $errors as $error ) {
				bidra_auctions_for_woocommerce()->flash_notice( $error, 'error' );
			}

			return;
		}

		$product->set_auction_type( 'normal' );
		$product->set_item_condition( $condition );
		$product->set_start_price( max( 0, (float) $start_price ) );
		$product->set_bid_increment( max( 0, (float) $bid_increment ) );
		$product->set_reserve_price( max( 0, (float) $reserve_price ) );
		$product->set_buy_now_price( max( 0, (float) $buy_now_price ) );
		// The date field has minute precision, so compare the stored end date the same way.
		$end_date_changed = substr( $end_date, 0, 16 ) !== substr( $product->get_end_date(), 0, 16 );

		$product->set_start_date( $start_date );
		$product->set_end_date( $end_date );
		$product->set_started( ! $start_date || bafw_local_to_timestamp( $start_date ) <= time() );

		// A closed auction is only reopened when its end date is moved into the future;
		// auctions sold with Buy It Now can still have a future end date.
		$reopen = ! $product->is_closed() || $end_date_changed;

		// A reopened auction should accept bids again.
		if ( $reopen && $end_date && bafw_local_to_timestamp( $end_date ) > time() ) {
			if ( $product->is_closed() ) {
				$product->set_auction_order_id( 0 );
				$product->set_sold_offline( false );
				$product->set_stock_status( 'instock' );
			}

			// A running auction cannot have been paid for yet.
			$product->set_paid( false );
			$product->set_closed( false );
			$product->set_fail_reason( '' );
			$product->set_winner_id( 0 );
		}

		$product->set_manage_stock( false );
		$product->set_sold_individually( true );
		$product->sync_price();

		// The visibility terms depend on the values above, so sync once they are stored.
		add_action(
			'woocommerce_update_product',
			function ( $product_id ) use ( $product ) {
				if ( absint( $product_id ) === $product->get_id() ) {
					ProductType::sync_visibility( bafw_get_auction( $product_id ) );
				}
			},
			20
		);
	}

	/**
	 * Validate the submitted auction fields.
	 *
	 * @param string $start_date    Start date in `Y-m-d H:i:s` format.
	 * @param string $end_date      End date in `Y-m-d H:i:s` format.
	 * @param string $start_price   Start price.
	 * @param string $reserve_price Reserve price.
	 * @param string $buy_now_price Buy It Now price.
	 *
	 * @since 1.0.0
	 * @return string[] Array of error messages. Empty when everything is valid.
	 */
	private static function validate( $start_date, $end_date, $start_price, $reserve_price, $buy_now_price ) {
		$errors = array();

		if ( ! $end_date ) {
			$errors[] = __( 'Auction: please set the date and time the auction should end.', 'bidra-auctions-for-woocommerce' );
		}

		if ( $start_date && $end_date && bafw_local_to_timestamp( $end_date ) <= bafw_local_to_timestamp( $start_date ) ) {
			$errors[] = __( 'Auction: the end date must be later than the start date.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $start_price && (float) $start_price < 0 ) {
			$errors[] = __( 'Auction: the start price cannot be negative.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $reserve_price && (float) $reserve_price > 0 && (float) $reserve_price < (float) $start_price ) {
			$errors[] = __( 'Auction: the reserve price cannot be lower than the start price.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $buy_now_price && (float) $buy_now_price > 0 && (float) $buy_now_price < (float) $start_price ) {
			$errors[] = __( 'Auction: the Buy It Now price cannot be lower than the start price.', 'bidra-auctions-for-woocommerce' );
		}

		return $errors;
	}

	/**
	 * Convert a stored date into the value a `datetime-local` input expects.
	 *
	 * @param string $date Date in `Y-m-d H:i:s` format.
	 *
	 * @since 1.0.0
	 * @return string Date in `Y-m-d\TH:i` format, or an empty string.
	 */
	private static function to_input_value( $date ) {
		if ( empty( $date ) ) {
			return '';
		}

		return str_replace( ' ', 'T', substr( $date, 0, 16 ) );
	}

	/**
	 * Convert a `datetime-local` value into the stored format.
	 *
	 * @param string $value Date in `Y-m-d\TH:i` format.
	 *
	 * @since 1.0.0
	 * @return string Date in `Y-m-d H:i:s` format, or an empty string.
	 */
	private static function to_stored_value( $value ) {
		$value = trim( $value );

		if ( empty( $value ) ) {
			return '';
		}

		$value = str_replace( 'T', ' ', $value );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $value ) ) {
			return '';
		}

		return substr( $value, 0, 16 ) . ':00';
	}
}
