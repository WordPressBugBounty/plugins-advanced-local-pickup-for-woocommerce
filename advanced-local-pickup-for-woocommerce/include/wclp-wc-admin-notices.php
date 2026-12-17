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

		// Zorem AI Agent Connector (Agents OS) install banner, ALP settings page only.
		add_action( 'admin_enqueue_scripts', array( $this, 'alp_agents_os_notice_styles' ), 20 );
		add_action( 'admin_notices', array( $this, 'alp_agents_os_notice' ) );
		add_action( 'admin_init', array( $this, 'alp_agents_os_notice_ignore' ) );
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

	public function alp_settings_admin_notice() {
		include 'views/admin_message_panel.php';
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
