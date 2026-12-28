<?php
/*
Plugin Name: WPC Free Shipping Bar for WooCommerce
Plugin URI: https://wpclever.net/
Description: Encourage customers to increase their order value to be qualified for free shipping with a beautiful customizable bar.
Author: WPClever
Author URI: https://wpclever.net
Text Domain: wpc-free-shipping-bar
Domain Path: /languages/
Requires Plugins: woocommerce
Version: 2.0.3
Requires at least: 5.9
WC requires at least: 3.0
WC tested up to: 11.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

defined( 'ABSPATH' ) || exit;

! defined( 'WPCFB_VERSION' ) && define( 'WPCFB_VERSION', '2.0.3' );
! defined( 'WPCFB_LITE' ) && define( 'WPCFB_LITE', __FILE__ );
! defined( 'WPCFB_FILE' ) && define( 'WPCFB_FILE', __FILE__ );
! defined( 'WPCFB_URI' ) && define( 'WPCFB_URI', plugin_dir_url( __FILE__ ) );
! defined( 'WPCFB_DIR' ) && define( 'WPCFB_DIR', plugin_dir_path( __FILE__ ) );
! defined( 'WPCFB_REVIEWS' ) && define( 'WPCFB_REVIEWS', 'https://wordpress.org/support/plugin/wpc-free-shipping-bar/reviews/' );
! defined( 'WPCFB_CHANGELOG' ) && define( 'WPCFB_CHANGELOG', 'https://wordpress.org/plugins/wpc-free-shipping-bar/#developers' );
! defined( 'WPCFB_DISCUSSION' ) && define( 'WPCFB_DISCUSSION', 'https://wordpress.org/support/plugin/wpc-free-shipping-bar/' );

// WPC Core
require_once __DIR__ . '/includes/wpc-core/wpc-core.php';
wpc_core_register( [
        'file'    => __FILE__,
        'version' => WPCFB_VERSION,
        'prefix'  => 'wpcfb',
] );

if ( ! function_exists( 'wpcfb_init' ) ) {
    add_action( 'plugins_loaded', 'wpcfb_init', 11 );

    if ( ! function_exists( 'WC' ) || ! version_compare( WC()->version, '3.0', '>=' ) ) {
        add_action( 'admin_notices', 'wpcfb_notice_wc' );

        return;
    }

    function wpcfb_init() {
        if ( ! class_exists( 'WPCleverWpcfb' ) && class_exists( 'WC_Product' ) ) {
            class WPCleverWpcfb {
                protected static $settings = [];
                protected static $localization = [];
                protected static $instance = null;

                public static function instance() {
                    if ( is_null( self::$instance ) ) {
                        self::$instance = new self();
                    }

                    return self::$instance;
                }

                function __construct() {
                    self::$settings     = (array) get_option( 'wpcfb_settings', [] );
                    self::$localization = (array) get_option( 'wpcfb_localization', [] );

                    add_action( 'init', [ $this, 'init' ] );
                    add_action( 'admin_init', [ $this, 'register_settings' ] );
                    add_filter( 'pre_update_option', [ $this, 'last_saved' ], 10, 2 );
                    add_action( 'admin_menu', [ $this, 'admin_menu' ] );
                    add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ], 99 );
                    add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue_scripts' ] );

                    // settings link
                    add_filter( 'plugin_action_links', [ $this, 'action_links' ], 10, 2 );
                    add_filter( 'plugin_row_meta', [ $this, 'row_meta' ], 10, 2 );

                    if ( self::get_setting( 'show_mini_cart', 'yes' ) === 'yes' ) {
                        // mini-cart
                        add_action( 'woocommerce_widget_shopping_cart_before_buttons', [ $this, 'free_shipping_bar' ] );
                    }

                    // cart page
                    $show_cart = self::get_setting( 'show_cart', 'yes' );

                    switch ( $show_cart ) {
                        case 'yes':
                            add_action( 'woocommerce_proceed_to_checkout', [ $this, 'free_shipping_bar' ], 15 );
                            break;
                        case 'after_checkout':
                            add_action( 'woocommerce_proceed_to_checkout', [ $this, 'free_shipping_bar' ], 25 );
                            break;
                        case 'before_cart_table':
                            add_action( 'woocommerce_before_cart_table', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_cart_table':
                            add_action( 'woocommerce_after_cart_table', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'before_cart_totals':
                            add_action( 'woocommerce_before_cart_totals', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_cart_totals':
                            add_action( 'woocommerce_after_cart_totals', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'before_cart':
                            add_action( 'woocommerce_before_cart', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_cart':
                            add_action( 'woocommerce_after_cart', [ $this, 'free_shipping_bar' ] );
                            break;
                    }

                    // checkout page
                    $show_checkout = self::get_setting( 'show_checkout', 'yes' );

                    switch ( $show_checkout ) {
                        case 'yes':
                            add_action( 'woocommerce_review_order_before_submit', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_submit':
                            add_action( 'woocommerce_review_order_after_submit', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'before_checkout_form':
                            add_action( 'woocommerce_before_checkout_form', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_checkout_form':
                            add_action( 'woocommerce_after_checkout_form', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'before_order_review':
                            add_action( 'woocommerce_checkout_before_order_review', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'after_order_review':
                            add_action( 'woocommerce_checkout_after_order_review', [ $this, 'free_shipping_bar' ] );
                            break;
                        case 'before_customer_details':
                            add_action( 'woocommerce_checkout_before_customer_details', [
                                    $this,
                                    'free_shipping_bar'
                            ] );
                            break;
                        case 'after_customer_details':
                            add_action( 'woocommerce_checkout_after_customer_details', [ $this, 'free_shipping_bar' ] );
                            break;
                    }

                    // fragments
                    add_filter( 'woocommerce_add_to_cart_fragments', [ $this, 'fragments' ] );
                    add_filter( 'woocommerce_update_order_review_fragments', [ $this, 'fragments' ] );

                    // Cart/Checkout blocks (Slot/Fill + Store API)
                    add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_block_scripts' ] );

                    if ( did_action( 'woocommerce_blocks_loaded' ) ) {
                        $this->register_store_api();
                    } else {
                        add_action( 'woocommerce_blocks_loaded', [ $this, 'register_store_api' ] );
                    }
                }

                function init() {

                    // shortcode
                    add_shortcode( 'wpcfb', [ $this, 'shortcode' ] );
                }

                function enqueue_scripts() {
                    wp_enqueue_style( 'wpcfb-frontend', WPCFB_URI . 'assets/css/frontend.css', false, WPCFB_VERSION );
                }

                /**
                 * Enqueue the script that renders the free shipping bar inside the Cart/Checkout blocks.
                 */
                function enqueue_block_scripts() {
                    if ( ! is_cart() && ! is_checkout() ) {
                        return;
                    }

                    wp_enqueue_script( 'wpcfb-block-bar', WPCFB_URI . 'assets/js/block-bar.js', [
                            'wc-blocks-checkout',
                            'wp-data',
                            'wp-element',
                            'wp-plugins'
                    ], WPCFB_VERSION, true );
                }

                /**
                 * Expose the free shipping bar data to the Store API used by the Cart/Checkout blocks.
                 */
                function register_store_api() {
                    if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
                        return;
                    }

                    woocommerce_store_api_register_endpoint_data( [
                            'endpoint'        => 'cart',
                            'namespace'       => 'wpcfb',
                            'data_callback'   => [ $this, 'get_block_bar_data' ],
                            'schema_callback' => [ $this, 'get_block_bar_schema' ],
                            'schema_type'     => ARRAY_A,
                    ] );
                }

                /**
                 * Schema of the data exposed to the Cart/Checkout blocks.
                 *
                 * @return array
                 */
                function get_block_bar_schema() {
                    $string  = [ 'type' => 'string', 'context' => [ 'view', 'edit' ], 'readonly' => true ];
                    $number  = [ 'type' => 'number', 'context' => [ 'view', 'edit' ], 'readonly' => true ];
                    $boolean = [ 'type' => 'boolean', 'context' => [ 'view', 'edit' ], 'readonly' => true ];

                    return [
                            'state'          => $string,
                            'show_cart'      => $boolean,
                            'show_checkout'  => $boolean,
                            'wrap_class'     => $string,
                            'title_html'     => $string,
                            'message_html'   => $string,
                            'bar_color'      => $string,
                            'progress_color' => $string,
                            'percent'        => $number,
                    ];
                }

                /**
                 * Build the free shipping bar state for the Cart/Checkout blocks.
                 * Mirrors the logic of get_free_shipping_bar().
                 *
                 * @return array
                 */
                function get_block_bar_data() {
                    $data = [
                            'state'          => 'hidden',
                            'show_cart'      => self::get_setting( 'show_cart', 'yes' ) !== 'no',
                            'show_checkout'  => self::get_setting( 'show_checkout', 'yes' ) !== 'no',
                            'wrap_class'     => '',
                            'title_html'     => '',
                            'message_html'   => '',
                            'bar_color'      => '',
                            'progress_color' => '',
                            'percent'        => 0,
                    ];

                    if ( ! WC()->cart || ! WC()->customer || ! WC()->session ) {
                        return $data;
                    }

                    $bar_data = $this->get_bar_data();

                    if ( $bar_data['state'] === 'empty' ) {
                        return $data;
                    }

                    $is_qualified             = $bar_data['is_qualified'];
                    $free_shipping_min_amount = $bar_data['min_amount'];
                    $cart_total               = $bar_data['cart_total'];

                    if ( $bar_data['state'] === 'qualified' ) {
                        if ( self::get_setting( 'show_qualified', 'yes' ) !== 'yes' ) {
                            return $data;
                        }

                        $qualified_message = self::localization( 'qualified', esc_html__( 'Your order is qualified for free shipping!', 'wpc-free-shipping-bar' ) );

                        $data['state']        = 'qualified';
                        $data['wrap_class']   = apply_filters( 'wpcfb_wrap_class', 'wpcfb-wrap wpc-free-shipping-bar wpcfb-qualified-message', $is_qualified );
                        $data['message_html'] = $this->kses( apply_filters( 'wpcfb_qualified_message', $qualified_message, $is_qualified ) );

                        return $data;
                    }

                    $remaining = $free_shipping_min_amount - $cart_total;
                    $title     = self::localization( 'title', esc_html__( 'Free delivery on orders over {free_shipping_amount}', 'wpc-free-shipping-bar' ) );
                    $message   = self::localization( 'message', esc_html__( 'Add at least {remaining} more to enjoy the free shipping!', 'wpc-free-shipping-bar' ) );

                    $data['state']          = 'progress';
                    $data['wrap_class']     = apply_filters( 'wpcfb_wrap_class', 'wpcfb-wrap wpc-free-shipping-bar wpcfb-style-' . self::get_setting( 'style', 'square' ) . ' ' . ( self::get_setting( 'progress_animated', 'yes' ) === 'yes' ? 'wpcfb-progress-animated' : '' ), 'default' );
                    $data['title_html']     = $this->kses( $this->placeholders( $title, $remaining, $free_shipping_min_amount ) );
                    $data['message_html']   = $this->kses( $this->placeholders( $message, $remaining, $free_shipping_min_amount ) );
                    $data['bar_color']      = (string) self::get_setting( 'bar_color', apply_filters( 'wpcfb_bar_color_default', '#ecd4e5' ) );
                    $data['progress_color'] = (string) self::get_setting( 'progress_color', apply_filters( 'wpcfb_progress_color_default', '#95578a' ) );
                    $data['percent']        = max( 0, min( 100, 100 - ( $remaining / $free_shipping_min_amount ) * 100 ) );

                    return $data;
                }

                function admin_enqueue_scripts( $hook ) {
                    if ( strpos( $hook, 'wpcfb' ) ) {
                        wp_enqueue_style( 'wp-color-picker' );
                        wp_enqueue_style( 'wpcfb-backend', WPCFB_URI . 'assets/css/backend.css', [], WPCFB_VERSION );
                        wp_enqueue_script( 'wpcfb-backend', WPCFB_URI . 'assets/js/backend.js', [
                                'jquery',
                                'wp-color-picker'
                        ], WPCFB_VERSION, true );
                    }
                }

                function shortcode() {
                    return $this->get_free_shipping_bar();
                }

                function fragments( $fragments ) {
                    $fragments['.wpcfb-wrap'] = do_shortcode( '[wpcfb]' );

                    return $fragments;
                }

                function register_settings() {
                    // settings
                    register_setting( 'wpcfb_settings', 'wpcfb_settings', [
                            'type'              => 'array',
                            'sanitize_callback' => [ $this, 'sanitize_array' ],
                    ] );

                    // localization
                    register_setting( 'wpcfb_localization', 'wpcfb_localization', [
                            'type'              => 'array',
                            'sanitize_callback' => [ $this, 'sanitize_array' ],
                    ] );
                }

                function last_saved( $value, $option ) {
                    if ( $option == 'wpcfb_settings' || $option == 'wpcfb_localization' ) {
                        $value['_last_saved']    = current_time( 'timestamp' );
                        $value['_last_saved_by'] = get_current_user_id();
                    }

                    return $value;
                }

                function admin_menu() {
                    add_submenu_page( 'wpclever', esc_html__( 'WPC Free Shipping Bar', 'wpc-free-shipping-bar' ), esc_html__( 'Free Shipping Bar', 'wpc-free-shipping-bar' ), 'manage_options', 'wpclever-wpcfb', [
                            $this,
                            'admin_menu_content'
                    ] );
                }

                function admin_menu_content() {
                    add_thickbox();
                    $active_tab = sanitize_key( wp_unslash( $_GET['tab'] ?? 'settings' ) );
                    
                    $title_badge = esc_html__( 'Settings', 'wpc-free-shipping-bar' );
                    if ( $active_tab === 'localization' ) {
                        $title_badge = esc_html__( 'Localization', 'wpc-free-shipping-bar' );
                    }
                    ?>
                    <div class="wrap wpcfb-settings-wrap">
                        <div class="wpcfb-settings-header">
                            <div class="wpcfb-settings-header-inner">
                                <div class="wpcfb-header-left">
                                    <div class="wpcfb-logo">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                             stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="1" y="3" width="15" height="13"></rect>
                                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                            <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                            <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                        </svg>
                                    </div>
                                    <div>
                                        <h1>
                                            <?php echo esc_html__( 'WPC Free Shipping Bar', 'wpc-free-shipping-bar' ) . ' ' . esc_html( WPCFB_VERSION ); ?>
                                            <?php if ( defined( 'WPCFB_PREMIUM' ) ) : ?>
                                                <span class="premium"><?php esc_html_e( 'Premium', 'wpc-free-shipping-bar' ); ?></span>
                                            <?php endif; ?>
                                        </h1>
                                        <p class="wpcfb-tagline">
                                            <?php esc_html_e( 'Motivate customers to buy more with a free shipping bar.', 'wpc-free-shipping-bar' ); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="wpcfb-settings-status-badge">
                                    <?php echo esc_html( $title_badge ); ?>
                                </div>
                            </div>
                        </div>

                        <div class="wpcfb-admin-nav">
                            <div class="wpcfb-nav-container">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-wpcfb&tab=settings' ) ); ?>"
                                   class="wpcfb-nav-item <?php echo $active_tab === 'settings' ? 'active' : ''; ?>">
                                    <?php esc_html_e( 'Settings', 'wpc-free-shipping-bar' ); ?>
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-wpcfb&tab=localization' ) ); ?>"
                                   class="wpcfb-nav-item <?php echo $active_tab === 'localization' ? 'active' : ''; ?>">
                                    <?php esc_html_e( 'Localization', 'wpc-free-shipping-bar' ); ?>
                                </a>

                                <?php if ( defined( 'WPCFB_PREMIUM' ) ) : ?>
                                    <a href="<?php echo esc_url( WPCFB_SUPPORT ); ?>" class="wpcfb-nav-item" target="_blank">
                                        <?php esc_html_e( 'Support', 'wpc-free-shipping-bar' ); ?>
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-kit' ) ); ?>"
                                   class="wpcfb-nav-item">
                                    <?php esc_html_e( 'Essential Kit', 'wpc-free-shipping-bar' ); ?>
                                </a>
                            </div>
                        </div>

                        <?php if ( isset( $_GET['settings-updated'] ) && sanitize_text_field( wp_unslash( $_GET['settings-updated'] ?? '' ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress core param added after options.php save ?>
                            <div class="notice notice-success is-dismissible">
                                <p><?php esc_html_e( 'Settings updated.', 'wpc-free-shipping-bar' ); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="wpcfb-settings-page-content">
                            <?php if ( $active_tab === 'settings' ) {
                                $show_mini_cart       = self::get_setting( 'show_mini_cart', 'yes' );
                                $show_cart            = self::get_setting( 'show_cart', 'yes' );
                                $show_checkout        = self::get_setting( 'show_checkout', 'yes' );
                                $show_qualified       = self::get_setting( 'show_qualified', 'yes' );
                                $disable_local_pickup = self::get_setting( 'disable_local_pickup', 'no' );
                                $order_amount         = self::get_setting( 'order_amount', '' );
                                $style                = self::get_setting( 'style', 'square' );
                                $progress_animated    = self::get_setting( 'progress_animated', 'yes' );
                                ?>
                                <form method="post" action="options.php">
                                    <?php settings_fields( 'wpcfb_settings' ); ?>
                                    
                                    <div class="wpcfb-card">
                                        <h2 class="wpcfb-card-title"><?php esc_html_e( 'General', 'wpc-free-shipping-bar' ); ?></h2>
                                        <p class="wpcfb-card-desc"><?php esc_html_e( 'General settings for the free shipping bar.', 'wpc-free-shipping-bar' ); ?></p>
                                        <table class="wpcfb-form-table">
                                            <tr>
                                                <th><?php esc_html_e( 'Show on mini-cart widget', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[show_mini_cart]">
                                                            <option value="yes" <?php selected( $show_mini_cart, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $show_mini_cart, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Show on cart page', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[show_cart]">
                                                            <option value="yes" <?php selected( $show_cart, 'yes' ); ?>><?php esc_html_e( 'Before checkout button', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_checkout" <?php selected( $show_cart, 'after_checkout' ); ?>><?php esc_html_e( 'After checkout button', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_cart_table" <?php selected( $show_cart, 'before_cart_table' ); ?>><?php esc_html_e( 'Before cart table', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_cart_table" <?php selected( $show_cart, 'after_cart_table' ); ?>><?php esc_html_e( 'After cart table', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_cart_totals" <?php selected( $show_cart, 'before_cart_totals' ); ?>><?php esc_html_e( 'Before cart totals', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_cart_totals" <?php selected( $show_cart, 'after_cart_totals' ); ?>><?php esc_html_e( 'After cart totals', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_cart" <?php selected( $show_cart, 'before_cart' ); ?>><?php esc_html_e( 'Before cart', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_cart" <?php selected( $show_cart, 'after_cart' ); ?>><?php esc_html_e( 'After cart', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $show_cart, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Show on checkout page', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[show_checkout]">
                                                            <option value="yes" <?php selected( $show_checkout, 'yes' ); ?>><?php esc_html_e( 'Before submit button', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_submit" <?php selected( $show_checkout, 'after_submit' ); ?>><?php esc_html_e( 'After submit button', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_checkout_form" <?php selected( $show_checkout, 'before_checkout_form' ); ?>><?php esc_html_e( 'Before checkout form', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_checkout_form" <?php selected( $show_checkout, 'after_checkout_form' ); ?>><?php esc_html_e( 'After checkout form', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_order_review" <?php selected( $show_checkout, 'before_order_review' ); ?>><?php esc_html_e( 'Before order review', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_order_review" <?php selected( $show_checkout, 'after_order_review' ); ?>><?php esc_html_e( 'After order review', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="before_customer_details" <?php selected( $show_checkout, 'before_customer_details' ); ?>><?php esc_html_e( 'Before customer details', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="after_customer_details" <?php selected( $show_checkout, 'after_customer_details' ); ?>><?php esc_html_e( 'After customer details', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $show_checkout, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Shortcode', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <?php printf( /* translators: shortcode */ esc_html__( 'You can use shortcode %s to show the free shipping bar wherever you want.', 'wpc-free-shipping-bar' ), '<code>[wpcfb]</code>' ); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Show qualified message', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[show_qualified]">
                                                            <option value="yes" <?php selected( $show_qualified, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $show_qualified, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                    <span class="description"><?php esc_html_e( 'Show qualified message when reaching the free shipping amount.', 'wpc-free-shipping-bar' ); ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Disable for Local pickup', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[disable_local_pickup]">
                                                            <option value="yes" <?php selected( $disable_local_pickup, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $disable_local_pickup, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                    <span class="description"><?php esc_html_e( 'Disable the free shipping bar when Local pickup was selected.', 'wpc-free-shipping-bar' ); ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Minimum Order Amount', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label>
                                                        <input type="number" min="0" name="wpcfb_settings[order_amount]"
                                                               value="<?php echo esc_attr( $order_amount ); ?>"/> <?php echo esc_html( get_woocommerce_currency_symbol() ); ?>
                                                        . </label>
                                                    <span class="description"><?php esc_html_e( 'Priority using this amount to calculate free shipping.', 'wpc-free-shipping-bar' ); ?></span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                    <div class="wpcfb-card">
                                        <h2 class="wpcfb-card-title"><?php esc_html_e( 'Design', 'wpc-free-shipping-bar' ); ?></h2>
                                        <p class="wpcfb-card-desc"><?php esc_html_e( 'Configure the visual appearance.', 'wpc-free-shipping-bar' ); ?></p>
                                        <table class="wpcfb-form-table">
                                            <tr>
                                                <th><?php esc_html_e( 'Style', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[style]">
                                                            <option value="square" <?php selected( $style, 'square' ); ?>><?php esc_html_e( 'Square', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="rounded" <?php selected( $style, 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Bar color', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <?php $wpcfb_bar_color_default = apply_filters( 'wpcfb_bar_color_default', '#ecd4e5' ); ?>
                                                    <label>
                                                        <input type="text" name="wpcfb_settings[bar_color]"
                                                               value="<?php echo esc_attr( self::get_setting( 'bar_color', $wpcfb_bar_color_default ) ); ?>"
                                                               class="wpcfb_color_picker"/>
                                                    </label>
                                                    <span class="description"><?php printf( /* translators: color */ esc_html__( 'Choose the background color for the bar, default %s', 'wpc-free-shipping-bar' ), '<code>' . esc_html( $wpcfb_bar_color_default ) . '</code>' ); ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Progress color', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <?php $wpcfb_progress_color_default = apply_filters( 'wpcfb_progress_color_default', '#95578a' ); ?>
                                                    <label>
                                                        <input type="text" name="wpcfb_settings[progress_color]"
                                                               value="<?php echo esc_attr( self::get_setting( 'progress_color', $wpcfb_progress_color_default ) ); ?>"
                                                               class="wpcfb_color_picker"/>
                                                    </label>
                                                    <span class="description"><?php printf( /* translators: color */ esc_html__( 'Choose the background color for the progress, default %s', 'wpc-free-shipping-bar' ), '<code>' . esc_html( $wpcfb_progress_color_default ) . '</code>' ); ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Animated', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label> <select name="wpcfb_settings[progress_animated]">
                                                            <option value="yes" <?php selected( $progress_animated, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-free-shipping-bar' ); ?></option>
                                                            <option value="no" <?php selected( $progress_animated, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-free-shipping-bar' ); ?></option>
                                                        </select> </label>
                                                    <span class="description"><?php esc_html_e( 'Add animation for progress bar.', 'wpc-free-shipping-bar' ); ?></span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                    <div class="wpcfb-submit-row">
                                        <?php
                                        submit_button( esc_html__( 'Save Changes', 'wpc-free-shipping-bar' ), 'primary', 'submit', false );

                                        if ( function_exists( 'wpc_last_saved' ) ) {
                                            wpc_last_saved( self::get_settings() );
                                        }
                                        ?>
                                        <a class="wpclever_export wpcfb-export-btn"
                                           data-key="wpcfb_settings"
                                           data-name="settings"
                                           href="#"><span class="dashicons dashicons-database-export"></span> <?php esc_html_e( 'Import / Export', 'wpc-free-shipping-bar' ); ?></a>
                                    </div>
                                </form>
                            <?php } elseif ( $active_tab === 'localization' ) { ?>
                                <form method="post" action="options.php">
                                    <?php settings_fields( 'wpcfb_localization' ); ?>
                                    
                                    <div class="wpcfb-card">
                                        <h2 class="wpcfb-card-title"><?php esc_html_e( 'Localization', 'wpc-free-shipping-bar' ); ?></h2>
                                        <p class="wpcfb-card-desc"><?php esc_html_e( 'Leave blank to use the default text and its equivalent translation in multiple languages.', 'wpc-free-shipping-bar' ); ?></p>
                                        <table class="wpcfb-form-table">
                                            <tr>
                                                <th><?php esc_html_e( 'Title', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label>
                                                        <input type="text" name="wpcfb_localization[title]"
                                                               style="width: 100%"
                                                               value="<?php echo esc_attr( self::localization( 'title' ) ); ?>"
                                                               placeholder="<?php esc_attr_e( 'Free delivery on orders over {free_shipping_amount}', 'wpc-free-shipping-bar' ); ?>"/>
                                                    </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Message', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label>
                                                        <input type="text" name="wpcfb_localization[message]"
                                                               style="width: 100%"
                                                               value="<?php echo esc_attr( self::localization( 'message' ) ); ?>"
                                                               placeholder="<?php esc_attr_e( 'Add at least {remaining} more to enjoy the free shipping!', 'wpc-free-shipping-bar' ); ?>"/>
                                                    </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Qualified message', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <label>
                                                        <input type="text" name="wpcfb_localization[qualified]"
                                                               style="width: 100%"
                                                               value="<?php echo esc_attr( self::localization( 'qualified' ) ); ?>"
                                                               placeholder="<?php esc_attr_e( 'Your order is qualified for free shipping!', 'wpc-free-shipping-bar' ); ?>"/>
                                                    </label>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th><?php esc_html_e( 'Placeholder', 'wpc-free-shipping-bar' ); ?></th>
                                                <td>
                                                    <?php esc_html_e( '{free_shipping_amount}: free shipping amount', 'wpc-free-shipping-bar' ); ?>
                                                    <br/>
                                                    <?php esc_html_e( '{remaining}: remaining amount', 'wpc-free-shipping-bar' ); ?>
                                                    <br/>
                                                    <?php esc_html_e( '{subtotal}: cart subtotal', 'wpc-free-shipping-bar' ); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                    <div class="wpcfb-submit-row">
                                        <?php
                                        submit_button( esc_html__( 'Save Changes', 'wpc-free-shipping-bar' ), 'primary', 'submit', false );

                                        if ( function_exists( 'wpc_last_saved' ) ) {
                                            wpc_last_saved( get_option( 'wpcfb_localization', [] ) );
                                        }
                                        ?>
                                        <a class="wpclever_export wpcfb-export-btn"
                                           data-key="wpcfb_localization"
                                           data-name="settings"
                                           href="#"><span class="dashicons dashicons-database-export"></span> <?php esc_html_e( 'Import / Export', 'wpc-free-shipping-bar' ); ?></a>
                                    </div>
                                </form>
                            <?php } ?>
                        </div>
                    </div>
                    <?php
                }

                function action_links( $links, $file ) {
                    static $plugin;

                    if ( ! isset( $plugin ) ) {
                        $plugin = plugin_basename( __FILE__ );
                    }

                    if ( $plugin === $file ) {
                        $settings = '<a href="' . esc_url( admin_url( 'admin.php?page=wpclever-wpcfb&tab=settings' ) ) . '">' . esc_html__( 'Settings', 'wpc-free-shipping-bar' ) . '</a>';
                        array_unshift( $links, $settings );
                    }

                    return (array) $links;
                }

                function row_meta( $links, $file ) {
                    static $plugin;

                    if ( ! isset( $plugin ) ) {
                        $plugin = plugin_basename( __FILE__ );
                    }

                    if ( $plugin === $file ) {
                        $row_meta = [
                                'support' => '<a href="' . esc_url( WPCFB_DISCUSSION ) . '" target="_blank">' . esc_html__( 'Community support', 'wpc-free-shipping-bar' ) . '</a>',
                        ];

                        return array_merge( $links, $row_meta );
                    }

                    return (array) $links;
                }

                /**
                 * Calculate the state of the free shipping bar for the current cart.
                 * Shared by the classic markup and the Cart/Checkout blocks.
                 *
                 * @return array
                 */
                public function get_bar_data() {
                    $empty_data   = [ 'state' => 'empty' ];
                    $is_empty     = false;
                    $is_qualified = '';

                    if ( ! isset( WC()->cart ) || ! WC()->cart->needs_shipping() || ! WC()->cart->show_shipping() ) {
                        $is_empty = true;
                    }

                    if ( $is_empty && apply_filters( 'wpcfb_hide_if_cart_empty', true ) ) {
                        return $empty_data;
                    }

                    if ( apply_filters( 'wpcfb_ignore', false ) ) {
                        return $empty_data;
                    }

                    if ( ! apply_filters( 'wpcfb_local_pickup', self::get_setting( 'disable_local_pickup', 'no' ) === 'no' ) && $this->is_shipping_method( $this->get_shipping_method(), 'local_pickup' ) ) {
                        return $empty_data;
                    }

                    if ( WC()->customer->has_shipping_address() && WC()->cart->needs_shipping() ) {
                        // Verify shipping has been calculated with a chosen method
                        // that genuinely has zero cost, not just defaulting to 0
                        $chosen_shipping = $this->get_shipping_method();

                        if ( $chosen_shipping ) {
                            $shipping_packages = WC()->shipping()->get_packages();

                            foreach ( $shipping_packages as $package ) {
                                if ( isset( $package['rates'][ $chosen_shipping ] ) ) {
                                    if ( (float) $package['rates'][ $chosen_shipping ]->get_cost() <= 0 ) {
                                        $is_qualified = 'zero_fee';
                                    }

                                    break;
                                }
                            }
                        }
                    }

                    $applied_coupons = WC()->cart->get_applied_coupons();

                    foreach ( $applied_coupons as $coupon_code ) {
                        $coupon = new WC_Coupon( $coupon_code );

                        if ( $coupon->get_free_shipping() ) {
                            // already free shipping
                            $is_qualified = 'coupon';
                            break;
                        }
                    }

                    $free_shipping_min_amount = (float) self::get_setting( 'order_amount', '' );
                    $cart_total               = apply_filters( 'wpcfb_cart_subtotal', WC()->cart->get_displayed_subtotal() );

                    if ( ! empty( $free_shipping_min_amount ) ) {
                        // Verify that free shipping is actually available in the current shipping zone
                        $free_shipping_data = $this->get_free_shipping();

                        if ( empty( $free_shipping_data ) ) {
                            return $empty_data;
                        }

                        if ( $cart_total >= $free_shipping_min_amount ) {
                            $is_qualified = 'order_amount';
                        }
                    } else {
                        $free_shipping                  = $this->get_free_shipping();
                        $free_shipping_min_amount       = $free_shipping['min_amount'] ?? 0;
                        $free_shipping_ignore_discounts = $free_shipping['ignore_discounts'] ?? 'no';

                        if ( ! $free_shipping_min_amount ) {
                            return $empty_data;
                        }

                        $discount            = WC()->cart->get_discount_total();
                        $discount_tax        = WC()->cart->get_discount_tax();
                        $price_including_tax = WC()->cart->display_prices_including_tax();
                        $price_decimal       = wc_get_price_decimals();

                        if ( apply_filters( 'wpcfb_ignore_discounts', $free_shipping_ignore_discounts !== 'no' ) ) {
                            $discount     = 0;
                            $discount_tax = 0;
                        }

                        if ( $price_including_tax ) {
                            $cart_total = round( $cart_total - ( $discount + $discount_tax ), $price_decimal );
                        } else {
                            $cart_total = round( $cart_total - $discount, $price_decimal );
                        }

                        $cart_total = apply_filters( 'wpcfb_cart_subtotal_discounted', $cart_total );

                        if ( $cart_total >= $free_shipping_min_amount ) {
                            $is_qualified = 'total';
                        }
                    }

                    return [
                            'state'        => empty( $is_qualified ) ? 'progress' : 'qualified',
                            'is_qualified' => $is_qualified,
                            'min_amount'   => $free_shipping_min_amount,
                            'cart_total'   => $cart_total,
                    ];
                }

                public function get_free_shipping_bar() {
                    $bar_data = $this->get_bar_data();

                    if ( $bar_data['state'] === 'empty' ) {
                        return '<div class="wpcfb-wrap wpcfb-wrap-empty"></div>';
                    }

                    $is_qualified             = $bar_data['is_qualified'];
                    $free_shipping_min_amount = $bar_data['min_amount'];
                    $cart_total               = $bar_data['cart_total'];

                    $title             = self::localization( 'title', esc_html__( 'Free delivery on orders over {free_shipping_amount}', 'wpc-free-shipping-bar' ) );
                    $message           = self::localization( 'message', esc_html__( 'Add at least {remaining} more to enjoy the free shipping!', 'wpc-free-shipping-bar' ) );
                    $qualified_message = self::localization( 'qualified', esc_html__( 'Your order is qualified for free shipping!', 'wpc-free-shipping-bar' ) );
                    $show_qualified    = self::get_setting( 'show_qualified', 'yes' ) === 'yes';

                    ob_start();

                    if ( empty( $is_qualified ) ) {
                        $bar_color             = self::get_setting( 'bar_color', apply_filters( 'wpcfb_bar_color_default', '#ecd4e5' ) );
                        $progress_color        = self::get_setting( 'progress_color', apply_filters( 'wpcfb_progress_color_default', '#95578a' ) );
                        $remaining             = $free_shipping_min_amount - $cart_total;
                        $percent               = 100 - ( $remaining / $free_shipping_min_amount ) * 100;
                        $title                 = $this->placeholders( $title, $remaining, $free_shipping_min_amount );
                        $message               = $this->placeholders( $message, $remaining, $free_shipping_min_amount );
                        $qualified_message     = $this->placeholders( $qualified_message, $remaining, $free_shipping_min_amount );
                        $wrap_class            = apply_filters( 'wpcfb_wrap_class', 'wpcfb-wrap wpc-free-shipping-bar wpcfb-style-' . self::get_setting( 'style', 'square' ) . ' ' . ( self::get_setting( 'progress_animated', 'yes' ) === 'yes' ? 'wpcfb-progress-animated' : '' ), 'default' );
                        $wrap_attrs            = apply_filters( 'wpcfb_wrap_attrs', [], $remaining, $free_shipping_min_amount );
                        $progress_bar_attrs    = apply_filters( 'wpcfb_progress_bar_attrs', [], $remaining, $free_shipping_min_amount );
                        $progress_amount_attrs = apply_filters( 'wpcfb_progress_amount_attrs', [], $remaining, $free_shipping_min_amount );
                        ?>
                        <div class="<?php echo esc_attr( $wrap_class ); ?>" <?php echo self::data_attributes( $wrap_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                            <?php do_action( 'wpcfb_before_shipping_bar' ); ?>
                            <div class="wpcfb-title"><?php echo $this->kses( $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                            <div class="wpcfb-progress-bar" <?php echo self::data_attributes( $progress_bar_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                 style="background-color:<?php echo esc_attr( $bar_color ); ?>">
                                <span class="wpcfb-progress-amount" <?php echo self::data_attributes( $progress_amount_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                      style="width:<?php echo esc_attr( $percent . '%' ); ?>; background-color:<?php echo esc_attr( $progress_color ); ?>"></span>
                            </div>
                            <div class="wpcfb-message"><?php echo $this->kses( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                            <?php do_action( 'wpcfb_after_shipping_bar' ); ?>
                        </div>
                        <?php
                    }

                    if ( ! empty( $is_qualified ) && $show_qualified ) {
                        $wrap_class        = apply_filters( 'wpcfb_wrap_class', 'wpcfb-wrap wpc-free-shipping-bar wpcfb-qualified-message', $is_qualified );
                        $qualified_message = apply_filters( 'wpcfb_qualified_message', $qualified_message, $is_qualified );
                        ?>
                        <div class="<?php echo esc_attr( $wrap_class ); ?>">
                            <?php do_action( 'wpcfb_before_qualified_message', $is_qualified ); ?>
                            <div class="wpcfb-message"><?php echo $this->kses( $qualified_message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                            <?php do_action( 'wpcfb_after_qualified_message', $is_qualified ); ?>
                        </div>
                        <?php
                    }

                    $free_shipping_bar = ob_get_clean();

                    return apply_filters( 'wpcfb_get_free_shipping_bar', $free_shipping_bar, $is_qualified );
                }

                public function free_shipping_bar() {
                    echo $this->get_free_shipping_bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }

                public function kses( $text ) {
                    return wp_kses( $text, [
                            'bdi'  => [],
                            'span' => [ 'class' => [] ]
                    ] );
                }

                public function get_free_shipping() {
                    $free_shipping        = [];
                    $chosen_shipping_id   = $this->get_shipping_method();
                    $is_flexible_shipping = $this->is_shipping_method( $chosen_shipping_id, 'flexible_shipping' );

                    if ( $is_flexible_shipping ) {
                        $option_name = 'woocommerce_' . str_replace( ':', '_', $chosen_shipping_id ) . '_settings';
                        $option      = get_option( $option_name );
                        $amount      = $option['method_free_shipping'] ?? null;

                        return $amount ?: $this->get_shipping_method_min_amount( $chosen_shipping_id );
                    }

                    $packages = WC()->cart->get_shipping_packages();
                    $package  = reset( $packages );
                    $zone     = wc_get_shipping_zone( $package );

                    foreach ( $zone->get_shipping_methods( true ) as $method ) {
                        if ( $method->id === 'free_shipping' ) {
                            $free_shipping['min_amount']       = $method->get_option( 'min_amount', 0 );
                            $free_shipping['ignore_discounts'] = $method->get_option( 'ignore_discounts' );
                        }
                    }

                    return apply_filters( 'wpcfb_get_free_shipping', $free_shipping );
                }

                public function get_shipping_method() {
                    $chosen_methods = WC()->session->get( 'chosen_shipping_methods' );

                    if ( ! $chosen_methods ) {
                        return null;
                    }

                    return $chosen_methods[0];
                }

                public function get_shipping_method_min_amount( $shipping_id ) {
                    $packages = WC()->shipping->get_packages();
                    $amount   = null;

                    foreach ( $packages as $package ) {
                        if ( isset( $package['rates'][ $shipping_id ] ) ) {
                            $rate = $package['rates'][ $shipping_id ];
                            $meta = $rate->get_meta_data();

                            if ( isset( $meta['_fs_method']['method_free_shipping'] ) ) {
                                $amount = $meta['_fs_method']['method_free_shipping'] ?: null;
                            }
                        }
                    }

                    return $amount;
                }

                public function is_shipping_method( $string, $start_string ) {
                    // Return false if either argument is null to avoid PHP deprecated warning
                    if ( $string === null || $start_string === null ) {
                        return false;
                    }

                    $len = strlen( $start_string );

                    return ( substr( $string, 0, $len ) === $start_string );
                }

                public function placeholders( $input_string = '', $remaining = null, $free_shipping_min_amount = null ) {
                    if ( $remaining ) {
                        $input_string = str_replace( '{remaining}', wc_price( $remaining ), $input_string );
                    }

                    if ( $free_shipping_min_amount ) {
                        $input_string = str_replace( '{free_shipping_amount}', wc_price( $free_shipping_min_amount ), $input_string );
                    }

                    return str_replace( '{subtotal}', WC()->cart->get_cart_subtotal(), $input_string );
                }

                public static function get_settings() {
                    return apply_filters( 'wpcfb_get_settings', self::$settings );
                }

                public static function get_setting( $name, $default = false ) {
                    if ( ! empty( self::$settings ) && isset( self::$settings[ $name ] ) ) {
                        $setting = self::$settings[ $name ];
                    } else {
                        $setting = get_option( 'wpcfb_' . $name, $default );
                    }

                    return apply_filters( 'wpcfb_get_setting', $setting, $name, $default );
                }

                public static function localization( $key = '', $default = '' ) {
                    $str = '';

                    if ( ! empty( $key ) && ! empty( self::$localization[ $key ] ) ) {
                        $str = self::$localization[ $key ];
                    } elseif ( ! empty( $default ) ) {
                        $str = $default;
                    }

                    return apply_filters( 'wpcfb_localization_' . $key, $str );
                }

                public static function data_attributes( $attrs ) {
                    $attrs_arr = [];

                    foreach ( $attrs as $key => $attr ) {
                        $attrs_arr[] = esc_attr( 'data-' . sanitize_title( $key ) ) . '="' . esc_attr( $attr ) . '"';
                    }

                    return implode( ' ', $attrs_arr );
                }

                public static function sanitize_array( $arr ) {
                    foreach ( (array) $arr as $k => $v ) {
                        if ( is_array( $v ) ) {
                            $arr[ $k ] = self::sanitize_array( $v );
                        } else {
                            $arr[ $k ] = sanitize_post_field( 'post_content', $v, 0, 'db' );
                        }
                    }

                    return $arr;
                }
            }

            return WPCleverWpcfb::instance();
        }

        return null;
    }
}

if ( ! function_exists( 'wpcfb_notice_wc' ) ) {
    function wpcfb_notice_wc() {
        ?>
        <div class="error">
            <p><strong>WPC Free Shipping Bar</strong> requires WooCommerce version 3.0 or greater.</p>
        </div>
        <?php
    }
}
