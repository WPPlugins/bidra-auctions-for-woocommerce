<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The main plugin class.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Plugin {

	/**
	 * The minimum WooCommerce version the plugin supports.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	const MIN_WC_VERSION = '7.0';

	/**
	 * Plugin file path.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	protected $version = '1.0.0';

	/**
	 * The single instance of the class.
	 *
	 * @var self
	 * @since 1.0.0
	 */
	public static $instance;

	/**
	 * Gets the single instance of the class.
	 * This method is used to create a new instance of the class.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 * @return static
	 */
	final public static function create( $file, $version = '1.0.0' ) {
		if ( null === self::$instance ) {
			self::$instance = new static( $file, $version );
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 */
	protected function __construct( $file, $version ) {
		$this->file    = $file;
		$this->version = $version;
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function define_constants() {
		// Define the plugin version.
		if ( ! defined( 'BAFW_VERSION' ) ) {
			define( 'BAFW_VERSION', $this->version );
		}

		// Define the plugin file.
		if ( ! defined( 'BAFW_FILE' ) ) {
			define( 'BAFW_FILE', $this->file );
		}

		// Define the plugin path.
		if ( ! defined( 'BAFW_PATH' ) ) {
			define( 'BAFW_PATH', plugin_dir_path( BAFW_FILE ) );
		}

		// Define the plugin URL.
		if ( ! defined( 'BAFW_URL' ) ) {
			define( 'BAFW_URL', plugin_dir_url( BAFW_FILE ) );
		}

		// Define the plugin assets path.
		if ( ! defined( 'BAFW_ASSETS_PATH' ) ) {
			define( 'BAFW_ASSETS_PATH', BAFW_PATH . 'assets/' );
		}

		// Define the plugin assets URL.
		if ( ! defined( 'BAFW_ASSETS_URL' ) ) {
			define( 'BAFW_ASSETS_URL', BAFW_URL . 'assets/' );
		}
	}

	/**
	 * Include the required files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function includes() {
		require_once BAFW_PATH . 'includes/functions.php';
	}

	/**
	 * Initialize the plugin hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function init_hooks() {
		register_activation_hook( BAFW_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( BAFW_FILE, array( $this, 'deactivate' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BAFW_FILE ), array( $this, 'plugin_action_links' ) );
		add_action( 'before_woocommerce_init', array( $this, 'on_before_woocommerce_init' ) );
		add_action( 'admin_notices', array( $this, 'display_flash_notices' ), 12 );
		add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
		add_action( 'woocommerce_init', array( $this, 'init' ) );

		// Admin notices don't depend on WooCommerce, so load them outside of init().
		if ( is_admin() ) {
			new Admin\Notices();
		}
	}

	/**
	 * Activate the plugin.
	 * This method is called when the plugin is activated.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function activate() {
		// The installer itself runs on the next `init`, once WooCommerce has registered
		// the taxonomies the auction terms depend on.
		delete_option( 'bafw_version' );

		// Register the My Account endpoint before the rules are rebuilt.
		add_rewrite_endpoint( Frontend\MyAccount::ENDPOINT, EP_ROOT | EP_PAGES );

		// Flush rewrite rules on activation.
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation
	 * This method is called when the plugin is deactivated.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function deactivate() {
		Scheduler::unschedule_event(); // Stop the auction checker.
		flush_rewrite_rules(); // Flush rewrite rules.
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links Plugin action links.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$action_links = array(
			'settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=bafw&tab=settings' ) ) . '">' . esc_html__( 'Settings', 'bidra-auctions-for-woocommerce' ) . '</a>',
		);

		$links = array_merge( $action_links, $links );

		return $links;
	}

	/**
	 * Run on before WooCommerce init.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function on_before_woocommerce_init() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->file, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $this->file, true );
		}
	}

	/**
	 * Check whether a supported version of WooCommerce is active.
	 *
	 * @since 1.0.0
	 * @return bool True when WooCommerce is active and new enough.
	 */
	public function has_supported_woocommerce() {
		return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, self::MIN_WC_VERSION, '>=' );
	}

	/**
	 * Warn the store owner when WooCommerce is missing or too old.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function dependency_notice() {
		if ( $this->has_supported_woocommerce() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		printf(
			/* translators: 1: plugin name, 2: minimum WooCommerce version. */
			esc_html__( '%1$s requires WooCommerce %2$s or newer to be installed and active.', 'bidra-auctions-for-woocommerce' ),
			'<strong>' . esc_html__( 'Bidra Auctions for WooCommerce', 'bidra-auctions-for-woocommerce' ) . '</strong>',
			esc_html( self::MIN_WC_VERSION )
		);
		echo '</p></div>';
	}

	/**
	 * Add a flash notice.
	 *
	 * @param string  $notice Notice message.
	 * @param string  $type This can be "info", "warning", "error" or "success", "success" as default.
	 * @param boolean $dismissible Whether the notice is-dismissible or not.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function flash_notice( $notice = '', $type = 'success', $dismissible = true ) {
		$notices          = get_option( 'bafw_flash_notices', array() );
		$dismissible_text = ( $dismissible ) ? 'is-dismissible' : '';

		// Add new notice.
		$notices[] = array(
			'notice'      => wp_kses_post( $notice ),
			'type'        => sanitize_key( $type ),
			'dismissible' => $dismissible_text,
		);

		// Update the notices.
		update_option( 'bafw_flash_notices', $notices );
	}

	/**
	 * Display flash notices after that, remove the option to prevent notices being displayed forever.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_flash_notices() {
		$notices = get_option( 'bafw_flash_notices', array() );

		foreach ( $notices as $notice ) {
			printf(
				'<div class="notice notice-%1$s %2$s"><p>%3$s</p></div>',
				esc_attr( $notice['type'] ),
				esc_attr( $notice['dismissible'] ),
				esc_html( $notice['notice'] )
			);
		}

		// Reset options to prevent notices being displayed forever.
		if ( ! empty( $notices ) ) {
			delete_option( 'bafw_flash_notices' );
		}
	}

	/**
	 * Initialize the plugin.
	 * This method is used to initialize the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init() {
		if ( ! $this->has_supported_woocommerce() ) {
			return;
		}

		// Load common classes.
		new Installer();
		new ProductType();
		new Bidding();
		new Scheduler();
		new Ajax();
		new Shortcodes();
		new Blocks();
		new Emails\Emails();
		new StructuredData();
		new Privacy();
		new ImportExport();
		new Admin\Duplicate();
		new Admin\SiteHealth();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			Cli::register();
		}

		// Load third-party plugin integrations (only for plugins that are active).
		new CompatLoader();

		// Load frontend classes.
		new Frontend\Frontend();
		new Frontend\Cart();
		new Frontend\MyAccount();

		// Load admin classes.
		if ( is_admin() ) {
			new Admin\Admin();
			new Admin\Actions();
			new Admin\ProductData();
			new Admin\Products();
			new Admin\SetupWizard();
			new Admin\DashboardWidget();
		}

		/**
		 * Fires once the plugin has finished loading its classes.
		 *
		 * @since 1.0.0
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'bafw_loaded', $this );
	}
}
