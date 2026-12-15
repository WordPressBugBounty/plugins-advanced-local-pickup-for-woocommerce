<?php
use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

/**
 * ALP Free – WooCommerce Checkout Block Integration.
 *
 * Registers the hand-written (no build step) frontend script and exposes
 * the default pickup location details to it via get_script_data().
 *
 * @package Advanced_Local_Pickup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- WCLP_* is the plugin's established class prefix.
class WCLP_Blocks_Integration implements IntegrationInterface {

	/**
	 * Integration name. Script data is exposed to the block script as
	 * `advanced-local-pickup-for-woocommerce_data` via wc.wcSettings.
	 */
	public function get_name() {
		return 'advanced-local-pickup-for-woocommerce';
	}

	/**
	 * Initialize integration.
	 */
	public function initialize() {
		$this->register_frontend_scripts();
	}

	/**
	 * Register frontend script.
	 */
	private function register_frontend_scripts() {

		wp_register_script(
			'wclp-checkout-block-frontend',
			wc_local_pickup()->plugin_dir_url() . 'assets/js/wclp-checkout-block.js',
			array( 'wc-blocks-checkout', 'wc-settings', 'wp-data', 'wp-element', 'wp-plugins' ),
			wc_local_pickup()->version,
			true
		);
	}

	/**
	 * Frontend script handles.
	 */
	public function get_script_handles() {
		return array( 'wclp-checkout-block-frontend' );
	}

	/**
	 * Editor script handles. The free integration renders through an
	 * auto-inserted slot fill, so no editor block is registered.
	 */
	public function get_editor_script_handles() {
		return array();
	}

	/**
	 * Data exposed to the frontend script.
	 */
	public function get_script_data() {

		if ( isset( wc_local_pickup()->checkout_block ) ) {
			return wc_local_pickup()->checkout_block->get_pickup_details_payload();
		}

		return array(
			'hasLocation'     => false,
			'instructionHtml' => '',
		);
	}
}
