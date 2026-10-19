<?php

namespace BidraAuctionsForWooCommerce\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Handles the plugin admin notices, including promotional notices, offers,
 * important announcements and other admin notifications.
 *
 * Notices are shown on every admin screen (no screen limitation) to users who
 * can manage options, and never on the frontend. They don't depend on WooCommerce.
 *
 * Notice array structure:
 * - id (required)          : Unique identifier for the notice.
 * - type (optional)        : Notice type (promotional, info, warning, error).
 * - title (optional)       : Notice title/headline.
 * - description (optional) : Notice description/message.
 * - button_text (optional) : Primary button text.
 * - button_url (optional)  : Primary button URL.
 * - start_date (optional)  : Start date in Y-m-d format (site timezone).
 * - end_date (optional)    : End date in Y-m-d format (site timezone).
 * - remind_days (optional) : Days to remind later (default: 2).
 * - hide_if_pro (optional) : Hide the notice when Bidra Auctions Pro is active (default: false).
 *
 * @since 1.0.3
 * @package BidraAuctionsForWooCommerce\Admin
 */
class Notices {

	/**
	 * Notice option name prefix.
	 *
	 * @var string
	 */
	const OPTION_PREFIX = 'bafw_notice_';

	/**
	 * Constructor.
	 *
	 * @since 1.0.3
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'display_notices' ) );
		add_action( 'admin_init', array( $this, 'maybe_cleanup_notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_ajax_bafw_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
		add_action( 'wp_ajax_bafw_remind_later_notice', array( $this, 'ajax_remind_later_notice' ) );
	}

	/**
	 * Get all available notices.
	 *
	 * Add promotional notices and offers here, for example:
	 *
	 *     array(
	 *         'id'          => 'black_friday_sale_2026',
	 *         'type'        => 'promotional',
	 *         'title'       => __( 'Black Friday Sale', 'bidra-auctions-for-woocommerce' ),
	 *         'description' => __( 'Get Bidra Auctions Pro at a discount.', 'bidra-auctions-for-woocommerce' ),
	 *         'button_text' => __( 'Claim the offer', 'bidra-auctions-for-woocommerce' ),
	 *         'button_url'  => 'https://beautifulplugins.com/plugins/bidra-auctions-for-woocommerce-pro/',
	 *         'start_date'  => '2026-11-20',
	 *         'end_date'    => '2026-12-03',
	 *         'remind_days' => 2,
	 *         'hide_if_pro' => true,
	 *     ),
	 *
	 * @since 1.0.3
	 * @return array Array of notices.
	 */
	public function get_notices() {
		$notices = array(
			array(
				'id'          => 'halloween_sale_2026',
				'type'        => 'promotional',
				'title'       => __( '🎃 Halloween Sale - Flat 60% OFF Bidra Auctions Pro!', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'Get 60% off <strong>Bidra Auctions Pro</strong> with code "<strong>SPOOKY60</strong>". Unlock proxy bidding, sealed-bid auctions, anti-sniping, automatic relisting, payment deadlines, auction reports and more. Hurry, the offer ends on Halloween!', 'bidra-auctions-for-woocommerce' ),
				'button_text' => __( 'Claim Flat 60% Off Now', 'bidra-auctions-for-woocommerce' ),
				'button_url'  => 'https://beautifulplugins.com/plugins/bidra-auctions-for-woocommerce-pro/?utm_source=plugin&utm_medium=notice&utm_campaign=halloween-sale&discount=SPOOKY60',
				'start_date'  => '2026-10-17',
				'end_date'    => '2026-10-31',
				'remind_days' => 2,
				'hide_if_pro' => true,
			),
		);

		/**
		 * Filters the available admin notices.
		 *
		 * @since 1.0.3
		 * @param array $notices Available notices.
		 */
		$notices = apply_filters( 'bafw_admin_notices', $notices );

		// Drop malformed notices so the rest of the class can rely on an ID.
		return array_values(
			array_filter(
				(array) $notices,
				function ( $notice ) {
					return is_array( $notice ) && ! empty( $notice['id'] );
				}
			)
		);
	}

	/**
	 * Get a single notice by its ID.
	 *
	 * @param string $notice_id Notice ID.
	 *
	 * @since 1.0.3
	 * @return array|null Notice data, or null when the notice does not exist.
	 */
	public function get_notice( $notice_id ) {
		foreach ( $this->get_notices() as $notice ) {
			if ( (string) $notice['id'] === $notice_id ) {
				return $notice;
			}
		}

		return null;
	}

	/**
	 * Check if a notice should be displayed.
	 *
	 * @param array $notice Notice data.
	 *
	 * @since 1.0.3
	 * @return bool
	 */
	public function should_display_notice( $notice ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		// Pro promotions are pointless once Pro is installed.
		if ( ! empty( $notice['hide_if_pro'] ) && $this->is_pro_active() ) {
			return false;
		}

		// Dismissed permanently.
		if ( get_option( self::OPTION_PREFIX . $notice['id'] . '_dismissed', false ) ) {
			return false;
		}

		// Snoozed with "Remind me later".
		$reminded_until = (int) get_option( self::OPTION_PREFIX . $notice['id'] . '_reminded_until', 0 );
		if ( $reminded_until && time() < $reminded_until ) {
			return false;
		}

		// Outside the date range.
		if ( ! empty( $notice['start_date'] ) && time() < $this->date_to_timestamp( $notice['start_date'] . ' 00:00:00' ) ) {
			return false;
		}

		if ( ! empty( $notice['end_date'] ) && time() > $this->date_to_timestamp( $notice['end_date'] . ' 23:59:59' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Get the notices that should be displayed to the current user.
	 *
	 * @since 1.0.3
	 * @return array Array of notices.
	 */
	public function get_displayable_notices() {
		return array_filter( $this->get_notices(), array( $this, 'should_display_notice' ) );
	}

	/**
	 * Display the admin notices.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function display_notices() {
		foreach ( $this->get_displayable_notices() as $notice ) {
			$this->render_notice( $notice );
		}
	}

	/**
	 * Render a notice.
	 *
	 * @param array $notice Notice data.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function render_notice( $notice ) {
		$notice_id   = (string) $notice['id'];
		$notice_type = ! empty( $notice['type'] ) ? sanitize_html_class( $notice['type'] ) : 'info';
		$title       = isset( $notice['title'] ) ? $notice['title'] : '';
		$description = isset( $notice['description'] ) ? $notice['description'] : '';
		$button_text = ! empty( $notice['button_text'] ) ? $notice['button_text'] : __( 'Learn More', 'bidra-auctions-for-woocommerce' );
		$button_url  = isset( $notice['button_url'] ) ? $notice['button_url'] : '';
		?>
		<div class="notice notice-info is-dismissible bafw-admin-notice bafw-notice-<?php echo esc_attr( $notice_type ); ?>" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
			<div class="bafw-notice-content">
				<?php if ( ! empty( $title ) ) : ?>
					<h3 class="bafw-notice-title"><?php echo wp_kses_post( $title ); ?></h3>
				<?php endif; ?>

				<?php if ( ! empty( $description ) ) : ?>
					<p class="bafw-notice-description"><?php echo wp_kses_post( $description ); ?></p>
				<?php endif; ?>

				<div class="bafw-notice-actions">
					<?php if ( ! empty( $button_url ) ) : ?>
						<a href="<?php echo esc_url( $button_url ); ?>" class="button button-primary bafw-notice-button" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $button_text ); ?>
						</a>
					<?php endif; ?>

					<button type="button" class="button bafw-notice-remind-later" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
						<?php esc_html_e( 'Remind Me Later', 'bidra-auctions-for-woocommerce' ); ?>
					</button>

					<button type="button" class="button bafw-notice-dismiss" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
						<?php esc_html_e( 'Dismiss (Never Show Again)', 'bidra-auctions-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Remove the stored state of notices that no longer exist.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function maybe_cleanup_notices() {
		if ( false !== get_transient( 'bafw_notices_last_cleanup' ) ) {
			return;
		}

		$active_notice_ids = array_map( 'strval', wp_list_pluck( $this->get_notices(), 'id' ) );

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$options = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::OPTION_PREFIX ) . '%'
			)
		);

		foreach ( (array) $options as $option_name ) {
			$notice_id = substr( $option_name, strlen( self::OPTION_PREFIX ) );
			$notice_id = preg_replace( '/_(dismissed|reminded_until)$/', '', $notice_id );

			if ( ! in_array( $notice_id, $active_notice_ids, true ) ) {
				delete_option( $option_name );
			}
		}

		/**
		 * Filters how often the stale notice state is cleaned up.
		 *
		 * @since 1.0.3
		 * @param int $interval Interval in seconds.
		 */
		$interval = (int) apply_filters( 'bafw_notices_cleanup_interval', 30 * DAY_IN_SECONDS );
		set_transient( 'bafw_notices_last_cleanup', time(), $interval );
	}

	/**
	 * Enqueue the notice assets on every admin screen that shows a notice.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function enqueue_scripts() {
		if ( empty( $this->get_displayable_notices() ) ) {
			return;
		}

		wp_enqueue_script( 'bafw-notices', BAFW_ASSETS_URL . 'js/notices.js', array( 'jquery' ), BAFW_VERSION, true );

		wp_localize_script(
			'bafw-notices',
			'bafwNotices',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'bafw_notices_nonce' ),
				'error'   => __( 'Something went wrong. Please try again.', 'bidra-auctions-for-woocommerce' ),
			)
		);

		wp_add_inline_style( 'common', $this->get_notice_styles() );
	}

	/**
	 * Get the notice styles.
	 *
	 * @since 1.0.3
	 * @return string
	 */
	public function get_notice_styles() {
		return '
			.bafw-admin-notice {
				border-left-color: #7f54b3;
				padding-top: 0.8rem !important;
				padding-bottom: 0.8rem !important;
			}
			.bafw-admin-notice .bafw-notice-title {
				margin: 0 0 10px 0;
			}
			.bafw-admin-notice .bafw-notice-description {
				margin: 0 0 15px 0;
			}
			.bafw-admin-notice .bafw-notice-actions {
				display: flex;
				gap: 10px;
				flex-wrap: wrap;
			}
			.bafw-notice-promotional {
				border-left-color: #d63638;
			}
			.bafw-notice-promotional .bafw-notice-title {
				color: #d63638;
			}
			.bafw-notice-warning {
				border-left-color: #dba617;
			}
			.bafw-notice-error {
				border-left-color: #d63638;
			}
		';
	}

	/**
	 * AJAX handler for dismissing a notice permanently.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function ajax_dismiss_notice() {
		$notice = $this->get_requested_notice();

		update_option( self::OPTION_PREFIX . $notice['id'] . '_dismissed', 'yes', false );
		delete_option( self::OPTION_PREFIX . $notice['id'] . '_reminded_until' );

		wp_send_json_success( array( 'message' => __( 'Notice dismissed successfully.', 'bidra-auctions-for-woocommerce' ) ) );
	}

	/**
	 * AJAX handler for "Remind me later".
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public function ajax_remind_later_notice() {
		$notice = $this->get_requested_notice();

		$remind_days  = isset( $notice['remind_days'] ) ? absint( $notice['remind_days'] ) : 2;
		$remind_until = time() + ( max( 1, $remind_days ) * DAY_IN_SECONDS );

		update_option( self::OPTION_PREFIX . $notice['id'] . '_reminded_until', $remind_until, false );

		wp_send_json_success( array( 'message' => __( 'You will be reminded later.', 'bidra-auctions-for-woocommerce' ) ) );
	}

	/**
	 * Verify an AJAX notice request and return the notice it targets.
	 *
	 * Only registered notices are accepted, so a request can never write an
	 * arbitrary option name.
	 *
	 * @since 1.0.3
	 * @return array Notice data. Sends a JSON error and exits on failure.
	 */
	protected function get_requested_notice() {
		check_ajax_referer( 'bafw_notices_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'bidra-auctions-for-woocommerce' ) ), 403 );
		}

		$notice_id = isset( $_POST['notice_id'] ) ? sanitize_text_field( wp_unslash( $_POST['notice_id'] ) ) : '';
		$notice    = '' !== $notice_id ? $this->get_notice( $notice_id ) : null;

		if ( ! $notice ) {
			wp_send_json_error( array( 'message' => __( 'Invalid notice ID.', 'bidra-auctions-for-woocommerce' ) ), 400 );
		}

		return $notice;
	}

	/**
	 * Check whether Bidra Auctions Pro is active.
	 *
	 * @since 1.0.4
	 * @return bool
	 */
	protected function is_pro_active() {
		return defined( 'BAFW_PRO_VERSION' );
	}

	/**
	 * Convert a Y-m-d H:i:s date in the site timezone to a timestamp.
	 *
	 * @param string $date Date string.
	 *
	 * @since 1.0.3
	 * @return int Timestamp, or 0 when the date is invalid.
	 */
	protected function date_to_timestamp( $date ) {
		$datetime = date_create_immutable_from_format( 'Y-m-d H:i:s', $date, wp_timezone() );

		return $datetime ? $datetime->getTimestamp() : 0;
	}
}
