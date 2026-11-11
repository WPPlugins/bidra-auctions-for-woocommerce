<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Frontend\Frontend;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Registers the auction blocks and block patterns.
 *
 * Every block is rendered on the server with the same code as the shortcodes, so blocks,
 * shortcodes and template overrides always produce the same markup.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 */
class Blocks {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'init', array( $this, 'register_patterns' ) );
	}

	/**
	 * Get the block definitions.
	 *
	 * @since 1.3.0
	 * @return array[] Block settings keyed by block name.
	 */
	public static function get_blocks() {
		return array(
			'bafw/auction-grid'          => array(
				'title'       => __( 'Auction grid', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'A grid of live, ending soon, upcoming or finished auctions.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'status'   => array(
						'type'    => 'string',
						'default' => 'running',
						'enum'    => array( 'running', 'ending_soon', 'scheduled', 'finished' ),
					),
					'limit'    => array(
						'type'    => 'number',
						'default' => 8,
					),
					'columns'  => array(
						'type'    => 'number',
						'default' => 4,
					),
					'category' => array(
						'type'    => 'string',
						'default' => '',
					),
					'orderby'  => array(
						'type'    => 'string',
						'default' => 'date',
						'enum'    => array( 'date', 'end_date', 'start_date', 'price', 'title', 'rand' ),
					),
					'order'    => array(
						'type'    => 'string',
						'default' => 'DESC',
						'enum'    => array( 'ASC', 'DESC' ),
					),
				),
				'render'      => array( __CLASS__, 'render_auction_grid' ),
			),
			'bafw/auction-countdown'     => array(
				'title'       => __( 'Auction countdown', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'The countdown of one auction, or of the auction being viewed.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'auctionId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'render'      => array( __CLASS__, 'render_auction_countdown' ),
			),
			'bafw/auction-bid-form'      => array(
				'title'       => __( 'Auction bid form', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'Dates, countdown and bid form of one auction, or of the auction being viewed.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'auctionId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'render'      => array( __CLASS__, 'render_auction_bid_form' ),
			),
			'bafw/recent-bids'           => array(
				'title'       => __( 'Recent bids', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'A table of the latest bids placed across the store.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'limit' => array(
						'type'    => 'number',
						'default' => 10,
					),
				),
				'render'      => array( __CLASS__, 'render_recent_bids' ),
			),
			'bafw/my-auctions'           => array(
				'title'       => __( 'My auctions', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'The auctions the logged-in customer has bid on.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'limit'   => array(
						'type'    => 'number',
						'default' => 12,
					),
					'columns' => array(
						'type'    => 'number',
						'default' => 4,
					),
				),
				'render'      => array( __CLASS__, 'render_my_auctions' ),
			),
			'bafw/watchlist'             => array(
				'title'       => __( 'Auction watchlist', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'The auctions the logged-in customer is watching.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(
					'limit'   => array(
						'type'    => 'number',
						'default' => 12,
					),
					'columns' => array(
						'type'    => 'number',
						'default' => 4,
					),
				),
				'render'      => array( __CLASS__, 'render_watchlist' ),
			),
			'bafw/auction-status-filter' => array(
				'title'       => __( 'Auction status filter', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'Links that filter a product archive by auction status: live, upcoming or ended.', 'bidra-auctions-for-woocommerce' ),
				'attributes'  => array(),
				'render'      => array( __CLASS__, 'render_status_filter' ),
			),
		);
	}

	/**
	 * Register the blocks.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$asset_file = BAFW_ASSETS_PATH . 'js/blocks.asset.php';
		$asset      = is_readable( $asset_file ) ? require $asset_file : array();
		$asset      = wp_parse_args(
			is_array( $asset ) ? $asset : array(),
			array(
				'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
				'version'      => BAFW_VERSION,
			)
		);

		wp_register_script( 'bafw-blocks', BAFW_ASSETS_URL . 'js/blocks.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'bafw-blocks', 'bidra-auctions-for-woocommerce' );

		// The storefront styles also style the block previews in the editor.
		wp_register_style( 'bafw-frontend', BAFW_ASSETS_URL . 'css/frontend.css', array(), BAFW_VERSION );
		wp_style_add_data( 'bafw-frontend', 'rtl', 'replace' );

		foreach ( self::get_blocks() as $name => $block ) {
			register_block_type(
				$name,
				array(
					'api_version'           => 3,
					'title'                 => $block['title'],
					'description'           => $block['description'],
					'category'              => 'woocommerce',
					'icon'                  => 'hammer',
					'keywords'              => array( 'auction', 'bid', 'bidra' ),
					'attributes'            => $block['attributes'],
					'supports'              => array(
						'html'  => false,
						'align' => array( 'wide', 'full' ),
					),
					'editor_script_handles' => array( 'bafw-blocks' ),
					'style_handles'         => array( 'bafw-frontend' ),
					'render_callback'       => $block['render'],
				)
			);
		}
	}

	/**
	 * Wrap block output in the block wrapper element.
	 *
	 * @param string $content Block content.
	 * @param string $name    Short block name, used as a class.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	private static function wrap( $content, $name ) {
		if ( '' === trim( (string) $content ) ) {
			return '';
		}

		Frontend::enqueue_assets();

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes( array( 'class' => 'bafw-block bafw-block--' . $name ) ), $content );
	}

	/**
	 * Whether the block is being previewed in the editor.
	 *
	 * @since 1.3.0
	 * @return bool True for a block renderer (editor preview) request.
	 */
	private static function is_preview() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/**
	 * Get the auction a block is about.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return \BidraAuctionsForWooCommerce\Products\AuctionProduct|false Auction product object, or false.
	 */
	private static function get_block_auction( $attributes ) {
		$auction_id = isset( $attributes['auctionId'] ) ? absint( $attributes['auctionId'] ) : 0;

		if ( ! $auction_id ) {
			$auction_id = isset( $GLOBALS['product'] ) && is_object( $GLOBALS['product'] ) ? $GLOBALS['product']->get_id() : get_the_ID();
		}

		$auction = bafw_get_auction( $auction_id );

		return $auction && 'publish' === $auction->get_status() ? $auction : false;
	}

	/**
	 * Get the message shown in the editor when a block has no auction to show.
	 *
	 * @since 1.3.0
	 * @return string Notice markup, or an empty string on the storefront.
	 */
	private static function get_missing_auction_notice() {
		if ( ! self::is_preview() ) {
			return '';
		}

		return '<div class="woocommerce-info bafw-notice">' . esc_html__( 'Enter the ID of an auction product in the block settings, or use this block in the single product template to show the auction being viewed.', 'bidra-auctions-for-woocommerce' ) . '</div>';
	}

	/**
	 * Render the auction grid block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_auction_grid( $attributes ) {
		$atts = array(
			'limit'    => isset( $attributes['limit'] ) ? max( 1, absint( $attributes['limit'] ) ) : 8,
			'columns'  => isset( $attributes['columns'] ) ? max( 1, absint( $attributes['columns'] ) ) : 4,
			'category' => isset( $attributes['category'] ) ? sanitize_text_field( $attributes['category'] ) : '',
		);

		$status = isset( $attributes['status'] ) ? sanitize_key( $attributes['status'] ) : 'running';

		switch ( $status ) {
			case 'ending_soon':
				$content = Shortcodes::ending_soon_auctions( $atts );
				break;

			case 'scheduled':
				$content = Shortcodes::future_auctions( $atts );
				break;

			case 'finished':
				$content = Shortcodes::finished_auctions( $atts );
				break;

			default:
				$atts['status']  = 'running';
				$atts['orderby'] = isset( $attributes['orderby'] ) ? sanitize_key( $attributes['orderby'] ) : 'date';
				$atts['order']   = isset( $attributes['order'] ) && 'ASC' === strtoupper( $attributes['order'] ) ? 'ASC' : 'DESC';
				$content         = Shortcodes::auctions( $atts );
				break;
		}

		return self::wrap( $content, 'auction-grid' );
	}

	/**
	 * Render the auction countdown block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_auction_countdown( $attributes ) {
		$auction = self::get_block_auction( $attributes );

		if ( ! $auction ) {
			return self::wrap( self::get_missing_auction_notice(), 'auction-countdown' );
		}

		if ( $auction->is_closed() ) {
			return self::is_preview() ? self::wrap( '<div class="woocommerce-info bafw-notice">' . esc_html__( 'This auction has ended, so it has no countdown.', 'bidra-auctions-for-woocommerce' ) . '</div>', 'auction-countdown' ) : '';
		}

		return self::wrap( bafw_get_template_html( 'single-product/auction-countdown.php', array( 'auction' => $auction ) ), 'auction-countdown' );
	}

	/**
	 * Render the auction bid form block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_auction_bid_form( $attributes ) {
		$auction = self::get_block_auction( $attributes );

		if ( ! $auction ) {
			return self::wrap( self::get_missing_auction_notice(), 'auction-bid-form' );
		}

		return self::wrap( Frontend::get_auction_box_html( $auction ), 'auction-bid-form' );
	}

	/**
	 * Render the recent bids block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_recent_bids( $attributes ) {
		return self::wrap( Shortcodes::recent_bids( array( 'limit' => isset( $attributes['limit'] ) ? max( 1, absint( $attributes['limit'] ) ) : 10 ) ), 'recent-bids' );
	}

	/**
	 * Render the my auctions block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_my_auctions( $attributes ) {
		return self::wrap( Shortcodes::my_auctions( self::get_grid_atts( $attributes ) ), 'my-auctions' );
	}

	/**
	 * Render the watchlist block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_watchlist( $attributes ) {
		if ( ! bafw_is_watchlist_enabled() ) {
			return self::is_preview() ? self::wrap( '<div class="woocommerce-info bafw-notice">' . esc_html__( 'The watchlist is switched off in WooCommerce → Auctions → Settings.', 'bidra-auctions-for-woocommerce' ) . '</div>', 'watchlist' ) : '';
		}

		return self::wrap( Shortcodes::watchlist( self::get_grid_atts( $attributes ) ), 'watchlist' );
	}

	/**
	 * Render the auction status filter block.
	 *
	 * @since 1.3.0
	 * @return string Block markup.
	 */
	public static function render_status_filter() {
		return self::wrap( Shortcodes::status_filter( array() ), 'auction-status-filter' );
	}

	/**
	 * Read the limit and columns of a grid block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @since 1.3.0
	 * @return array Shortcode attributes.
	 */
	private static function get_grid_atts( $attributes ) {
		return array(
			'limit'   => isset( $attributes['limit'] ) ? max( 1, absint( $attributes['limit'] ) ) : 12,
			'columns' => isset( $attributes['columns'] ) ? max( 1, absint( $attributes['columns'] ) ) : 4,
		);
	}

	/**
	 * Register the block patterns.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register_patterns() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}

		register_block_pattern_category( 'bafw', array( 'label' => __( 'Auctions', 'bidra-auctions-for-woocommerce' ) ) );

		$heading = static function ( $text, $level = 2 ) {
			return sprintf( '<!-- wp:heading {"level":%1$d} --><h%1$d class="wp-block-heading">%2$s</h%1$d><!-- /wp:heading -->', $level, esc_html( $text ) );
		};

		register_block_pattern(
			'bafw/auction-landing-page',
			array(
				'title'       => __( 'Auction landing page', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'Auctions ending soon, live auctions and upcoming auctions on one page.', 'bidra-auctions-for-woocommerce' ),
				'categories'  => array( 'bafw', 'woo-commerce' ),
				'keywords'    => array( 'auction', 'bid' ),
				'content'     => '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">'
					. $heading( __( 'Ending soon', 'bidra-auctions-for-woocommerce' ) )
					. '<!-- wp:paragraph --><p>' . esc_html__( 'Last chance to bid — these auctions close first.', 'bidra-auctions-for-woocommerce' ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:bafw/auction-grid {"status":"ending_soon","limit":4,"columns":4} /-->'
					. $heading( __( 'Live auctions', 'bidra-auctions-for-woocommerce' ) )
					. '<!-- wp:bafw/auction-grid {"status":"running","limit":8,"columns":4} /-->'
					. $heading( __( 'Upcoming auctions', 'bidra-auctions-for-woocommerce' ) )
					. '<!-- wp:bafw/auction-grid {"status":"scheduled","limit":4,"columns":4} /-->'
					. '</div><!-- /wp:group -->',
			)
		);

		register_block_pattern(
			'bafw/ending-soon-strip',
			array(
				'title'       => __( 'Ending soon strip', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'A single row of the auctions that close first.', 'bidra-auctions-for-woocommerce' ),
				'categories'  => array( 'bafw', 'woo-commerce' ),
				'keywords'    => array( 'auction', 'bid' ),
				'content'     => '<!-- wp:group {"align":"wide","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide">'
					. $heading( __( 'Ending soon', 'bidra-auctions-for-woocommerce' ), 3 )
					. '<!-- wp:bafw/auction-grid {"status":"ending_soon","limit":4,"columns":4} /-->'
					. '</div><!-- /wp:group -->',
			)
		);

		register_block_pattern(
			'bafw/upcoming-auctions',
			array(
				'title'       => __( 'Upcoming auctions', 'bidra-auctions-for-woocommerce' ),
				'description' => __( 'Auctions that have not started yet, soonest first.', 'bidra-auctions-for-woocommerce' ),
				'categories'  => array( 'bafw', 'woo-commerce' ),
				'keywords'    => array( 'auction', 'bid' ),
				'content'     => '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">'
					. $heading( __( 'Upcoming auctions', 'bidra-auctions-for-woocommerce' ) )
					. '<!-- wp:paragraph --><p>' . esc_html__( 'Add these to your watchlist so you do not miss the start.', 'bidra-auctions-for-woocommerce' ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:bafw/auction-grid {"status":"scheduled","limit":8,"columns":4} /-->'
					. '</div><!-- /wp:group -->',
			)
		);
	}
}
