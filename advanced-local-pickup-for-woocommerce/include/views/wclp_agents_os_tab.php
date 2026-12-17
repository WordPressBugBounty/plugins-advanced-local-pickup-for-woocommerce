<?php
// This template is include()d from inside a class method, so the variables
// below are function-scoped, not globals. PHPCS analyses the file in isolation
// and cannot see that, hence the false positives.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Agents OS tab body.
 *
 * The Local Pickup Agent page: a banner introducing the agent with the PRO
 * offer, a how-it-works section, what the agent can and will not do next to a
 * demo conversation, three trust cards and a closing call to action. The calls
 * to action follow the connector's state: missing -> get, installed ->
 * activate, active -> open Agents OS.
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

$alp_aos_plugin_name = $alp_aos_host_is_pro
	? __( 'Advanced Local Pickup PRO', 'advanced-local-pickup-for-woocommerce' )
	: __( 'Advanced Local Pickup for WooCommerce', 'advanced-local-pickup-for-woocommerce' );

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
$alp_aos_docs_url  = 'https://docs.zorem.com/';
$alp_aos_guide_url = 'https://www.zorem.com/agents-os/';

/* translators: %s: coupon code, e.g. AOS20. */
$alp_aos_copy_label = sprintf( __( 'Copy coupon code %s', 'advanced-local-pickup-for-woocommerce' ), $alp_aos_offer['coupon'] );

// ─── State-aware calls to action ────────────────────────────────────────────
$alp_aos_connected_text = '';
$alp_aos_show_offer     = ! $alp_aos_pro_active;

if ( $alp_aos_pro_active ) {
	$alp_aos_connected_text = __( 'Agents OS PRO is connected to this store.', 'advanced-local-pickup-for-woocommerce' );
	$alp_aos_primary        = array(
		'label'    => __( 'Open Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'admin.php?page=ai-agent-os' ),
		'icon'     => 'sparkles',
		'external' => false,
	);
	$alp_aos_secondary      = null;
} elseif ( $alp_aos_active ) {
	$alp_aos_connected_text = __( 'Agents OS is connected to this store.', 'advanced-local-pickup-for-woocommerce' );
	$alp_aos_primary        = array(
		'label'    => __( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'icon'     => '',
		'external' => true,
	);
	$alp_aos_secondary      = array(
		'label'    => __( 'Open Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'admin.php?page=ai-agent-os' ),
		'icon'     => 'sparkles',
		'external' => false,
	);
} elseif ( $alp_aos_installed ) {
	$alp_aos_primary   = array(
		'label'    => __( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'icon'     => '',
		'external' => true,
	);
	$alp_aos_secondary = array(
		'label'    => __( 'Activate Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => admin_url( 'plugins.php' ),
		'icon'     => 'zap',
		'external' => false,
	);
} else {
	$alp_aos_primary   = array(
		'label'    => __( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_buy_url,
		'icon'     => '',
		'external' => true,
	);
	$alp_aos_secondary = array(
		'label'    => __( 'Download free version', 'advanced-local-pickup-for-woocommerce' ),
		'url'      => $alp_aos_wporg_url,
		'icon'     => 'download',
		'external' => true,
	);
}

// ─── Content ────────────────────────────────────────────────────────────────
$alp_aos_steps = array(
	array(
		'title' => __( 'Install Agents OS', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Free from WordPress.org. Agents OS PRO adds an agent for each job, approvals and the Activity Log.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'title' => __( 'Set up the Local Pickup Agent', 'advanced-local-pickup-for-woocommerce' ),
		/* translators: %s: plugin name. */
		'text'  => sprintf( __( 'With Agents OS PRO, the Local Pickup Agent is created for you when %s is active, with only the pickup tools switched on.', 'advanced-local-pickup-for-woocommerce' ), $alp_aos_plugin_name ),
	),
	array(
		'title' => __( 'Connect your AI app', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'On the agent\'s Connect page, add it to Claude, ChatGPT, Grok or Codex. Nothing is connected until you do.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'title' => __( 'Ask in plain words', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Ask what is waiting for pickup, or tell it which order to mark ready.', 'advanced-local-pickup-for-woocommerce' ),
	),
);

// Each row: label, permission chip (view|change), tool slug shown to admins.
$alp_aos_can = array(
	array(
		'label' => __( 'See a summary of your pickup orders', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'view',
		'tool'  => 'advanced-local-pickup-get-pickup-summary',
	),
	array(
		'label' => __( 'List pickup orders', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'view',
		'tool'  => 'advanced-local-pickup-list-pickup-orders',
	),
	array(
		'label' => __( 'See one order\'s pickup details', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'view',
		'tool'  => 'advanced-local-pickup-get-order-pickup-details',
	),
	array(
		'label' => __( 'List your pickup locations', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'view',
		'tool'  => 'advanced-local-pickup-list-pickup-locations',
	),
	array(
		'label' => __( 'Read your pickup settings', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'view',
		'tool'  => 'advanced-local-pickup-get-pickup-settings',
	),
);

if ( $alp_aos_host_is_pro ) {
	$alp_aos_can[] = array(
		'label' => __( 'Mark an order Ready for Pickup', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'change',
		'tool'  => 'advanced-local-pickup-mark-order-ready-for-pickup',
	);
	$alp_aos_can[] = array(
		'label' => __( 'Mark an order Picked Up', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'change',
		'tool'  => 'advanced-local-pickup-mark-order-picked-up',
	);
	$alp_aos_can[] = array(
		'label' => __( 'Update your pickup settings', 'advanced-local-pickup-for-woocommerce' ),
		'level' => 'change',
		'tool'  => 'advanced-local-pickup-update-pickup-settings',
	);
}

$alp_aos_wont = array(
	__( 'Change your pickup locations.', 'advanced-local-pickup-for-woocommerce' ),
	__( 'Refund, cancel or delete orders.', 'advanced-local-pickup-for-woocommerce' ),
	/* translators: [masked] is the literal placeholder shown to agents instead of customer details. */
	__( 'See customer names, emails or phone numbers. They reach the agent as [masked].', 'advanced-local-pickup-for-woocommerce' ),
);
if ( ! $alp_aos_host_is_pro ) {
	array_unshift( $alp_aos_wont, __( 'Mark orders ready or picked up, or change settings. Those tools belong to Advanced Local Pickup PRO.', 'advanced-local-pickup-for-woocommerce' ) );
}

$alp_aos_trust = array(
	array(
		'icon'  => 'eye-off',
		'title' => __( 'Customer details stay masked', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Names, emails, phone numbers and addresses reach the agent as [masked], and the tools still work. You can show or block them per agent.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon'  => 'toggle',
		'title' => __( 'You set the permissions', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Switch any tool off, or lower it to view-only, on the agent\'s Permissions page. Delete and refund tools stay locked until you allow them.', 'advanced-local-pickup-for-woocommerce' ),
	),
	array(
		'icon'  => 'activity',
		'title' => __( 'Every request is logged', 'advanced-local-pickup-for-woocommerce' ),
		'text'  => __( 'Agents OS PRO records each request, change and refusal in plain words, with CSV export.', 'advanced-local-pickup-for-woocommerce' ),
	),
);

// Inline Lucide icons (same pattern as the other Zorem admin views).
$alp_aos_icon = function ( $name, $size = 24 ) {
	$paths = array(
		'sparkles' => '<path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/>',
		'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'cross'    => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
		'zap'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		'copy'     => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
		'eye-off'  => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>',
		'toggle'   => '<rect x="1" y="5" width="22" height="14" rx="7"/><circle cx="16" cy="12" r="3"/>',
		'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
		'plus'     => '<path d="M12 5v14"/><path d="M5 12h14"/>',
		'tool'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
	);
	$d = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	return '<svg class="zui-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};

$alp_aos_print_html = function ( $html ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Callers pass SVG built from constant markup with no user input; wp_kses_post would strip required SVG attributes.
	echo $html;
};

$alp_aos_cta_atts = function ( $alp_aos_btn ) {
	return $alp_aos_btn['external'] ? ' target="_blank" rel="noopener noreferrer"' : '';
};
?>
<div class="alp-aos-page">

	<!-- ─── Banner ─────────────────────────────────────────────────────── -->
	<section class="alp-aos-banner">
		<div class="alp-aos-banner__icons" aria-hidden="true">
			<span class="alp-aos-banner__tile alp-aos-banner__tile--soft"><?php $alp_aos_print_html( $alp_aos_icon( 'pin', 26 ) ); ?></span>
			<span class="alp-aos-banner__plus"><?php $alp_aos_print_html( $alp_aos_icon( 'plus', 16 ) ); ?></span>
			<span class="alp-aos-banner__tile alp-aos-banner__tile--solid"><?php $alp_aos_print_html( $alp_aos_icon( 'sparkles', 26 ) ); ?></span>
		</div>
		<div class="alp-aos-banner__copy">
			<div class="alp-aos-banner__chips">
				<span class="alp-aos-chip alp-aos-chip--works"><?php esc_html_e( 'Works with Agents OS', 'advanced-local-pickup-for-woocommerce' ); ?></span>
				<span class="alp-aos-chip alp-aos-chip--agent">
					<?php $alp_aos_print_html( $alp_aos_icon( 'pin', 14 ) ); ?>
					<?php esc_html_e( 'Local Pickup Agent', 'advanced-local-pickup-for-woocommerce' ); ?>
				</span>
			</div>
			<h2 class="alp-aos-banner__title"><?php esc_html_e( 'Ask the Local Pickup Agent what\'s waiting for pickup', 'advanced-local-pickup-for-woocommerce' ); ?></h2>
			<p class="alp-aos-banner__text">
				<?php if ( $alp_aos_host_is_pro ) : ?>
					<?php esc_html_e( 'With Agents OS, Advanced Local Pickup PRO works as your Local Pickup Agent. Connect Claude or ChatGPT and it can look up pickup orders and locations, mark an order ready or picked up, and update a pickup setting when you allow it. It cannot refund orders or change your pickup locations.', 'advanced-local-pickup-for-woocommerce' ); ?>
				<?php else : ?>
					<?php esc_html_e( 'With Agents OS, Advanced Local Pickup for WooCommerce works as your Local Pickup Agent. Connect Claude or ChatGPT and ask what is waiting for pickup. It looks orders, locations and settings up. Changing anything stays with you.', 'advanced-local-pickup-for-woocommerce' ); ?>
				<?php endif; ?>
			</p>
		</div>

		<div class="alp-aos-offer">
			<?php if ( '' !== $alp_aos_connected_text ) : ?>
				<p class="alp-aos-connected">
					<?php $alp_aos_print_html( $alp_aos_icon( 'check', 16 ) ); ?>
					<?php echo esc_html( $alp_aos_connected_text ); ?>
				</p>
			<?php endif; ?>

			<?php if ( $alp_aos_show_offer ) : ?>
				<p class="alp-aos-offer__eyebrow"><span class="alp-aos-offer__dot" aria-hidden="true"></span><?php esc_html_e( 'Special offer', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="alp-aos-offer__line">
					<?php
					/* translators: %d: discount percentage, e.g. 20. */
					echo esc_html( sprintf( __( '%d%% off PRO with code', 'advanced-local-pickup-for-woocommerce' ), (int) $alp_aos_offer['discount'] ) );
					?>
					<button type="button" class="alp-aos-code" data-alp-copy="<?php echo esc_attr( $alp_aos_offer['coupon'] ); ?>" aria-label="<?php echo esc_attr( $alp_aos_copy_label ); ?>">
						<span class="alp-aos-code__value"><?php echo esc_html( $alp_aos_offer['coupon'] ); ?></span>
						<?php $alp_aos_print_html( $alp_aos_icon( 'copy', 14 ) ); ?>
						<span class="alp-aos-code__copied"><?php esc_html_e( 'Copied', 'advanced-local-pickup-for-woocommerce' ); ?></span>
					</button>
				</p>
			<?php endif; ?>

			<div class="alp-aos-offer__ctas">
				<?php if ( null !== $alp_aos_secondary ) : ?>
					<a class="alp-aos-cta alp-aos-cta--ghost" href="<?php echo esc_url( $alp_aos_secondary['url'] ); ?>"<?php echo $alp_aos_cta_atts( $alp_aos_secondary ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Constant attribute string. ?>>
						<?php
						if ( ! empty( $alp_aos_secondary['icon'] ) ) {
							$alp_aos_print_html( $alp_aos_icon( $alp_aos_secondary['icon'], 18 ) );
						}
						?>
						<?php echo esc_html( $alp_aos_secondary['label'] ); ?>
					</a>
				<?php endif; ?>
				<a class="alp-aos-cta" href="<?php echo esc_url( $alp_aos_primary['url'] ); ?>"<?php echo $alp_aos_cta_atts( $alp_aos_primary ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Constant attribute string. ?>>
					<?php
					if ( ! empty( $alp_aos_primary['icon'] ) ) {
						$alp_aos_print_html( $alp_aos_icon( $alp_aos_primary['icon'], 18 ) );
					}
					?>
					<?php echo esc_html( $alp_aos_primary['label'] ); ?>
					<?php $alp_aos_print_html( $alp_aos_icon( 'arrow', 16 ) ); ?>
				</a>
			</div>
		</div>
	</section>

	<!-- ─── How it works ───────────────────────────────────────────────── -->
	<section class="alp-aos-hiw">
		<p class="alp-aos-eyebrow"><?php esc_html_e( 'How it works', 'advanced-local-pickup-for-woocommerce' ); ?></p>
		<h2 class="alp-aos-hiw__title">
			<?php
			/* translators: %s: plugin name. */
			echo esc_html( sprintf( __( 'How %s works as the Local Pickup Agent', 'advanced-local-pickup-for-woocommerce' ), $alp_aos_plugin_name ) );
			?>
		</h2>
		<p class="alp-aos-hiw__text">
			<?php
			/* translators: %s: plugin name. */
			echo esc_html( sprintf( __( '%s adds its own pickup tools to Agents OS, and the Local Pickup Agent is the agent that uses them. It starts with only those tools, customer details masked and nothing that deletes or refunds.', 'advanced-local-pickup-for-woocommerce' ), $alp_aos_plugin_name ) );
			?>
		</p>

		<div class="alp-aos-steps">
			<?php foreach ( $alp_aos_steps as $alp_aos_index => $alp_aos_step ) : ?>
				<div class="alp-aos-step">
					<span class="alp-aos-step__num"><?php echo esc_html( (string) ( $alp_aos_index + 1 ) ); ?></span>
					<h3 class="alp-aos-step__title"><?php echo esc_html( $alp_aos_step['title'] ); ?></h3>
					<p class="alp-aos-step__text"><?php echo esc_html( $alp_aos_step['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- ─── Can do / will not do + demo chat ───────────────────────────── -->
	<section class="alp-aos-cols">
		<div class="alp-aos-cando">
			<h3 class="alp-aos-cando__title"><?php esc_html_e( 'What the Local Pickup Agent can do', 'advanced-local-pickup-for-woocommerce' ); ?></h3>
			<ul class="alp-aos-list alp-aos-list--can">
				<?php foreach ( $alp_aos_can as $alp_aos_item ) : ?>
					<li>
						<span class="alp-aos-list__icon alp-aos-list__icon--ok"><?php $alp_aos_print_html( $alp_aos_icon( 'check', 14 ) ); ?></span>
						<div class="alp-aos-list__body">
							<span class="alp-aos-list__text">
								<?php echo esc_html( $alp_aos_item['label'] ); ?>
								<?php if ( 'change' === $alp_aos_item['level'] ) : ?>
									<span class="alp-aos-tag alp-aos-tag--change"><?php esc_html_e( 'Change', 'advanced-local-pickup-for-woocommerce' ); ?></span>
								<?php else : ?>
									<span class="alp-aos-tag"><?php esc_html_e( 'View', 'advanced-local-pickup-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</span>
							<code class="alp-aos-list__tool"><?php echo esc_html( $alp_aos_item['tool'] ); ?></code>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>

			<h3 class="alp-aos-cando__title alp-aos-cando__title--wont"><?php esc_html_e( 'What it will not do', 'advanced-local-pickup-for-woocommerce' ); ?></h3>
			<ul class="alp-aos-list">
				<?php foreach ( $alp_aos_wont as $alp_aos_item ) : ?>
					<li>
						<span class="alp-aos-list__icon alp-aos-list__icon--no"><?php $alp_aos_print_html( $alp_aos_icon( 'cross', 14 ) ); ?></span>
						<span class="alp-aos-list__text"><?php echo esc_html( $alp_aos_item ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div class="alp-aos-chat">
			<div class="alp-aos-chat__head">
				<span class="alp-aos-chat__status"><span class="alp-aos-chat__dot" aria-hidden="true"></span><?php esc_html_e( 'Local Pickup Agent', 'advanced-local-pickup-for-woocommerce' ); ?></span>
				<span class="alp-aos-chat__demo"><?php esc_html_e( 'Example · demo data', 'advanced-local-pickup-for-woocommerce' ); ?></span>
			</div>
			<div class="alp-aos-chat__body">
				<p class="alp-aos-bubble alp-aos-bubble--user"><?php esc_html_e( 'What is waiting for pickup today?', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="alp-aos-chat__tool"><?php $alp_aos_print_html( $alp_aos_icon( 'tool', 12 ) ); ?><code>advanced-local-pickup-list-pickup-orders</code></p>
				<div class="alp-aos-bubble alp-aos-bubble--agent">
					<p><?php esc_html_e( '2 orders are ready to collect:', 'advanced-local-pickup-for-woocommerce' ); ?></p>
					<p class="alp-aos-chat__row"><span>#5102 · <code>[masked]</code></span><span><?php esc_html_e( 'Main Street', 'advanced-local-pickup-for-woocommerce' ); ?></span></p>
					<p class="alp-aos-chat__row"><span>#5107 · <code>[masked]</code></span><span><?php esc_html_e( 'Main Street', 'advanced-local-pickup-for-woocommerce' ); ?></span></p>
				</div>
				<?php if ( $alp_aos_host_is_pro ) : ?>
					<p class="alp-aos-bubble alp-aos-bubble--user"><?php esc_html_e( 'Mark #5102 as picked up', 'advanced-local-pickup-for-woocommerce' ); ?></p>
					<p class="alp-aos-chat__tool"><?php $alp_aos_print_html( $alp_aos_icon( 'tool', 12 ) ); ?><code>advanced-local-pickup-mark-order-picked-up</code></p>
					<p class="alp-aos-bubble alp-aos-bubble--agent"><?php $alp_aos_print_html( $alp_aos_icon( 'check', 12 ) ); ?> <?php esc_html_e( '#5102 is now Picked Up.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<?php else : ?>
					<p class="alp-aos-bubble alp-aos-bubble--user"><?php esc_html_e( 'Which location is order #5107 for?', 'advanced-local-pickup-for-woocommerce' ); ?></p>
					<p class="alp-aos-chat__tool"><?php $alp_aos_print_html( $alp_aos_icon( 'tool', 12 ) ); ?><code>advanced-local-pickup-get-order-pickup-details</code></p>
					<p class="alp-aos-bubble alp-aos-bubble--agent"><?php esc_html_e( 'Main Street, pickup on Friday between 10:00 and 12:00.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<?php endif; ?>
			</div>
			<p class="alp-aos-chat__foot">
				<?php esc_html_e( 'Customer details reach the agent as', 'advanced-local-pickup-for-woocommerce' ); ?>
				<code>[masked]</code><?php esc_html_e( '. The tools still work.', 'advanced-local-pickup-for-woocommerce' ); ?>
			</p>
		</div>
	</section>

	<!-- ─── Trust cards ────────────────────────────────────────────────── -->
	<section class="alp-aos-trust">
		<?php foreach ( $alp_aos_trust as $alp_aos_card ) : ?>
			<div class="alp-aos-trust__card">
				<span class="alp-aos-trust__icon"><?php $alp_aos_print_html( $alp_aos_icon( $alp_aos_card['icon'], 20 ) ); ?></span>
				<div>
					<h3 class="alp-aos-trust__title"><?php echo esc_html( $alp_aos_card['title'] ); ?></h3>
					<p class="alp-aos-trust__text"><?php echo esc_html( $alp_aos_card['text'] ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</section>

	<!-- ─── Closing call to action ─────────────────────────────────────── -->
	<?php if ( ! $alp_aos_pro_active ) : ?>
		<section class="alp-aos-band">
			<div class="alp-aos-band__copy">
				<h2 class="alp-aos-band__title"><?php esc_html_e( 'Try the free version, or go straight to PRO', 'advanced-local-pickup-for-woocommerce' ); ?></h2>
				<p class="alp-aos-band__text"><?php esc_html_e( 'Free: one agent, a masking switch, and destructive actions locked until you allow them. PRO: unlimited agents, ready-made agent profiles, approvals, change limits, alerts and the Activity Log.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="alp-aos-band__links">
					<a href="<?php echo esc_url( $alp_aos_guide_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the guide', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a href="<?php echo esc_url( $alp_aos_docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'advanced-local-pickup-for-woocommerce' ); ?></a>
				</p>
			</div>
			<div class="alp-aos-band__ctas">
				<div class="alp-aos-band__buttons">
					<a class="alp-aos-cta alp-aos-cta--band-ghost" href="<?php echo esc_url( $alp_aos_wporg_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php $alp_aos_print_html( $alp_aos_icon( 'download', 18 ) ); ?>
						<?php esc_html_e( 'Download free version', 'advanced-local-pickup-for-woocommerce' ); ?>
					</a>
					<a class="alp-aos-cta alp-aos-cta--band-solid" href="<?php echo esc_url( $alp_aos_buy_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Get Agents OS PRO', 'advanced-local-pickup-for-woocommerce' ); ?>
						<?php $alp_aos_print_html( $alp_aos_icon( 'arrow', 16 ) ); ?>
					</a>
				</div>
				<p class="alp-aos-band__offer">
					<?php
					/* translators: %d: discount percentage, e.g. 20. */
					echo esc_html( sprintf( __( '%d%% off PRO with code', 'advanced-local-pickup-for-woocommerce' ), (int) $alp_aos_offer['discount'] ) );
					?>
					<button type="button" class="alp-aos-code alp-aos-code--band" data-alp-copy="<?php echo esc_attr( $alp_aos_offer['coupon'] ); ?>" aria-label="<?php echo esc_attr( $alp_aos_copy_label ); ?>">
						<span class="alp-aos-code__value"><?php echo esc_html( $alp_aos_offer['coupon'] ); ?></span>
						<span class="alp-aos-code__copied"><?php esc_html_e( 'Copied', 'advanced-local-pickup-for-woocommerce' ); ?></span>
					</button>
				</p>
			</div>
		</section>
	<?php endif; ?>

</div>

<script>
// Copy the coupon code when a code chip is clicked. No user-facing strings
// here: the "Copied" label is rendered (translated) in the markup and shown
// via CSS.
( function () {
	var chips = document.querySelectorAll( '.alp-aos-code[data-alp-copy]' );
	if ( ! chips.length ) {
		return;
	}
	chips.forEach( function ( chip ) {
		chip.addEventListener( 'click', function () {
			var code = chip.getAttribute( 'data-alp-copy' );
			var done = function () {
				chip.classList.add( 'is-copied' );
				setTimeout( function () {
					chip.classList.remove( 'is-copied' );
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
	} );
} )();
</script>
