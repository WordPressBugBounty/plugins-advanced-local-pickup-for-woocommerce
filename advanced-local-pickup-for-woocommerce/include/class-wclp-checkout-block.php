<?php
/**
 * WooCommerce Checkout Block (Gutenberg) integration loader.
 *
 * Registers the ALP Free blocks integration so the default pickup
 * location details render in the Checkout Block when a pickup shipping
 * method (classic `local_pickup` or the block checkout's native
 * `pickup_location`) is selected.
 *
 * @package Advanced_Local_Pickup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- WCLP_* is the plugin's established class prefix.
class WCLP_Checkout_Block {

	/**
	 * Instance of this class.
	 *
	 * @var object Class Instance
	 */
	private static $instance;

	/**
	 * Get the class instance
	 *
	 * @return WCLP_Checkout_Block
	 */
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_blocks_loaded', array( $this, 'load_checkout_block_integration' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_styles' ) );
	}

	/**
	 * Enqueue the classic-checkout stylesheet for the pickup details row.
	 *
	 * is_checkout() is reliable here because enqueueing happens on the
	 * initial page load; the wc-ajax fragment refresh re-uses the already
	 * loaded stylesheet.
	 *
	 * @return void
	 */
	public function enqueue_checkout_styles() {

		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}

		wp_enqueue_style(
			'wclp-checkout',
			wc_local_pickup()->plugin_dir_url() . 'assets/css/wclp-checkout.css',
			array(),
			wc_local_pickup()->version
		);

		// Match the stacked-box border to the customizer border color used
		// inside the template's own inline styles.
		$border_color = '#e0e0e0';
		if ( isset( wc_local_pickup()->customizer ) && isset( wc_local_pickup()->admin ) ) {
			$settings = wc_local_pickup()->customizer->customize_setting_options_func( 'ready_pickup' );
			if ( isset( $settings['border_color']['default'] ) ) {
				$border_color = wc_local_pickup()->admin->get_option_value_from_array( 'pickup_instruction_customize_settings', 'border_color', $settings['border_color']['default'] );
			}
		}

		wp_add_inline_style( 'wclp-checkout', '.wclp-checkout-pickup-details{--wclp-border-color:' . esc_html( $border_color ) . ';}' );
	}

	/**
	 * Include the integration file and register it with WooCommerce Blocks.
	 *
	 * @return void
	 */
	public function load_checkout_block_integration() {

		$integration_file = wc_local_pickup()->get_plugin_path() . '/include/checkout-block/wclp-blocks-integration.php';

		if ( ! file_exists( $integration_file ) ) {
			return;
		}

		require_once $integration_file;

		add_action(
			'woocommerce_blocks_checkout_block_registration',
			function ( $integration_registry ) {
				if ( class_exists( 'WCLP_Blocks_Integration' ) ) {
					$integration_registry->register( new WCLP_Blocks_Integration() );
				}
			}
		);
	}

	/**
	 * Build the script data payload for the checkout block.
	 *
	 * Renders the default pickup location's instruction box (the same
	 * template shown on the order received page) so the block script only
	 * decides WHEN to show it, never how to format it.
	 *
	 * @return array{hasLocation:bool,instructionHtml:string}
	 */
	public function get_pickup_details_payload() {

		$payload = array(
			'hasLocation'     => false,
			'instructionHtml' => '',
		);

		if ( ! function_exists( 'wc_local_pickup' ) || ! isset( wc_local_pickup()->admin ) ) {
			return $payload;
		}

		$admin = wc_local_pickup()->admin;

		$data = $admin->get_data();
		if ( empty( $data ) ) {
			return $payload;
		}

		$location_id = get_option( 'location_defualt', min( $data )->id );
		$location    = $admin->get_data_byid( $location_id );

		if ( empty( $location ) ) {
			return $payload;
		}

		$country_code = isset( $location->store_country ) ? $location->store_country : get_option( 'woocommerce_default_country' );

		$split_country = explode( ':', (string) $country_code );
		$store_country = isset( $split_country[0] ) ? $split_country[0] : '';
		$store_state   = isset( $split_country[1] ) ? $split_country[1] : '';

		$store_days = ! empty( $location->store_days ) ? unserialize( $location->store_days ) : array();
		$all_days   = array(
			'sunday'    => esc_html__( 'Sunday', 'advanced-local-pickup-for-woocommerce' ),
			'monday'    => esc_html__( 'Monday', 'advanced-local-pickup-for-woocommerce' ),
			'tuesday'   => esc_html__( 'Tuesday', 'advanced-local-pickup-for-woocommerce' ),
			'wednesday' => esc_html__( 'Wednesday', 'advanced-local-pickup-for-woocommerce' ),
			'thursday'  => esc_html__( 'Thursday', 'advanced-local-pickup-for-woocommerce' ),
			'friday'    => esc_html__( 'Friday', 'advanced-local-pickup-for-woocommerce' ),
			'saturday'  => esc_html__( 'Saturday', 'advanced-local-pickup-for-woocommerce' ),
		);
		$w_day      = array_slice( $all_days, get_option( 'start_of_week' ) );
		foreach ( $all_days as $key => $val ) {
			$w_day[ $key ] = $val;
		}
		if ( ! empty( $store_days ) && is_array( $store_days ) ) {
			foreach ( $store_days as $key => $val ) {
				if ( isset( $w_day[ $key ] ) && $w_day[ $key ] ) {
					$w_day[ $key ] = $val;
				}
			}
		}

		$wclp_default_time_format = isset( $location->store_time_format ) ? $location->store_time_format : '24';
		if ( '12' == $wclp_default_time_format ) {
			foreach ( $w_day as $key => $val ) {
				if ( isset( $val['wclp_store_hour'] ) ) {
					$val['wclp_store_hour'] = gmdate( 'g:ia', strtotime( $val['wclp_store_hour'] ) );
				}
				if ( isset( $val['wclp_store_hour_end'] ) ) {
					$val['wclp_store_hour_end'] = gmdate( 'g:ia', strtotime( $val['wclp_store_hour_end'] ) );
				}
				$w_day[ $key ] = $val;
			}
		}

		$template_args = array(
			'w_day'         => $w_day,
			'location'      => $location,
			'store_country' => $store_country,
			'store_state'   => $store_state,
		);

		$local_template = get_stylesheet_directory() . '/woocommerce/emails/pickup-instruction.php';

		ob_start();
		if ( file_exists( $local_template ) && wp_is_writable( $local_template ) ) {
			wc_get_template( 'myaccount/pickup-instruction.php', $template_args, 'advanced-local-pickup-for-woocommerce/', get_stylesheet_directory() . '/woocommerce/' );
		} else {
			wc_get_template( 'myaccount/pickup-instruction.php', $template_args, 'advanced-local-pickup-for-woocommerce/', wc_local_pickup()->get_plugin_path() . '/templates/' );
		}
		$instruction_html = ob_get_clean();

		if ( '' === trim( (string) $instruction_html ) ) {
			return $payload;
		}

		$payload['hasLocation']     = true;
		$payload['instructionHtml'] = $instruction_html;

		return $payload;
	}
}
