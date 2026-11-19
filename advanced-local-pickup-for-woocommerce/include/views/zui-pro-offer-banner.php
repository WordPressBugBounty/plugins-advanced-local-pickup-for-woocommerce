<?php
// This template is include()d from inside a class method, so the variables
// below are function-scoped, not globals. PHPCS analyses the file in isolation
// and cannot see that, hence the false positives.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Black Friday Advanced Local Pickup Pro banner (settings page).
 *
 * Left: dark "Black Friday 40% off ALP PRO" block. Middle: headline and the
 * offer line (coupon, price, terms, end date). Right: the upgrade CTA.
 * Not dismissible. The caller only includes it while the sale is running,
 * so it disappears on its own after the sale ends.
 *
 * @package WooAdvancedLocalPickup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$alp_offer_url = WC_ALP_Admin_Notices_Under_WC_Admin::alp_get_bfcm_url( 'bfcm-settings-banner' );
$alp_offer_pct = rtrim( WC_ALP_Admin_Notices_Under_WC_Admin::BFCM_DISCOUNT, '%' );
?>
<section class="alp-offer alp-offer--bfcm" id="alp-offer-banner" aria-labelledby="alp-offer-title">
	<div class="alp-offer__badge">
		<span class="alp-offer__save"><?php esc_html_e( 'Black Friday', 'advanced-local-pickup-for-woocommerce' ); ?></span>
		<span class="alp-offer__pct"><?php echo esc_html( $alp_offer_pct ); ?><small>%</small></span>
		<span class="alp-offer__on"><?php esc_html_e( 'off ALP PRO', 'advanced-local-pickup-for-woocommerce' ); ?></span>
	</div>

	<div class="alp-offer__body">
		<h3 class="alp-offer__title" id="alp-offer-title"><?php echo esc_html( WC_ALP_Admin_Notices_Under_WC_Admin::alp_get_bfcm_title() ); ?></h3>
		<?php WC_ALP_Admin_Notices_Under_WC_Admin::render_alp_bfcm_meta(); ?>
	</div>

	<div class="alp-offer__action">
		<a class="zui-btn-primary alp-offer__cta" href="<?php echo esc_url( $alp_offer_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( WC_ALP_Admin_Notices_Under_WC_Admin::alp_get_bfcm_button_label() ); ?></a>
	</div>
</section>
