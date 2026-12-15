<?php
// This template is include()d from inside a class method, so the variables
// below are function-scoped, not globals. PHPCS analyses the file in isolation
// and cannot see that, hence the false positives.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Agents OS tab body.
 *
 * Promotes Agents OS: a hero with the coupon offer and an illustration of ALP
 * connected to Agents OS over MCP, four feature cards, example prompts and a
 * How It Works strip. The call to action follows the connector's state:
 * missing -> install, installed -> activate, active -> open Agents OS.
 *
 * @package Advanced_Local_Pickup_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── Agents OS state ────────────────────────────────────────────────────────
// The shared agent bridge is the check Agents OS documents for other plugins;
// its own helper function is the fallback.
$alp_aos_active = false;
if ( class_exists( '\ZoremAgentBridge\V1\Bridge' ) && method_exists( '\ZoremAgentBridge\V1\Bridge', 'features' ) ) {
	try {
		$alp_aos_active = (bool) \ZoremAgentBridge\V1\Bridge::features()->has( 'agent-os.core' );
	} catch ( \Throwable $alp_aos_error ) {
		unset( $alp_aos_error );
	}
}
if ( ! $alp_aos_active ) {
	$alp_aos_active = function_exists( 'ai_agent_os_is_running' ) && ai_agent_os_is_running();
}

$alp_aos_pro_active = $alp_aos_active && defined( 'AI_AGENT_OS_FILE' ) && 'ai-agent-os-pro.php' === basename( (string) AI_AGENT_OS_FILE );
$alp_aos_installed  = $alp_aos_active
	|| file_exists( WP_PLUGIN_DIR . '/ai-agent-os-pro/ai-agent-os-pro.php' )
	|| file_exists( WP_PLUGIN_DIR . '/zorem-ai-agent-connector/zorem-ai-agent-connector.php' );

// Whether this screen belongs to ALP PRO (the view is shared by the free and PRO plugins).
$alp_aos_host_is_pro = class_exists( 'Zorem_Local_Pickup_Pro' ) || class_exists( 'Advanced_local_pickup_PRO' );

/**
 * Filter the Agents OS offer shown on the Agents OS tab.
 *
 * @param array $offer coupon (string), discount (int, percent), url (string).
 */
$alp_aos_offer_defaults = array(
	'coupon'   => 'AOS20',
	'discount' => 20,
	'url'      => 'https://www.zorem.com/product/agents-os/',
);
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Plugin's established alp_ hook prefix.
$alp_aos_offer = wp_parse_args( (array) apply_filters( 'alp_agents_os_offer', $alp_aos_offer_defaults ), $alp_aos_offer_defaults );

$alp_aos_buy_url = add_query_arg(
	array(
		'utm_source'   => $alp_aos_host_is_pro ? 'alp-pro' : 'alp-free',
		'utm_medium'   => 'in-plugin',
		'utm_campaign' => 'agents-os',
		'utm_content'  => 'agents-os-tab',
	),
	$alp_aos_offer['url']
);

$alp_aos_wporg_url = 'https://wordpress.org/plugins/zorem-ai-agent-connector/';

/* translators: %d: discount percentage, e.g. 20. */
$alp_aos_discount_label = sprintf( __( '%d%% OFF', 'advanced-local-pickup-for-woocommerce' ), (int) $alp_aos_offer['discount'] );

/* translators: %s: coupon code, e.g. AOS20. */
$alp_aos_copy_label = sprintf( __( 'Copy coupon code %s', 'advanced-local-pickup-for-woocommerce' ), $alp_aos_offer['coupon'] );

// ─── State-aware call to action ─────────────────────────────────────────────
$alp_aos_connected_text = '';
$alp_aos_show_coupon    = true;
$alp_aos_secondary      = null;

if ( $alp_aos_pro_active ) {
	$alp_aos_connected_text = __( 'Agents OS PRO is connected to this store.', 'advanced-local-pickup-for-woocommerce' );
	$alp_aos_show_coupon    = false;
	$alp_aos_primary        = array(
		'label'    => __( 'Open Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'admin.php?page=ai-agent-os' ),
		'icon'     => 'sparkles',
		'external' => false,
	);
} elseif ( $alp_aos_active ) {
	$alp_aos_connected_text = __( 'Agents OS is connected to this store.', 'advanced-local-pickup-for-woocommerce' );
	$alp_aos_primary        = array(
		'label'    => __( 'Open Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'admin.php?page=ai-agent-os' ),
		'icon'     => 'sparkles',
		'external' => false,
	);
	$alp_aos_secondary      = array(
		'label'    => __( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'external' => true,
	);
} elseif ( $alp_aos_installed ) {
	$alp_aos_primary   = array(
		'label'    => __( 'Activate Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'plugins.php' ),
		'icon'     => 'zap',
		'external' => false,
	);
	$alp_aos_secondary = array(
		'label'    => __( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'external' => true,
	);
} else {
	$alp_aos_primary   = array(
		'label'    => __( 'Get Agents OS Now', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'icon'     => 'cart',
		'external' => true,
	);
	$alp_aos_secondary = array(
		'label'    => __( 'Install the free connector', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_wporg_url,
		'external' => true,
	);
}

$alp_aos_features = array(
	array(
		'icon'  => 'sparkles',
		'tone'  => 'tint',
		'title' => __( 'Manage Local Pickup with AI Agents', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'See which orders are ready for collection, look up pickup locations and hours, and take pickup actions using natural language.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon'  => 'mcp',
		'tone'  => 'indigo',
		'title' => __( 'Use via MCP (Model Context Protocol)', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Connect Advanced Local Pickup to AI apps like ChatGPT, Claude, or Grok using MCP for a seamless experience.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon'  => 'settings',
		'tone'  => 'periwinkle',
		'title' => __( 'Automate Pickup Workflows', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Let agents watch the pickup queue, prepare daily collection lists and keep order statuses moving.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon'  => 'zap',
		'tone'  => 'deep',
		'title' => __( 'Work Inside Your Workflow', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Let AI agents handle local pickup tasks alongside your other WooCommerce operations.', 'advanced-local-pickup-for-woocommerce' ),
	),
);

$alp_aos_prompts = $alp_aos_host_is_pro
	? array(
		__( '"Which orders are ready for pickup at our main store?"', 'advanced-local-pickup-for-woocommerce' ),
		__( '"Mark order #1234 as picked up"', 'advanced-local-pickup-for-woocommerce' ),
		__( '"What pickup appointments are scheduled for today?"', 'advanced-local-pickup-for-woocommerce' ),
	)
	: array(
		__( '"Which orders are ready for pickup?"', 'advanced-local-pickup-for-woocommerce' ),
		__( '"What are our pickup hours and address?"', 'advanced-local-pickup-for-woocommerce' ),
		__( '"Is the Ready for Pickup email enabled?"', 'advanced-local-pickup-for-woocommerce' ),
	);

$alp_aos_steps = array(
	array(
		'icon' => 'download',
		'line' => __( 'Install', 'advanced-local-pickup-for-woocommerce' ),
		'sub'  => __( 'Agents OS', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon' => 'layers',
		'line' => __( 'Enable', 'advanced-local-pickup-for-woocommerce' ),
		'sub'  => __( 'ALP Ability', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon' => 'link',
		'line' => __( 'Connect via', 'advanced-local-pickup-for-woocommerce' ),
		'sub'  => __( 'MCP', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon' => 'sparkles',
		'line' => __( 'Use AI Agents to', 'advanced-local-pickup-for-woocommerce' ),
		'sub'  => __( 'manage pickup', 'advanced-local-pickup-for-woocommerce' ),
	),
);

// Inline Lucide icons (same pattern as the other ALP views).
$alp_aos_icon = function ( $name, $size = 24 ) {
	$paths = array(
		'sparkles' => '<path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/>',
		'rocket'   => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'cart'     => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'mcp'      => '<circle cx="12" cy="12" r="2.5"/><circle cx="4" cy="5" r="2"/><circle cx="20" cy="5" r="2"/><circle cx="4" cy="19" r="2"/><circle cx="20" cy="19" r="2"/><path d="M5.6 6.4l4.6 4M18.4 6.4l-4.6 4M5.6 17.6l4.6-4M18.4 17.6l-4.6-4"/>',
		'store'    => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'zap'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
		'layers'   => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
		'message'  => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
	);
	$d = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	return '<svg class="zui-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};

$alp_aos_print_html = function ( $html ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Callers pass SVG built from constant markup with no user input; wp_kses_post would strip required SVG attributes.
	echo $html;
};

// Decorative robot for the hero illustration (constant markup).
$alp_aos_robot = '<svg class="alp-aos-robot" viewBox="0 0 210 300" fill="none" aria-hidden="true">'
	. '<defs><linearGradient id="alp-aos-robot-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#E0E3FD"/></linearGradient>'
	. '<linearGradient id="alp-aos-robot-visor" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1E1B4B"/><stop offset="1" stop-color="#2E2A6B"/></linearGradient></defs>'
	. '<ellipse cx="105" cy="290" rx="70" ry="8" fill="#818CF8" opacity=".35"/>'
	. '<line x1="52" y1="38" x2="44" y2="10" stroke="#818CF8" stroke-width="4" stroke-linecap="round"/><circle cx="43" cy="8" r="7" fill="#4F46E5"/>'
	. '<rect x="22" y="30" width="166" height="128" rx="56" fill="url(#alp-aos-robot-body)" stroke="#E0E3FD" stroke-width="2"/>'
	. '<rect x="14" y="70" width="22" height="48" rx="11" fill="#818CF8"/><rect x="174" y="70" width="22" height="48" rx="11" fill="#818CF8"/>'
	. '<rect x="44" y="56" width="122" height="78" rx="36" fill="url(#alp-aos-robot-visor)"/>'
	. '<path d="M72 98c4-12 18-12 22 0" stroke="#818CF8" stroke-width="7" stroke-linecap="round"/><path d="M118 98c4-12 18-12 22 0" stroke="#818CF8" stroke-width="7" stroke-linecap="round"/>'
	. '<path d="M92 112c8 8 20 8 28 0" stroke="#818CF8" stroke-width="5" stroke-linecap="round"/>'
	. '<rect x="52" y="164" width="106" height="98" rx="40" fill="url(#alp-aos-robot-body)" stroke="#E0E3FD" stroke-width="2"/>'
	. '<rect x="86" y="196" width="40" height="34" rx="9" fill="#4F46E5"/>'
	. '<path d="M97 222l5-14 5 14M99 217h6M113 208v14" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
	. '<rect x="30" y="182" width="26" height="56" rx="13" fill="#E0E3FD" transform="rotate(14 43 210)"/>'
	. '<path d="M150 186c16-10 34-28 46-48" stroke="#E0E3FD" stroke-width="24" stroke-linecap="round"/>'
	. '<circle cx="198" cy="132" r="13" fill="#FFFFFF" stroke="#E0E3FD" stroke-width="2"/>'
	. '</svg>';

$alp_aos_sparks = '<svg class="alp-aos-ticket__sparks" width="48" height="44" viewBox="0 0 48 44" fill="none" stroke="#818CF8" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M6 4l4 12"/><path d="M22 14l10-8"/><path d="M20 30l18-4"/></svg>';

$alp_aos_step_arrow = '<svg class="alp-aos-how__arrow" width="30" height="16" viewBox="0 0 30 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 8h26"/><path d="m21 2 6 6-6 6"/></svg>';
?>
<div class="alp-aos-page">

	<section class="alp-aos-hero">
		<div class="alp-aos-hero__copy">
			<span class="alp-aos-chip">
				<?php $alp_aos_print_html( $alp_aos_icon( 'rocket', 20 ) ); ?>
				<?php esc_html_e( 'Agents OS', 'advanced-local-pickup-for-woocommerce' ); ?>
			</span>
			<h2 class="alp-aos-hero__title"><?php esc_html_e( 'Supercharge Local Pickup with Agents OS', 'advanced-local-pickup-for-woocommerce' ); ?></h2>
			<p class="alp-aos-hero__text"><?php esc_html_e( 'Connect Advanced Local Pickup with Agents OS and use powerful AI agents via MCP to manage pickup orders, locations and fulfillment in WooCommerce.', 'advanced-local-pickup-for-woocommerce' ); ?></p>

			<?php if ( '' !== $alp_aos_connected_text ) : ?>
				<p class="alp-aos-connected">
					<?php $alp_aos_print_html( $alp_aos_icon( 'check', 16 ) ); ?>
					<?php echo esc_html( $alp_aos_connected_text ); ?>
				</p>
			<?php endif; ?>

			<?php if ( $alp_aos_show_coupon ) : ?>
				<button type="button" class="alp-aos-ticket" data-alp-copy="<?php echo esc_attr( $alp_aos_offer['coupon'] ); ?>" aria-label="<?php echo esc_attr( $alp_aos_copy_label ); ?>">
					<span class="alp-aos-ticket__code">
						<span class="alp-aos-ticket__label"><?php esc_html_e( 'Use Coupon Code', 'advanced-local-pickup-for-woocommerce' ); ?></span>
						<span class="alp-aos-ticket__value"><?php echo esc_html( $alp_aos_offer['coupon'] ); ?></span>
					</span>
					<span class="alp-aos-ticket__off"><span><?php echo esc_html( $alp_aos_discount_label ); ?></span></span>
					<span class="alp-aos-ticket__copied"><?php esc_html_e( 'Copied!', 'advanced-local-pickup-for-woocommerce' ); ?></span>
					<?php $alp_aos_print_html( $alp_aos_sparks ); ?>
				</button>
			<?php endif; ?>

			<div class="alp-aos-cta-row">
				<a class="alp-aos-cta" href="<?php echo esc_url( $alp_aos_primary['url'] ); ?>"<?php echo $alp_aos_primary['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
					<?php $alp_aos_print_html( $alp_aos_icon( $alp_aos_primary['icon'], 20 ) ); ?>
					<?php echo esc_html( $alp_aos_primary['label'] ); ?>
					<?php $alp_aos_print_html( $alp_aos_icon( 'arrow', 18 ) ); ?>
				</a>
				<?php if ( null !== $alp_aos_secondary ) : ?>
					<a class="alp-aos-cta alp-aos-cta--ghost" href="<?php echo esc_url( $alp_aos_secondary['url'] ); ?>"<?php echo $alp_aos_secondary['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
						<?php echo esc_html( $alp_aos_secondary['label'] ); ?>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( $alp_aos_show_coupon ) : ?>
				<p class="alp-aos-cta-note"><?php esc_html_e( 'Click the coupon to copy it, then apply it at checkout.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
			<?php endif; ?>
		</div>

		<div class="alp-aos-art" aria-hidden="true">
			<span class="alp-aos-art__dash"></span>
			<span class="alp-aos-art__mcp">
				<?php $alp_aos_print_html( $alp_aos_icon( 'mcp', 30 ) ); ?>
				<?php esc_html_e( 'MCP', 'advanced-local-pickup-for-woocommerce' ); ?>
			</span>
			<div class="alp-aos-laptop">
				<div class="alp-aos-laptop__screen">
					<div class="alp-aos-laptop__inner">
						<span class="alp-aos-laptop__dots"><i></i><i></i><i></i></span>
						<div class="alp-aos-laptop__pair">
							<span class="alp-aos-tile">
								<span class="alp-aos-tile__icon alp-aos-tile__icon--alp"><?php $alp_aos_print_html( $alp_aos_icon( 'store', 30 ) ); ?></span>
								<?php esc_html_e( 'ALP', 'advanced-local-pickup-for-woocommerce' ); ?>
							</span>
							<span class="alp-aos-laptop__link"><?php $alp_aos_print_html( $alp_aos_icon( 'link', 22 ) ); ?></span>
							<span class="alp-aos-tile">
								<span class="alp-aos-tile__icon alp-aos-tile__icon--aos"><?php $alp_aos_print_html( $alp_aos_icon( 'sparkles', 28 ) ); ?></span>
								<?php esc_html_e( 'Agents OS', 'advanced-local-pickup-for-woocommerce' ); ?>
							</span>
						</div>
					</div>
				</div>
				<div class="alp-aos-laptop__base"></div>
			</div>
			<?php $alp_aos_print_html( $alp_aos_robot ); ?>
		</div>
	</section>

	<h3 class="alp-aos-features__title"><?php esc_html_e( 'What You Can Do with Agents OS + Local Pickup', 'advanced-local-pickup-for-woocommerce' ); ?></h3>
	<div class="alp-aos-features">
		<?php foreach ( $alp_aos_features as $alp_aos_feature ) : ?>
			<div class="alp-aos-feature">
				<div class="alp-aos-feature__top">
					<span class="alp-aos-feature__icon alp-aos-feature__icon--<?php echo esc_attr( $alp_aos_feature['tone'] ); ?>"><?php $alp_aos_print_html( $alp_aos_icon( $alp_aos_feature['icon'] ) ); ?></span>
					<h4 class="alp-aos-feature__name"><?php echo esc_html( $alp_aos_feature['title'] ); ?></h4>
				</div>
				<p class="alp-aos-feature__text"><?php echo esc_html( $alp_aos_feature['text'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="alp-aos-prompts">
		<h3 class="alp-aos-prompts__title"><?php esc_html_e( 'Try asking', 'advanced-local-pickup-for-woocommerce' ); ?></h3>
		<?php foreach ( $alp_aos_prompts as $alp_aos_prompt ) : ?>
			<span class="alp-aos-prompt">
				<?php $alp_aos_print_html( $alp_aos_icon( 'message', 16 ) ); ?>
				<?php echo esc_html( $alp_aos_prompt ); ?>
			</span>
		<?php endforeach; ?>
	</div>

	<div class="alp-aos-how">
		<h3 class="alp-aos-how__title"><?php esc_html_e( 'How It Works', 'advanced-local-pickup-for-woocommerce' ); ?></h3>
		<?php foreach ( $alp_aos_steps as $alp_aos_index => $alp_aos_step ) : ?>
			<?php
			if ( 0 < $alp_aos_index ) {
				$alp_aos_print_html( $alp_aos_step_arrow );
			}
			?>
			<div class="alp-aos-how__step">
				<span class="alp-aos-how__icon"><?php $alp_aos_print_html( $alp_aos_icon( $alp_aos_step['icon'] ) ); ?></span>
				<span class="alp-aos-how__text"><?php echo esc_html( $alp_aos_step['line'] ); ?><br><?php echo esc_html( $alp_aos_step['sub'] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

</div>

<script>
// Copy the coupon code when the ticket is clicked. No user-facing strings here:
// the "Copied!" label is rendered (translated) in the markup and shown via CSS.
( function () {
	var ticket = document.querySelector( '.alp-aos-ticket[data-alp-copy]' );
	if ( ! ticket ) {
		return;
	}
	ticket.addEventListener( 'click', function () {
		var code = ticket.getAttribute( 'data-alp-copy' );
		var done = function () {
			ticket.classList.add( 'is-copied' );
			setTimeout( function () {
				ticket.classList.remove( 'is-copied' );
			}, 1800 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( code ).then( done );
			return;
		}
		var field = document.createElement( 'textarea' );
		field.value = code;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'absolute';
		field.style.left = '-9999px';
		document.body.appendChild( field );
		field.select();
		try {
			document.execCommand( 'copy' );
			done();
		} catch ( err ) {}
		document.body.removeChild( field );
	} );
} )();
</script>
