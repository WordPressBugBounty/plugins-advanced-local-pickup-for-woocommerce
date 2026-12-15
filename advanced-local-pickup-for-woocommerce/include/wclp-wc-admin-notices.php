<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Dismiss link handler verifies nonce via wp_verify_nonce() explicitly; admin_notices display simply reads $_GET['page'] to conditionally suppress the notice.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Function is the singleton accessor for the class of the same name; renaming would break backward compatibility with existing installs.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Established public class name; renaming would break backward compatibility with existing installs.

class WC_ALP_Admin_Notices_Under_WC_Admin {

	/**
	 * Instance of this class.
	 *
	 * @var object Class Instance
	 */
	private static $instance;

	/**
	 * Second upgrade trigger fires once the store has taken this many
	 * local-pickup orders — a moment of value, not during setup.
	 */
	const MILESTONE_ORDERS = 10;

	/** Dismissing the milestone card snoozes it for this long rather than hiding it forever. */
	const MILESTONE_SNOOZE = 60 * DAY_IN_SECONDS;

	/** Screens the milestone card is allowed to appear on (where pickup work happens). */
	const ORDER_SCREENS = array( 'edit-shop_order', 'shop_order', 'woocommerce_page_wc-orders' );

	/** First moment of the Black Friday sale (site timezone). */
	const BFCM_START = '2026-11-19 00:00:00';

	/** Last moment of the Black Friday sale (site timezone, inclusive). */
	const BFCM_END = '2026-12-01 23:59:59';

	/** Black Friday coupon code. */
	const BFCM_COUPON = 'BFCM40';

	/** Black Friday discount, as shown to the customer. */
	const BFCM_DISCOUNT = '40%';

	/** Regular Advanced Local Pickup Pro single-site yearly price (zorem.com). */
	const BFCM_REGULAR_PRICE = '$129';

	/** Advanced Local Pickup Pro price after the Black Friday discount. */
	const BFCM_SALE_PRICE = '$77.40';

	/** User meta key set when a user dismisses the Black Friday notice. */
	const BFCM_DISMISSED_META = 'alp_bfcm_2026_notice_dismissed';

	/**
	 * Initialize the main plugin function
	*/
	public function __construct() {
		$this->init();
	}
	
	/**
	 * Get the class instance
	 *
	 * @return WC_ALP_Admin_Notices_Under_WC_Admin
	*/
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}
	
	/*
	* init from parent mail class
	*/
	public function init() {
		add_action( 'alp_settings_admin_notice', array( $this, 'alp_settings_admin_notice' ) );

		add_action('admin_notices', array( $this, 'alp_pro194' ) );
		add_action( 'admin_init', array( $this, 'alp_notice_dismiss194' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'alp_pro194_notice_styles' ), 20 );

		// Second upgrade trigger at a moment of value: once the store has taken
		// MILESTONE_ORDERS local-pickup orders, on the WooCommerce order screens.
		add_action( 'woocommerce_order_status_changed', array( $this, 'alp_count_pickup_order' ), 20, 4 );
		add_action( 'admin_notices', array( $this, 'alp_pickup_milestone_notice' ) );
		add_action( 'admin_init', array( $this, 'alp_handle_milestone_dismiss' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'alp_milestone_notice_styles' ), 20 );

		// Black Friday 2026 Advanced Local Pickup Pro sale (ZUI plugin notice, dismissible per user).
		add_action( 'admin_enqueue_scripts', array( $this, 'alp_bfcm_notice_styles' ), 20 );
		add_action( 'admin_notices', array( $this, 'alp_bfcm_notice' ) );
		add_action( 'admin_init', array( $this, 'alp_bfcm_notice_ignore' ) );

		// Zorem AI Agent Connector (Agents OS) install banner, ALP settings page only.
		add_action( 'admin_enqueue_scripts', array( $this, 'alp_agents_os_notice_styles' ), 20 );
		add_action( 'admin_notices', array( $this, 'alp_agents_os_notice' ) );
		add_action( 'admin_init', array( $this, 'alp_agents_os_notice_ignore' ) );

		// Review request notice (ZUI plugin-notice card)
		// add_action( 'admin_notices', array( $this, 'alp_free_review_notice' ) );
		// add_action( 'admin_init', array( $this, 'alp_free_review_notice_ignore' ) );
		// add_action( 'admin_enqueue_scripts', array( $this, 'alp_free_review_notice_styles' ) );
	}

	/**
	 * WordPress.org page of the Zorem AI Agent Connector plugin.
	 */
	const AGENTS_OS_URL = 'https://wordpress.org/plugins/zorem-ai-agent-connector/';

	/**
	 * User meta key set when a user dismisses the Agents OS banner.
	 */
	const AGENTS_OS_DISMISSED_META = 'alp_agents_os_notice_dismissed';

	/**
	 * User meta key holding the hashed login session the banner was last shown in.
	 */
	const AGENTS_OS_SESSION_META = 'alp_agents_os_notice_session';

	/**
	 * Result of alp_should_show_agents_os_notice() for this request.
	 *
	 * @var bool|null
	 */
	private $agents_os_show = null;

	/**
	 * Whether Agents OS (the free connector or PRO) is running on this site.
	 *
	 * Uses the shared Zorem agent bridge, the check Agents OS documents for
	 * other plugins, and falls back to its own helper function.
	 *
	 * @return bool
	 */
	public function alp_is_agents_os_active() {
		if ( class_exists( '\ZoremAgentBridge\V1\Bridge' ) && method_exists( '\ZoremAgentBridge\V1\Bridge', 'features' ) ) {
			try {
				if ( \ZoremAgentBridge\V1\Bridge::features()->has( 'agent-os.core' ) ) {
					return true;
				}
			} catch ( \Throwable $alp_error ) {
				unset( $alp_error );
			}
		}

		return function_exists( 'ai_agent_os_is_running' ) && ai_agent_os_is_running();
	}

	/**
	 * Whether the Agents OS banner should show on this request.
	 *
	 * Rules: ALP settings page only (but not its Agents OS tab, which says the
	 * same thing), store managers who can install plugins, not when the
	 * connector is already active, hidden for good once dismissed, and at most
	 * once per login session.
	 *
	 * @return bool
	 */
	public function alp_should_show_agents_os_notice() {
		if ( null !== $this->agents_os_show ) {
			return $this->agents_os_show;
		}

		$this->agents_os_show = $this->alp_agents_os_notice_allowed();
		if ( ! $this->agents_os_show ) {
			return false;
		}

		// Max one view per login session: remember the session it was shown in.
		$alp_user_id = get_current_user_id();
		$alp_session = wp_hash( wp_get_session_token() );
		if ( get_user_meta( $alp_user_id, self::AGENTS_OS_SESSION_META, true ) === $alp_session ) {
			$this->agents_os_show = false;
			return false;
		}

		update_user_meta( $alp_user_id, self::AGENTS_OS_SESSION_META, $alp_session );
		return true;
	}

	/**
	 * Static display rules for the Agents OS banner (no session bookkeeping).
	 *
	 * @return bool
	 */
	private function alp_agents_os_notice_allowed() {
		// Read-only check of which admin screen we are on, not form processing.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$alp_current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'local_pickup' !== $alp_current_page ) {
			return false;
		}

		// The Agents OS tab says the same thing, so the banner stays off there.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$alp_current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'agents-os' === $alp_current_tab ) {
			return false;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'install_plugins' ) ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::AGENTS_OS_DISMISSED_META, true ) ) {
			return false;
		}

		return ! $this->alp_is_agents_os_active();
	}

	/**
	 * Load the ZUI plugin-notice component when the Agents OS banner shows.
	 */
	public function alp_agents_os_notice_styles() {
		if ( ! $this->alp_should_show_agents_os_notice() ) {
			return;
		}

		$zui_version_file = wc_local_pickup()->get_plugin_path() . '/assets/zui/VERSION';
		$zui_version      = is_readable( $zui_version_file ) ? trim( file_get_contents( $zui_version_file ) ) : wc_local_pickup()->version;

		wp_enqueue_style( 'alp-zui-pnotice', wc_local_pickup()->plugin_dir_url() . 'assets/zui/css/components/plugin-notice.css', array(), $zui_version );
		wp_add_inline_style(
			'alp-zui-pnotice',
			// Full width: clear the floated Screen Options / Help tabs (a flex box would
			// otherwise shrink beside them) and keep core's 20px right gutter.
			'.zui-pnotice.alp-agents-os-notice{clear:both;width:auto;margin-inline-end:20px;--zui-pnotice-avatar-bg:#EEF0FE;--zui-pnotice-avatar-color:#4F46E5}'
			. '@media (max-width:782px){.zui-pnotice.alp-agents-os-notice{margin-inline-end:10px}}'
			. '.alp-agents-os-notice .zui-pnotice__close{text-decoration:none}'
		);
	}

	/**
	 * Agents OS banner - invites the store owner to install Zorem AI Agent Connector.
	 */
	public function alp_agents_os_notice() {
		// The enqueue hook already ran the check (and recorded the session) for this request.
		if ( true !== $this->agents_os_show ) {
			return;
		}

		$alp_dismiss_url = wp_nonce_url( add_query_arg( 'alp-agents-os-notice-dismiss', '1' ), 'alp_agents_os_notice_dismiss', 'alp_agents_os_nonce' );
		?>
		<div class="zui-pnotice alp-agents-os-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/></svg>
			</span>

			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php esc_html_e( 'Let customers ask AI about pickup locations — connect Claude free', 'advanced-local-pickup-for-woocommerce' ); ?></strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'Install the free Zorem AI Agent Connector and AI agents like Claude can answer questions about your pickup locations, hours and orders.', 'advanced-local-pickup-for-woocommerce' ); ?></p>

				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::AGENTS_OS_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get the free plugin', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__link" href="<?php echo esc_url( add_query_arg( array( 'page' => 'local_pickup', 'tab' => 'agents-os' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Learn more', 'advanced-local-pickup-for-woocommerce' ); ?></a>
				</div>
			</div>

			<a class="zui-pnotice__close" href="<?php echo esc_url( $alp_dismiss_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'advanced-local-pickup-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Hide the Agents OS banner for the current user after a nonce-checked dismiss.
	 */
	public function alp_agents_os_notice_ignore() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything is saved.
		$alp_dismiss_requested = isset( $_GET['alp-agents-os-notice-dismiss'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This is the nonce value itself.
		$alp_notice_nonce = isset( $_GET['alp_agents_os_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['alp_agents_os_nonce'] ) ) : '';

		if ( ! $alp_dismiss_requested || '' === $alp_notice_nonce ) {
			return;
		}
		if ( ! wp_verify_nonce( $alp_notice_nonce, 'alp_agents_os_notice_dismiss' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), self::AGENTS_OS_DISMISSED_META, time() );
		wp_safe_redirect( remove_query_arg( array( 'alp-agents-os-notice-dismiss', 'alp_agents_os_nonce' ) ) );
		exit;
	}

	/*
	* Dismiss the review notice
	*/
	public function alp_free_review_notice_ignore() {
		if ( isset( $_GET['alp-free-review-ignore-notice'] ) && isset( $_GET['nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_GET['nonce'] ) );
			if ( wp_verify_nonce( $nonce, 'alp_free_review_notice' ) ) {
				update_option( 'alp_free_review_notice_ignore', 'true' );
			}
		}
	}

	/*
	* ZUI plugin-notice styles — the review notice renders from `admin_notices`
	* on every admin page, outside `.zui-scope`, so the standalone component
	* stylesheet is enqueued here (it has no dependency on the zui.css bundle).
	*/
	public function alp_free_review_notice_styles() {

		if ( get_option( 'alp_free_review_notice_ignore' ) ) {
			return;
		}

		$zui_version_file = wc_local_pickup()->get_plugin_path() . '/assets/zui/VERSION';
		$zui_version      = is_readable( $zui_version_file ) ? trim( file_get_contents( $zui_version_file ) ) : wc_local_pickup()->version;

		wp_enqueue_style( 'alp-zui-pnotice', wc_local_pickup()->plugin_dir_url() . 'assets/zui/css/components/plugin-notice.css', array(), $zui_version );
	}

	/*
	* Display the review request notice (ZUI plugin-notice card)
	*/
	public function alp_free_review_notice() {

		if ( get_option( 'alp_free_review_notice_ignore' ) ) {
			return;
		}

		$nonce           = wp_create_nonce( 'alp_free_review_notice' );
		$dismissable_url = esc_url( add_query_arg( array( 'alp-free-review-ignore-notice' => 'true', 'nonce' => $nonce ) ) );
		?>
		<div class="zui-pnotice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/></svg>
			</span>
			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title">⭐ <?php esc_html_e( 'Enjoying Zorem Local Pickup? Leave Us a Review!', 'advanced-local-pickup-for-woocommerce' ); ?></strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'We hope Zorem Local Pickup has made managing local pickup orders easy for your store and your customers! Your feedback helps us grow and continue improving the plugin.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( 'If you love using ALP, we\'d really appreciate it if you could take a moment to leave us a 5-star review. It helps us keep improving and providing the best experience for you!', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><strong>👍 <?php esc_html_e( 'Support ALP & Share Your Experience!', 'advanced-local-pickup-for-woocommerce' ); ?></strong></p>
				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="https://wordpress.org/support/plugin/advanced-local-pickup-for-woocommerce/reviews/" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Ok, you deserve it', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__btn zui-pnotice__btn--ghost" href="<?php echo esc_url( $dismissable_url ); ?>"><?php esc_html_e( 'I already did', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__link" href="<?php echo esc_url( $dismissable_url ); ?>"><?php esc_html_e( 'Nope, maybe later', 'advanced-local-pickup-for-woocommerce' ); ?></a>
				</div>
			</div>
			<a class="zui-pnotice__close" href="<?php echo esc_url( $dismissable_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'advanced-local-pickup-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	public function alp_settings_admin_notice() {
		include 'views/admin_message_panel.php';
	}

	/*
	* Dismiss admin notice for alp
	*/
	public function alp_notice_dismiss194() {
		if ( isset( $_GET['notice-dismiss-alp'] ) ) {
			
			if (isset($_GET['nonce'])) {
				$nonce = sanitize_text_field( wp_unslash( $_GET['nonce'] ) );
				if (wp_verify_nonce($nonce, 'alp_notice_close')) {
					update_option('alp_notice_dismiss194', 'true');
				}
			}
			
		}
	}

	/*
	* ZUI plugin-notice styles for the PRO upgrade card. It renders from
	* `admin_notices` on every admin page (except the plugin settings page),
	* outside `.zui-scope`, so the standalone component stylesheet is enqueued
	* here — same handle as the other ALP notices (idempotent).
	*/
	public function alp_pro194_notice_styles() {

		// The Black Friday notice replaces this nudge while the sale runs.
		if ( self::alp_is_bfcm_running() || ( isset( $_GET['page'] ) && 'local_pickup' === $_GET['page'] ) || get_option( 'alp_notice_dismiss194' ) ) {
			return;
		}

		$zui_version_file = wc_local_pickup()->get_plugin_path() . '/assets/zui/VERSION';
		$zui_version      = is_readable( $zui_version_file ) ? trim( file_get_contents( $zui_version_file ) ) : wc_local_pickup()->version;

		wp_enqueue_style( 'alp-zui-pnotice', wc_local_pickup()->plugin_dir_url() . 'assets/zui/css/components/plugin-notice.css', array(), $zui_version );
	}

	public function alp_pro194() {

		// Exclude the notice from the plugin's own settings page.
		if ( isset( $_GET['page'] ) && 'local_pickup' === $_GET['page'] ) {
			return;
		}

		// The Black Friday notice replaces this nudge while the sale runs.
		if ( self::alp_is_bfcm_running() ) {
			return;
		}

		if ( get_option( 'alp_notice_dismiss194' ) ) {
			return;
		}

		$nonce           = wp_create_nonce( 'alp_notice_close' );
		$dismissable_url = esc_url( add_query_arg( array( 'notice-dismiss-alp' => 'true', 'nonce' => $nonce ) ) );
		?>
		<div class="zui-pnotice" id="alp-pro-upgrade-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
			</span>
			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php esc_html_e( '📦 Upgrade to Local Pickup PRO – Unlock Powerful Pickup Features!', 'advanced-local-pickup-for-woocommerce' ); ?></strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'Take your local pickup experience to the next level with Advanced Local Pickup Pro:', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( '✅ Let customers schedule pickup appointments', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( '✅ Set up multiple pickup locations', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( '✅ Send pickup reminders and instructions', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( '✅ Apply pickup-based discounts or fees', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php esc_html_e( '✅ Customize pickup availability and display options', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<p class="zui-pnotice__text"><?php echo wp_kses_post( __( '🎁 <strong>20% OFF</strong> with coupon code <strong>ALPPRO20</strong> — limited time only!', 'advanced-local-pickup-for-woocommerce' ) ); ?></p>
				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( alp_pro_upgrade_url( 'admin-notice' ) ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Upgrade to Advanced Local Pickup Pro', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__link" href="<?php echo esc_url( $dismissable_url ); ?>"><?php esc_html_e( 'Dismiss', 'advanced-local-pickup-for-woocommerce' ); ?></a>
				</div>
			</div>
			<a class="zui-pnotice__close" href="<?php echo esc_url( $dismissable_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'advanced-local-pickup-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Count a completed local-pickup order exactly once. Mirrors AST's
	 * shipped-order counter; keyed on WooCommerce's local-pickup shipping
	 * method so it only ever counts real pickup orders. If the store never
	 * uses a pickup shipping method the count stays 0 and the milestone card
	 * simply never appears — no false prompts.
	 *
	 * @param int           $order_id    Order ID.
	 * @param string        $status_from Previous status.
	 * @param string        $status_to   New status.
	 * @param WC_Order|null $order       Order object (WC passes it on this hook).
	 */
	public function alp_count_pickup_order( $order_id, $status_from, $status_to, $order = null ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order || $order->get_meta( '_alp_pickup_counted' ) ) {
			return;
		}

		$is_pickup = false;
		foreach ( $order->get_shipping_methods() as $method ) {
			if ( false !== strpos( (string) $method->get_method_id(), 'pickup' ) ) {
				$is_pickup = true;
				break;
			}
		}
		if ( ! $is_pickup ) {
			return;
		}

		$order->update_meta_data( '_alp_pickup_counted', 1 );
		$order->save();
		update_option( 'alp_pickup_orders_count', (int) get_option( 'alp_pickup_orders_count', 0 ) + 1, false );
	}

	/**
	 * Milestone card shows only on the order screens, to shop managers, once
	 * the pickup-order count clears the threshold and the snooze has lapsed.
	 */
	private function alp_milestone_notice_visible() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, self::ORDER_SCREENS, true )
			&& current_user_can( 'manage_woocommerce' )
			&& (int) get_option( 'alp_pickup_orders_count', 0 ) >= self::MILESTONE_ORDERS
			&& (int) get_option( 'alp_pickup_milestone_snoozed_until', 0 ) < time();
	}

	/**
	 * Dismissing snoozes for MILESTONE_SNOOZE rather than hiding forever; when
	 * it returns the count in the title has grown, so it isn't a repeat.
	 */
	public function alp_handle_milestone_dismiss() {
		if ( isset( $_GET['alp-milestone-snooze'], $_GET['nonce'] )
			&& wp_verify_nonce( sanitize_key( wp_unslash( $_GET['nonce'] ) ), 'alp_milestone_snooze' ) ) {
			update_option( 'alp_pickup_milestone_snoozed_until', time() + self::MILESTONE_SNOOZE, false );
		}
	}

	/**
	 * Load the .zui-pnotice component only where the milestone card renders
	 * (order screens, outside the settings zui.css bundle).
	 */
	public function alp_milestone_notice_styles() {
		if ( ! $this->alp_milestone_notice_visible() ) {
			return;
		}
		$zui_version_file = wc_local_pickup()->get_plugin_path() . '/assets/zui/VERSION';
		$zui_version      = is_readable( $zui_version_file ) ? trim( file_get_contents( $zui_version_file ) ) : wc_local_pickup()->version;
		wp_enqueue_style( 'alp-zui-pnotice', wc_local_pickup()->plugin_dir_url() . 'assets/zui/css/components/plugin-notice.css', array(), $zui_version );
	}

	/**
	 * The second upgrade trigger — shown at a moment of value (orders are
	 * coming through pickup) rather than during setup. Dismissible (snooze).
	 */
	public function alp_pickup_milestone_notice() {
		if ( ! $this->alp_milestone_notice_visible() ) {
			return;
		}

		$count       = (int) get_option( 'alp_pickup_orders_count', 0 );
		$upgrade_url = alp_pro_upgrade_url( 'pickup-orders-milestone' );
		$nonce       = wp_create_nonce( 'alp_milestone_snooze' );
		$dismiss_url = add_query_arg( array( 'alp-milestone-snooze' => 'true', 'nonce' => $nonce ) );
		?>
		<div class="zui-pnotice" id="alp-pickup-milestone-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
			</span>
			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title">
					<?php
					/* translators: %s: number of orders fulfilled via local pickup */
					echo esc_html( sprintf( _n( '🎉 You\'ve fulfilled %s order with Local Pickup', '🎉 You\'ve fulfilled %s orders with Local Pickup', $count, 'advanced-local-pickup-for-woocommerce' ), number_format_i18n( $count ) ) );
					?>
				</strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'Advanced Local Pickup Pro takes it further: unlimited pickup locations, reservable appointment slots, per-item pickup, product availability per location, pickup discounts & fees, and a fulfillment dashboard.', 'advanced-local-pickup-for-woocommerce' ); ?></p>
				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'See what Pro unlocks', 'advanced-local-pickup-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__link" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Not now', 'advanced-local-pickup-for-woocommerce' ); ?></a>
				</div>
			</div>
			<a class="zui-pnotice__close" href="<?php echo esc_url( $dismiss_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'advanced-local-pickup-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Black Friday sale end as a Unix timestamp.
	 *
	 * @return int
	 */
	public static function alp_get_bfcm_end_ts() {
		return ( new DateTimeImmutable( self::BFCM_END, wp_timezone() ) )->getTimestamp();
	}

	/**
	 * Whether the Black Friday sale is running right now.
	 *
	 * @return bool
	 */
	public static function alp_is_bfcm_running() {
		$alp_start = ( new DateTimeImmutable( self::BFCM_START, wp_timezone() ) )->getTimestamp();
		$alp_now   = time();

		return $alp_now >= $alp_start && $alp_now <= self::alp_get_bfcm_end_ts();
	}

	/**
	 * Advanced Local Pickup Pro link for a Black Friday placement.
	 *
	 * @param string $placement Placement slug for utm_content.
	 * @return string
	 */
	public static function alp_get_bfcm_url( $placement ) {
		return alp_utm_url( 'https://www.zorem.com/product/zorem-local-pickup-pro/', $placement, 'black-friday-2026' );
	}

	/**
	 * Upgrade button label, e.g. "Upgrade → $77.40".
	 *
	 * @return string
	 */
	public static function alp_get_bfcm_button_label() {
		/* translators: %s: Advanced Local Pickup Pro price after the Black Friday discount, e.g. $77.40. */
		$alp_label = __( 'Upgrade → %s', 'advanced-local-pickup-for-woocommerce' );
		return sprintf( $alp_label, self::BFCM_SALE_PRICE );
	}

	/**
	 * Black Friday headline.
	 *
	 * @return string
	 */
	public static function alp_get_bfcm_title() {
		/* translators: %s: discount, e.g. 40%. */
		$alp_title = __( 'Black Friday: %s off Advanced Local Pickup Pro — only sale of the year', 'advanced-local-pickup-for-woocommerce' );
		return sprintf( $alp_title, self::BFCM_DISCOUNT );
	}

	/**
	 * Print the offer detail line: coupon, price, terms and end date.
	 */
	public static function render_alp_bfcm_meta() {
		/* translators: %s: date the Black Friday sale ends. */
		$alp_ends = __( 'Ends %s', 'advanced-local-pickup-for-woocommerce' );
		$alp_ends = sprintf( $alp_ends, date_i18n( get_option( 'date_format' ), self::alp_get_bfcm_end_ts() ) );
		?>
		<span class="alp-bfcm-meta">
			<span class="alp-bfcm-meta__item">
				<?php esc_html_e( 'Use code', 'advanced-local-pickup-for-woocommerce' ); ?>
				<code class="alp-bfcm-meta__code"><?php echo esc_html( self::BFCM_COUPON ); ?></code>
				<?php esc_html_e( 'at checkout', 'advanced-local-pickup-for-woocommerce' ); ?>
			</span>
			<span class="alp-bfcm-meta__item">
				<s class="alp-bfcm-meta__was"><?php echo esc_html( self::BFCM_REGULAR_PRICE ); ?></s>
				&rarr;
				<strong class="alp-bfcm-meta__now"><?php echo esc_html( self::BFCM_SALE_PRICE ); ?></strong>
			</span>
			<span class="alp-bfcm-meta__item"><?php esc_html_e( 'New purchases only', 'advanced-local-pickup-for-woocommerce' ); ?></span>
			<span class="alp-bfcm-meta__item"><?php echo esc_html( $alp_ends ); ?></span>
		</span>
		<?php
	}

	/**
	 * Whether the Black Friday notice should show on this request.
	 *
	 * Rules: only during the sale, store managers only, not on the plugin's own
	 * settings page (which carries its own messaging) and hidden for a user
	 * once they dismiss it.
	 *
	 * @return bool
	 */
	public function should_show_alp_bfcm_notice() {
		if ( ! self::alp_is_bfcm_running() || ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::BFCM_DISMISSED_META, true ) ) {
			return false;
		}

		// Read-only check of which admin screen we are on, not form processing.
		if ( isset( $_GET['page'] ) && 'local_pickup' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Load the ZUI plugin-notice component on screens that show the notice.
	 */
	public function alp_bfcm_notice_styles() {
		if ( ! $this->should_show_alp_bfcm_notice() ) {
			return;
		}

		$zui_version_file = wc_local_pickup()->get_plugin_path() . '/assets/zui/VERSION';
		$zui_version      = is_readable( $zui_version_file ) ? trim( file_get_contents( $zui_version_file ) ) : wc_local_pickup()->version;

		wp_enqueue_style( 'alp-zui-pnotice', wc_local_pickup()->plugin_dir_url() . 'assets/zui/css/components/plugin-notice.css', array(), $zui_version );
		wp_add_inline_style(
			'alp-zui-pnotice',
			// Full width: clear the floated Screen Options / Help tabs and keep core's 20px right gutter.
			'.zui-pnotice.alp-bfcm-notice{clear:both;width:auto;margin-inline-end:20px;--zui-pnotice-accent:#0f172a;--zui-pnotice-avatar-bg:#0f172a;--zui-pnotice-avatar-color:#fbbf24}'
			. '@media (max-width:782px){.zui-pnotice.alp-bfcm-notice{margin-inline-end:10px}}'
			. '.alp-bfcm-notice .zui-pnotice__close{text-decoration:none}'
			. '.alp-bfcm-meta{display:flex;flex-wrap:wrap;align-items:center;column-gap:6px;row-gap:4px;font-size:13px;line-height:1.6;color:var(--zui-text-muted,#64748b)}'
			. '.alp-bfcm-meta__item{display:inline-flex;align-items:center;gap:5px}'
			. '.alp-bfcm-meta__item+.alp-bfcm-meta__item:before{content:"\00b7";margin-inline-end:6px;color:var(--zui-text-muted,#94a3b8)}'
			. '.alp-bfcm-meta__code{display:inline-block;margin:0;padding:1px 8px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:4px;color:#0f172a;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:700;letter-spacing:.06em;user-select:all}'
			. '.alp-bfcm-meta__was{color:#94a3b8}'
			. '.alp-bfcm-meta__now{color:#0f172a;font-weight:700}'
		);
	}

	/**
	 * Black Friday notice - 40% off Advanced Local Pickup Pro with coupon BFCM40.
	 */
	public function alp_bfcm_notice() {
		if ( ! $this->should_show_alp_bfcm_notice() ) {
			return;
		}

		$dismiss_url = wp_nonce_url( add_query_arg( 'alp-bfcm-notice-dismiss', '1' ), 'alp_bfcm_notice_dismiss', 'alp_bfcm_nonce' );
		?>
		<div class="zui-pnotice alp-bfcm-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
			</span>

			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php echo esc_html( self::alp_get_bfcm_title() ); ?></strong>
				<p class="zui-pnotice__text"><?php self::render_alp_bfcm_meta(); ?></p>

				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::alp_get_bfcm_url( 'bfcm-admin-notice' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( self::alp_get_bfcm_button_label() ); ?></a>
				</div>
			</div>

			<a class="zui-pnotice__close" href="<?php echo esc_url( $dismiss_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'advanced-local-pickup-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Hide the Black Friday notice for the current user after a nonce-checked dismiss.
	 */
	public function alp_bfcm_notice_ignore() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything is saved.
		$alp_dismiss_requested = isset( $_GET['alp-bfcm-notice-dismiss'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is the nonce value itself.
		$alp_notice_nonce = isset( $_GET['alp_bfcm_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['alp_bfcm_nonce'] ) ) : '';

		if ( ! $alp_dismiss_requested || '' === $alp_notice_nonce ) {
			return;
		}
		if ( ! wp_verify_nonce( $alp_notice_nonce, 'alp_bfcm_notice_dismiss' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), self::BFCM_DISMISSED_META, time() );
		wp_safe_redirect( remove_query_arg( array( 'alp-bfcm-notice-dismiss', 'alp_bfcm_nonce' ) ) );
		exit;
	}

}

/**
 * Returns an instance of WC_ALP_Admin_Notices_Under_WC_Admin.
 *
 * @since 1.6.5
 * @version 1.6.5
 *
 * @return WC_ALP_Admin_Notices_Under_WC_Admin
*/
function WC_ALP_Admin_Notices_Under_WC_Admin() {
	static $instance;

	if ( ! isset( $instance ) ) {		
		$instance = new WC_ALP_Admin_Notices_Under_WC_Admin();
	}

	return $instance;
}

/**
 * Register this class globally.
 *
 * Backward compatibility.
*/
WC_ALP_Admin_Notices_Under_WC_Admin();
