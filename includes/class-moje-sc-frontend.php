<?php
/**
 * Frontend Cut-Off Countdown Widget, Shortcode, and Gutenberg Block.
 *
 * @package Moje_ShipCutoff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Moje_SC_Frontend {

	/**
	 * Track whether frontend assets have been enqueued.
	 *
	 * @var bool
	 */
	private static $assets_enqueued = false;

	/**
	 * Register frontend hooks (strictly zero translated settings calls here).
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );

		// Hook both single-product positions; callbacks lazily check configured placement.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'output_above_add_to_cart' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'output_below_add_to_cart' ), 35 );

		add_shortcode( 'moje_shipcutoff', array( __CLASS__, 'shortcode_timer' ) );
	}

	/**
	 * Register native Gutenberg block.
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			MOJE_SC_PLUGIN_DIR . 'blocks/timer',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Gutenberg block render callback.
	 *
	 * @return string
	 */
	public static function render_block() {
		return self::render_widget_html( true );
	}

	/**
	 * Enqueue assets automatically on single WooCommerce product pages.
	 */
	public static function maybe_enqueue_assets() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$settings = moje_sc_get_settings();
			if ( ! empty( $settings['enabled'] ) && 'manual' !== (string) $settings['placement'] ) {
				self::enqueue_assets();
			}
		}
	}

	/**
	 * Enqueue CSS and vanilla-JS live timer once.
	 */
	public static function enqueue_assets() {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		wp_enqueue_style(
			'moje-sc-frontend',
			MOJE_SC_PLUGIN_URL . 'assets/shipcutoff.css',
			array(),
			MOJE_SC_VERSION
		);

		wp_enqueue_script(
			'moje-sc-frontend',
			MOJE_SC_PLUGIN_URL . 'assets/shipcutoff.js',
			array(),
			MOJE_SC_VERSION,
			true
		);
	}

	/**
	 * Output above Add to Cart when configured.
	 */
	public static function output_above_add_to_cart() {
		$settings = moje_sc_get_settings();
		if ( empty( $settings['enabled'] ) || 'above_add_to_cart' !== (string) $settings['placement'] ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::render_widget_html( false );
	}

	/**
	 * Output below Add to Cart when configured.
	 */
	public static function output_below_add_to_cart() {
		$settings = moje_sc_get_settings();
		if ( empty( $settings['enabled'] ) || 'below_add_to_cart' !== (string) $settings['placement'] ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::render_widget_html( false );
	}

	/**
	 * Shortcode [moje_shipcutoff].
	 *
	 * @return string
	 */
	public static function shortcode_timer() {
		return self::render_widget_html( true );
	}

	/**
	 * Render the cache-safe shipping cut-off card HTML.
	 *
	 * @param bool $force_display True when invoked explicitly via shortcode/block.
	 * @return string
	 */
	public static function render_widget_html( $force_display = false ) {
		$settings = moje_sc_get_settings();
		if ( ! $force_display && empty( $settings['enabled'] ) ) {
			return '';
		}

		// Respect product stock & virtual flags when rendered on a product page.
		global $product;
		if ( $product instanceof WC_Product ) {
			if ( ! empty( $settings['hide_out_of_stock'] ) && ! $product->is_in_stock() ) {
				return '';
			}
			if ( ! empty( $settings['hide_virtual'] ) && ( $product->is_virtual() || $product->is_downloadable() ) ) {
				return '';
			}
		}

		self::enqueue_assets();

		$calc    = Moje_SC_Calculator::compute( $settings );
		$palette = moje_sc_get_accent_palette();
		$accent  = isset( $palette[ (string) $settings['accent_color'] ] ) ? (string) $settings['accent_color'] : '#12b76a';

		$tpl_today = (string) $settings['headline_today'];
		$tpl_next  = (string) $settings['headline_next'];
		$tpl_deliv = (string) $settings['delivery_label'];

		$headline_raw = $calc['is_today'] ? $tpl_today : $tpl_next;
		$countdown_el = '<strong class="moje-sc-countdown">' . esc_html( $calc['countdown_text'] ) . '</strong>';
		$dispatch_el  = '<strong class="moje-sc-dispatch-day">' . esc_html( $calc['dispatch_label'] ) . '</strong>';
		$delivery_el  = '<strong class="moje-sc-delivery-range">' . esc_html( $calc['delivery_range'] ) . '</strong>';

		$headline_html = str_replace(
			array( '{countdown}', '{dispatch_day}' ),
			array( $countdown_el, $dispatch_el ),
			esc_html( $headline_raw )
		);
		$delivery_html = str_replace(
			'{delivery_range}',
			$delivery_el,
			esc_html( $tpl_deliv )
		);

		list( $cut_h, $cut_m ) = Moje_SC_Calculator::parse_cutoff( (string) $settings['cutoff_time'] );

		$client_cfg = array(
			'cutoffHour'       => $cut_h,
			'cutoffMinute'     => $cut_m,
			'shippingDays'     => array_values( array_map( 'intval', (array) $settings['shipping_days'] ) ),
			'transitMin'       => absint( $settings['transit_min'] ),
			'transitMax'       => absint( $settings['transit_max'] ),
			'saturdayDelivery' => ! empty( $settings['saturday_delivery'] ),
			'showSeconds'      => ! empty( $settings['show_seconds'] ),
			'utcOffsetMinutes' => (int) $calc['utc_offset_minutes'],
			'locale'           => str_replace( '_', '-', get_locale() ),
			'tplToday'         => $tpl_today,
			'tplNext'          => $tpl_next,
			'tplDelivery'      => $tpl_deliv,
			'tomorrowLabel'    => __( 'tomorrow', 'moje-shipcutoff-for-woocommerce' ),
		);

		ob_start();
		?>
		<div class="moje-sc-box" style="--moje-sc-accent:<?php echo esc_attr( $accent ); ?>;" data-moje-sc="<?php echo esc_attr( wp_json_encode( $client_cfg ) ); ?>">
			<div class="moje-sc-icon" aria-hidden="true">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<rect x="1" y="3" width="15" height="13" rx="2" />
					<polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
					<circle cx="5.5" cy="18.5" r="2.5" />
					<circle cx="18.5" cy="18.5" r="2.5" />
				</svg>
			</div>
			<div class="moje-sc-body">
				<div class="moje-sc-headline">
					<?php
					echo wp_kses(
						$headline_html,
						array(
							'strong' => array(
								'class' => array(),
							),
						)
					);
					?>
				</div>
				<div class="moje-sc-sub">
					<span class="moje-sc-dot" aria-hidden="true"></span>
					<span class="moje-sc-delivery-text">
						<?php
						echo wp_kses(
							$delivery_html,
							array(
								'strong' => array(
									'class' => array(),
								),
							)
						);
						?>
					</span>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
