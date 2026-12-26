<?php
/**
 * Plugin Name:       Moje ShipCutoff for WooCommerce
 * Description:       Cache-safe live shipping cut-off countdown and estimated delivery date widget for WooCommerce product pages with HPOS support.
 * Version:           1.0.0
 * Author:            Juszczak Lukasz
 * Author URI:        https://wp.moje.top
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       moje-shipcutoff-for-woocommerce
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOJE_SC_VERSION', '1.0.0' );
define( 'MOJE_SC_PLUGIN_FILE', __FILE__ );
define( 'MOJE_SC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MOJE_SC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MOJE_SC_OPTION_KEY', 'moje_sc_settings' );

require_once MOJE_SC_PLUGIN_DIR . 'includes/class-moje-sc-calculator.php';
require_once MOJE_SC_PLUGIN_DIR . 'includes/class-moje-sc-admin.php';
require_once MOJE_SC_PLUGIN_DIR . 'includes/class-moje-sc-frontend.php';

/**
 * Curated accent color palette available in the Free edition.
 *
 * @return array<string, string>
 */
function moje_sc_get_accent_palette() {
	return array(
		'#12b76a' => __( 'Emerald Green', 'moje-shipcutoff-for-woocommerce' ),
		'#2b4eff' => __( 'Royal Blue', 'moje-shipcutoff-for-woocommerce' ),
		'#101d4a' => __( 'Deep Navy', 'moje-shipcutoff-for-woocommerce' ),
	);
}

/**
 * Return plugin settings merged with defaults.
 * Call only on/after `init` so translations are never loaded early.
 *
 * @return array<string, mixed>
 */
function moje_sc_get_settings() {
	$defaults = array(
		'enabled'             => 1,
		'cutoff_time'         => '14:00',
		'shipping_days'       => array( 1, 2, 3, 4, 5 ), // 1 = Mon ... 7 = Sun (ISO-8601).
		'transit_min'         => 1,
		'transit_max'         => 2,
		'saturday_delivery'   => 0,
		'placement'           => 'below_add_to_cart',
		'hide_out_of_stock'   => 1,
		'hide_virtual'        => 1,
		'show_seconds'        => 1,
		'accent_color'        => '#12b76a',
		'headline_today'      => __( 'Order within {countdown} for same-day dispatch!', 'moje-shipcutoff-for-woocommerce' ),
		'headline_next'       => __( 'Order within {countdown} for dispatch on {dispatch_day}.', 'moje-shipcutoff-for-woocommerce' ),
		'delivery_label'      => __( 'Estimated delivery: {delivery_range}', 'moje-shipcutoff-for-woocommerce' ),
	);

	$saved = get_option( MOJE_SC_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Declare WooCommerce HPOS & Cart/Checkout Blocks compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Bootstrap plugin cleanly once plugins are loaded (zero translated calls here).
 */
add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-warning"><p>';
					echo esc_html__( 'Moje ShipCutoff for WooCommerce requires WooCommerce to be installed and active.', 'moje-shipcutoff-for-woocommerce' );
					echo '</p></div>';
				}
			);
			return;
		}

		Moje_SC_Admin::init();
		Moje_SC_Frontend::init();
	}
);
