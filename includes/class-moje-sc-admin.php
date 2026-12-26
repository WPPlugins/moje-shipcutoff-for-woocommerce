<?php
/**
 * Admin settings page with Live Interactive Preview under shared WP.moje.top hub.
 *
 * @package Moje_ShipCutoff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Moje_SC_Admin {

	/**
	 * Register admin hooks (zero translated calls on plugins_loaded).
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MOJE_SC_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add Settings link on Plugins screen.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=moje-shipcutoff-for-woocommerce' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'moje-shipcutoff-for-woocommerce' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Register shared WP.moje.top top-level menu and ShipCutoff submenu.
	 */
	public static function register_menu() {
		if ( empty( $GLOBALS['admin_page_hooks']['moje-top'] ) ) {
			$svg      = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
				. '<path d="M27 26L8 48L27 72H39L21 48L35 34Z" fill="#cbd5e1"/>'
				. '<path d="M27 26H38L50 42L62 26H73L92 48L73 72H61L79 48L66 35L50 56L34 35Z" fill="#3b82f6"/>'
				. '</svg>';
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			$svg_icon = 'data:image/svg+xml;base64,' . base64_encode( $svg );
			add_menu_page(
				'WP.moje.top',
				'WP.moje.top',
				'manage_options',
				'moje-top',
				'__return_null',
				$svg_icon,
				58
			);
		}

		add_submenu_page(
			'moje-top',
			__( 'Moje ShipCutoff for WooCommerce', 'moje-shipcutoff-for-woocommerce' ),
			__( 'ShipCutoff', 'moje-shipcutoff-for-woocommerce' ),
			'manage_options',
			'moje-shipcutoff-for-woocommerce',
			array( __CLASS__, 'render_settings_page' )
		);

		remove_submenu_page( 'moje-top', 'moje-top' );
	}

	/**
	 * Register plugin settings with strict sanitization.
	 */
	public static function register_settings() {
		register_setting(
			'moje_sc_settings_group',
			MOJE_SC_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize settings before saving to wp_options.
	 *
	 * @param mixed $input Raw POST input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		list( $cut_h, $cut_m ) = Moje_SC_Calculator::parse_cutoff( (string) ( $input['cutoff_time'] ?? '14:00' ) );
		$cutoff_clean          = sprintf( '%02d:%02d', $cut_h, $cut_m );

		$raw_days = isset( $input['shipping_days'] ) && is_array( $input['shipping_days'] ) ? $input['shipping_days'] : array( 1, 2, 3, 4, 5 );
		$days     = array();
		foreach ( $raw_days as $d ) {
			$di = absint( $d );
			if ( $di >= 1 && $di <= 7 ) {
				$days[] = $di;
			}
		}
		$days = array_values( array_unique( $days ) );
		if ( empty( $days ) ) {
			$days = array( 1, 2, 3, 4, 5 );
		}

		$transit_min = max( 0, min( 30, absint( $input['transit_min'] ?? 1 ) ) );
		$transit_max = max( $transit_min, min( 30, absint( $input['transit_max'] ?? 2 ) ) );

		$allowed_placements = array( 'above_add_to_cart', 'below_add_to_cart', 'manual' );
		$placement          = isset( $input['placement'] ) ? sanitize_key( (string) $input['placement'] ) : 'below_add_to_cart';
		if ( ! in_array( $placement, $allowed_placements, true ) ) {
			$placement = 'below_add_to_cart';
		}

		$palette = moje_sc_get_accent_palette();
		$accent  = isset( $input['accent_color'] ) ? sanitize_hex_color( (string) $input['accent_color'] ) : '#12b76a';
		if ( ! $accent || ! isset( $palette[ $accent ] ) ) {
			$accent = '#12b76a';
		}

		$headline_today = sanitize_text_field( (string) ( $input['headline_today'] ?? '' ) );
		$headline_next  = sanitize_text_field( (string) ( $input['headline_next'] ?? '' ) );
		$delivery_label = sanitize_text_field( (string) ( $input['delivery_label'] ?? '' ) );

		if ( '' === $headline_today ) {
			$headline_today = __( 'Order within {countdown} for same-day dispatch!', 'moje-shipcutoff-for-woocommerce' );
		}
		if ( '' === $headline_next ) {
			$headline_next = __( 'Order within {countdown} for dispatch on {dispatch_day}.', 'moje-shipcutoff-for-woocommerce' );
		}
		if ( '' === $delivery_label ) {
			$delivery_label = __( 'Estimated delivery: {delivery_range}', 'moje-shipcutoff-for-woocommerce' );
		}

		return array(
			'enabled'           => ! empty( $input['enabled'] ) ? 1 : 0,
			'cutoff_time'       => $cutoff_clean,
			'shipping_days'     => $days,
			'transit_min'       => $transit_min,
			'transit_max'       => $transit_max,
			'saturday_delivery' => ! empty( $input['saturday_delivery'] ) ? 1 : 0,
			'placement'         => $placement,
			'hide_out_of_stock' => ! empty( $input['hide_out_of_stock'] ) ? 1 : 0,
			'hide_virtual'      => ! empty( $input['hide_virtual'] ) ? 1 : 0,
			'show_seconds'      => ! empty( $input['show_seconds'] ) ? 1 : 0,
			'accent_color'      => $accent,
			'headline_today'    => $headline_today,
			'headline_next'     => $headline_next,
			'delivery_label'    => $delivery_label,
		);
	}

	/**
	 * Enqueue admin CSS/JS strictly on our own settings page.
	 *
	 * @param string $hook Current admin hook.
	 */
	public static function enqueue_assets( $hook ) {
		$suffix = '_page_moje-shipcutoff-for-woocommerce';
		if ( substr( (string) $hook, -strlen( $suffix ) ) !== $suffix ) {
			return;
		}

		wp_enqueue_style(
			'moje-sc-frontend',
			MOJE_SC_PLUGIN_URL . 'assets/shipcutoff.css',
			array(),
			MOJE_SC_VERSION
		);

		wp_enqueue_style(
			'moje-sc-admin',
			MOJE_SC_PLUGIN_URL . 'assets/admin.css',
			array( 'moje-sc-frontend' ),
			MOJE_SC_VERSION
		);

		wp_enqueue_script(
			'moje-sc-frontend',
			MOJE_SC_PLUGIN_URL . 'assets/shipcutoff.js',
			array(),
			MOJE_SC_VERSION,
			true
		);

		wp_enqueue_script(
			'moje-sc-admin',
			MOJE_SC_PLUGIN_URL . 'assets/admin.js',
			array( 'moje-sc-frontend' ),
			MOJE_SC_VERSION,
			true
		);

		$tz  = wp_timezone();
		$now = new DateTimeImmutable( 'now', $tz );

		wp_localize_script(
			'moje-sc-admin',
			'mojeSCAdmin',
			array(
				'utcOffsetMinutes' => (int) round( $tz->getOffset( $now ) / 60 ),
				'locale'           => str_replace( '_', '-', get_locale() ),
				'tomorrowLabel'    => __( 'tomorrow', 'moje-shipcutoff-for-woocommerce' ),
			)
		);
	}

	/**
	 * Render settings page with sticky Live Interactive Preview.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = moje_sc_get_settings();
		$palette  = moje_sc_get_accent_palette();
		$logo_url = MOJE_SC_PLUGIN_URL . 'assets/moje-top-logo.png';
		$icon_url = MOJE_SC_PLUGIN_URL . 'assets/icon.png';
		$tz_str   = wp_timezone_string();

		$weekdays = array(
			1 => __( 'Mon', 'moje-shipcutoff-for-woocommerce' ),
			2 => __( 'Tue', 'moje-shipcutoff-for-woocommerce' ),
			3 => __( 'Wed', 'moje-shipcutoff-for-woocommerce' ),
			4 => __( 'Thu', 'moje-shipcutoff-for-woocommerce' ),
			5 => __( 'Fri', 'moje-shipcutoff-for-woocommerce' ),
			6 => __( 'Sat', 'moje-shipcutoff-for-woocommerce' ),
			7 => __( 'Sun', 'moje-shipcutoff-for-woocommerce' ),
		);
		?>
		<div class="wrap moje-sc-wrap">
			<div class="moje-sc-header">
				<div class="moje-sc-title-row">
					<img src="<?php echo esc_url( $icon_url ); ?>" alt="Moje ShipCutoff" class="moje-sc-plugin-icon" width="44" height="44" />
					<div>
						<h1>
							<?php esc_html_e( 'Moje ShipCutoff for WooCommerce', 'moje-shipcutoff-for-woocommerce' ); ?>
							<span class="moje-sc-ver">v<?php echo esc_html( MOJE_SC_VERSION ); ?></span>
						</h1>
						<p class="moje-sc-subtitle">
							<?php esc_html_e( 'Cache-safe live shipping cut-off countdown and estimated delivery dates for WooCommerce product pages.', 'moje-shipcutoff-for-woocommerce' ); ?>
						</p>
					</div>
				</div>
				<a href="https://wp.moje.top" target="_blank" rel="noopener noreferrer" class="moje-sc-brand-pill">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="WP.moje.top" width="22" height="22" />
					<span>WP.moje.top</span>
				</a>
			</div>

			<?php settings_errors(); ?>

			<div class="moje-sc-grid">
				<form method="post" action="options.php" class="moje-sc-card" id="moje-sc-form">
					<?php settings_fields( 'moje_sc_settings_group' ); ?>

					<h2><?php esc_html_e( 'Dispatch Schedule', 'moje-shipcutoff-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Countdown', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" id="moje-sc-enabled" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> />
									<?php esc_html_e( 'Show shipping cut-off and estimated delivery widget on WooCommerce products', 'moje-shipcutoff-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="moje-sc-cutoff"><?php esc_html_e( 'Daily Cut-Off Time', 'moje-shipcutoff-for-woocommerce' ); ?></label></th>
							<td>
								<input type="time" id="moje-sc-cutoff" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[cutoff_time]" value="<?php echo esc_attr( (string) $settings['cutoff_time'] ); ?>" />
								<p class="description">
									<?php
									printf(
										/* translators: %s: WordPress site timezone string */
										esc_html__( 'Orders placed before this time ship the same business day. Store timezone: %s.', 'moje-shipcutoff-for-woocommerce' ),
										'<code>' . esc_html( $tz_str ? $tz_str : 'UTC' ) . '</code>'
									);
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Shipping Days', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<div class="moje-sc-days">
									<?php foreach ( $weekdays as $num => $label ) : ?>
										<label class="moje-sc-day-pill">
											<input type="checkbox" class="moje-sc-day-cb" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[shipping_days][]" value="<?php echo esc_attr( (string) $num ); ?>" <?php checked( in_array( $num, (array) $settings['shipping_days'], true ) ); ?> />
											<span><?php echo esc_html( $label ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Courier Transit Time', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<div class="moje-sc-transit-row">
									<label>
										<?php esc_html_e( 'Min:', 'moje-shipcutoff-for-woocommerce' ); ?>
										<input type="number" id="moje-sc-tmin" min="0" max="30" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[transit_min]" value="<?php echo esc_attr( (string) absint( $settings['transit_min'] ) ); ?>" class="small-text" />
									</label>
									<label>
										<?php esc_html_e( 'Max:', 'moje-shipcutoff-for-woocommerce' ); ?>
										<input type="number" id="moje-sc-tmax" min="0" max="30" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[transit_max]" value="<?php echo esc_attr( (string) absint( $settings['transit_max'] ) ); ?>" class="small-text" />
									</label>
									<span><?php esc_html_e( 'business days', 'moje-shipcutoff-for-woocommerce' ); ?></span>
								</div>
								<label style="display:inline-block;margin-top:8px;">
									<input type="checkbox" id="moje-sc-sat" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[saturday_delivery]" value="1" <?php checked( ! empty( $settings['saturday_delivery'] ) ); ?> />
									<?php esc_html_e( 'Include Saturday as a courier delivery day', 'moje-shipcutoff-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<hr />

					<h2><?php esc_html_e( 'Display & Appearance', 'moje-shipcutoff-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="moje-sc-placement"><?php esc_html_e( 'Product Page Placement', 'moje-shipcutoff-for-woocommerce' ); ?></label></th>
							<td>
								<select id="moje-sc-placement" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[placement]">
									<option value="below_add_to_cart" <?php selected( $settings['placement'], 'below_add_to_cart' ); ?>><?php esc_html_e( 'Below Add to Cart button (Recommended)', 'moje-shipcutoff-for-woocommerce' ); ?></option>
									<option value="above_add_to_cart" <?php selected( $settings['placement'], 'above_add_to_cart' ); ?>><?php esc_html_e( 'Above Add to Cart button', 'moje-shipcutoff-for-woocommerce' ); ?></option>
									<option value="manual" <?php selected( $settings['placement'], 'manual' ); ?>><?php esc_html_e( 'Manual only — shortcode or Gutenberg block', 'moje-shipcutoff-for-woocommerce' ); ?></option>
								</select>
								<div class="moje-sc-copy-inline" id="moje-sc-manual-copy"<?php echo 'manual' !== (string) $settings['placement'] ? ' style="display:none;"' : ''; ?>>
									<input type="text" class="moje-sc-copy-input" value="[moje_shipcutoff]" readonly aria-label="<?php esc_attr_e( 'Shortcode', 'moje-shipcutoff-for-woocommerce' ); ?>" />
									<button type="button" class="button moje-sc-copy-btn" data-copy="[moje_shipcutoff]" data-copied="<?php esc_attr_e( 'Copied!', 'moje-shipcutoff-for-woocommerce' ); ?>">
										<?php esc_html_e( 'Copy Shortcode', 'moje-shipcutoff-for-woocommerce' ); ?>
									</button>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Product Visibility', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<label style="display:block;margin-bottom:6px;">
									<input type="checkbox" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[hide_out_of_stock]" value="1" <?php checked( ! empty( $settings['hide_out_of_stock'] ) ); ?> />
									<?php esc_html_e( 'Hide automatically on Out-of-Stock products', 'moje-shipcutoff-for-woocommerce' ); ?>
								</label>
								<label style="display:block;">
									<input type="checkbox" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[hide_virtual]" value="1" <?php checked( ! empty( $settings['hide_virtual'] ) ); ?> />
									<?php esc_html_e( 'Hide automatically on Virtual / Downloadable products', 'moje-shipcutoff-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Live Seconds', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" id="moje-sc-seconds" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[show_seconds]" value="1" <?php checked( ! empty( $settings['show_seconds'] ) ); ?> />
									<?php esc_html_e( 'Show ticking seconds in the countdown (e.g. 2h 14m 08s)', 'moje-shipcutoff-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Accent Color', 'moje-shipcutoff-for-woocommerce' ); ?></th>
							<td>
								<div class="moje-sc-swatches">
									<?php foreach ( $palette as $hex => $label ) : ?>
										<label class="moje-sc-swatch<?php echo $settings['accent_color'] === $hex ? ' is-active' : ''; ?>">
											<input type="radio" class="moje-sc-accent-radio" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[accent_color]" value="<?php echo esc_attr( $hex ); ?>" <?php checked( $settings['accent_color'], $hex ); ?> />
											<span class="moje-sc-swatch-dot" style="background:<?php echo esc_attr( $hex ); ?>;"></span>
											<span><?php echo esc_html( $label ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="moje-sc-tpl-today"><?php esc_html_e( 'Same-Day Headline', 'moje-shipcutoff-for-woocommerce' ); ?></label></th>
							<td>
								<input type="text" id="moje-sc-tpl-today" class="large-text" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[headline_today]" value="<?php echo esc_attr( (string) $settings['headline_today'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Use {countdown} where the live timer should appear.', 'moje-shipcutoff-for-woocommerce' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="moje-sc-tpl-next"><?php esc_html_e( 'Next-Day Headline', 'moje-shipcutoff-for-woocommerce' ); ?></label></th>
							<td>
								<input type="text" id="moje-sc-tpl-next" class="large-text" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[headline_next]" value="<?php echo esc_attr( (string) $settings['headline_next'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Use {countdown} and {dispatch_day} placeholders.', 'moje-shipcutoff-for-woocommerce' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="moje-sc-tpl-deliv"><?php esc_html_e( 'Delivery Estimate Line', 'moje-shipcutoff-for-woocommerce' ); ?></label></th>
							<td>
								<input type="text" id="moje-sc-tpl-deliv" class="large-text" name="<?php echo esc_attr( MOJE_SC_OPTION_KEY ); ?>[delivery_label]" value="<?php echo esc_attr( (string) $settings['delivery_label'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Use {delivery_range} for the calculated arrival dates.', 'moje-shipcutoff-for-woocommerce' ); ?></p>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save ShipCutoff Settings', 'moje-shipcutoff-for-woocommerce' ) ); ?>
				</form>

				<div class="moje-sc-card moje-sc-preview-card">
					<h2><?php esc_html_e( 'Live Product Preview', 'moje-shipcutoff-for-woocommerce' ); ?></h2>
					<p class="description" style="margin-bottom:14px;">
						<?php esc_html_e( 'Updates instantaneously as you adjust the cut-off time, shipping days, transit time, accent color, or texts.', 'moje-shipcutoff-for-woocommerce' ); ?>
					</p>
					<div class="moje-sc-mock-product">
						<div class="moje-sc-mock-title"><?php esc_html_e( 'Sample WooCommerce Product', 'moje-shipcutoff-for-woocommerce' ); ?></div>
						<div class="moje-sc-mock-price">$79.00</div>
						<div class="moje-sc-mock-btn"><?php esc_html_e( 'Add to cart', 'moje-shipcutoff-for-woocommerce' ); ?></div>
						<div id="moje-sc-live-preview">
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							echo Moje_SC_Frontend::render_widget_html( true );
							?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
