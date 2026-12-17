<?php
/**
 * Advanced Local Pickup — MCP bridge (free).
 *
 * Hands this plugin's read-only tools to the shared Zorem MCP connection (the
 * `zorem-mcp` package). The library owns the endpoint, OAuth, keys and audit log;
 * this file owns nothing but the tools and their callbacks. Every tool here is
 * also registered as a WordPress Ability (`advanced-local-pickup/<tool>`), which
 * is how they appear in Agents OS and WooCommerce's own MCP.
 *
 * SLUG is shared with ALP PRO: free and PRO are never active together (free
 * stands down when PRO runs), so a merchant who upgrades keeps the same tool
 * names and their AI connections keep working. PRO registers a richer tool set
 * under the same names.
 *
 * TOOLS (5, all read-only)
 * ------------------------
 *   list-pickup-locations, list-pickup-orders, get-order-pickup-details,
 *   get-pickup-summary, get-pickup-settings
 *
 * @package Advanced_Local_Pickup_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCLP_MCP_Bridge {

	/**
	 * Registry slug — also the tool-name prefix (advanced-local-pickup-list-pickup-orders)
	 * and the ability namespace (advanced-local-pickup/list-pickup-orders).
	 * Shared with ALP PRO on purpose; NEVER change once shipped.
	 */
	const SLUG = 'advanced-local-pickup';

	/**
	 * Key the Agents OS skill is offered under. One key for the free and PRO
	 * builds: only one of them runs on a site, and an upgrade refreshes the
	 * same skill.
	 */
	const SKILL_KEY = 'advanced-local-pickup/local-pickup';

	/**
	 * Shipping method ids recognised as local pickup (classic + checkout block).
	 */
	const PICKUP_METHODS = array( 'local_pickup', 'pickup_location' );

	/**
	 * Hook the registration.
	 *
	 * The Abilities hooks are this plugin's own: zorem-mcp dropped its Abilities
	 * bridge in 2.14.2 (it only fed the dead WooCommerce MCP route), but Agents OS
	 * discovers plugin tools ONLY through the WordPress Abilities API — so the
	 * bridge registers its own tools as abilities, whichever library copy boots.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'zorem_mcp_loaded', array( __CLASS__, 'register' ) );
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_ability_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		// Offer the "Running local pickup" skill to the Agents OS Skills tab.
		add_filter( 'ai_agent_os_plugin_skills', array( __CLASS__, 'add_plugin_skill' ) );
	}

	/**
	 * Offer the plugin's skill.md to Agents OS (its Skills tab).
	 *
	 * Stands down when the PRO build is active — PRO offers the same skill
	 * key with the richer tool set.
	 *
	 * @param mixed $skills Skills offered by plugins, keyed "namespace/slug".
	 * @return array
	 */
	public static function add_plugin_skill( $skills ) {
		$skills = (array) $skills;
		if ( class_exists( 'Zorem_Local_Pickup_Pro', false ) || class_exists( 'Advanced_local_pickup_PRO', false ) ) {
			return $skills;
		}

		$file = __DIR__ . '/abilities/skill.md';
		if ( ! is_readable( $file ) ) {
			return $skills;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a file shipped inside this plugin, not a URL.
		$content = (string) file_get_contents( $file );
		// Drop the YAML header; Agents OS takes title/description from below.
		$content = trim( (string) preg_replace( '/\A---\R.*?\R---\R/s', '', $content ) );
		if ( '' === $content ) {
			return $skills;
		}

		$skills[ self::SKILL_KEY ] = array(
			'title'       => __( 'Running local pickup', 'advanced-local-pickup-for-woocommerce' ),
			'description' => __( 'How to see what is waiting for pickup, check pickup orders and locations, and read the pickup settings.', 'advanced-local-pickup-for-woocommerce' ),
			'content'     => $content,
			'abilities'   => self::skill_abilities(),
			'requires'    => array( self::SLUG . '/list-pickup-orders' ),
		);

		return $skills;
	}

	/**
	 * Ability names the skill is about — every tool this plugin registers.
	 *
	 * @return string[]
	 */
	protected static function skill_abilities() {
		$names = array();
		if ( class_exists( 'Zorem_MCP_Registry' ) ) {
			$package = Zorem_MCP_Registry::instance()->plugin( self::SLUG );
			if ( $package && ! empty( $package['tools'] ) ) {
				foreach ( array_keys( (array) $package['tools'] ) as $tool_slug ) {
					$names[] = self::SLUG . '/' . $tool_slug;
				}
			}
		}
		return $names;
	}

	/**
	 * Register the free tool set with the shared registry.
	 *
	 * @param Zorem_MCP_Registry $registry Shared registry.
	 * @return void
	 */
	public static function register( $registry ) {

		// PRO owns the shared slug when it is active (free normally stands down
		// entirely, but guard anyway so PRO's registration is never clobbered).
		if ( class_exists( 'Zorem_Local_Pickup_Pro', false ) || class_exists( 'Advanced_local_pickup_PRO', false ) ) {
			return;
		}

		$registry->add_plugin(
			self::SLUG,
			array(
				'label' => __( 'Advanced Local Pickup', 'advanced-local-pickup-for-woocommerce' ),
				'tools' => array(

					'list-pickup-locations' => array(
						'label'        => __( 'List pickup locations', 'advanced-local-pickup-for-woocommerce' ),
						'description'  => __( 'Lists the store\'s pickup location: name, address, phone, business hours and pickup instructions. The free plugin supports a single location. For the orders waiting at the location use list-pickup-orders instead.', 'advanced-local-pickup-for-woocommerce' ),
						'input_schema' => array( 'type' => 'object' ),
						'callback'     => array( __CLASS__, 'list_pickup_locations' ),
					),

					'list-pickup-orders' => array(
						'label'        => __( 'List pickup orders', 'advanced-local-pickup-for-woocommerce' ),
						'description'  => __( 'Lists local-pickup orders, newest first, filtered by status: processing (being prepared), ready-pickup (ready for collection) or pickup (already collected). Answers "which orders are ready for pickup?". For one order\'s full pickup detail use get-order-pickup-details instead.', 'advanced-local-pickup-for-woocommerce' ),
						'input_schema' => array(
							'type'       => 'object',
							'properties' => array(
								'status' => array(
									'type'        => 'string',
									'enum'        => array( 'processing', 'ready-pickup', 'pickup' ),
									'description' => __( 'Order status to list (default ready-pickup).', 'advanced-local-pickup-for-woocommerce' ),
								),
								'limit'  => array(
									'type'        => 'integer',
									'description' => __( 'Max orders to return, 1-50 (default 20).', 'advanced-local-pickup-for-woocommerce' ),
								),
								'offset' => array(
									'type'        => 'integer',
									'description' => __( 'Pagination offset.', 'advanced-local-pickup-for-woocommerce' ),
								),
							),
						),
						'callback'     => array( __CLASS__, 'list_pickup_orders' ),
					),

					'get-order-pickup-details' => array(
						'label'        => __( 'Get order pickup details', 'advanced-local-pickup-for-woocommerce' ),
						'description'  => __( 'Full pickup detail for one order: status, items, customer contact and the pickup location with its instructions. Find order ids with list-pickup-orders first.', 'advanced-local-pickup-for-woocommerce' ),
						'input_schema' => array(
							'type'       => 'object',
							'properties' => array(
								'order_id' => array(
									'type'        => 'integer',
									'description' => __( 'WooCommerce order id.', 'advanced-local-pickup-for-woocommerce' ),
								),
							),
							'required'   => array( 'order_id' ),
						),
						'callback'     => array( __CLASS__, 'get_order_pickup_details' ),
					),

					'get-pickup-summary' => array(
						'label'        => __( 'Get pickup summary', 'advanced-local-pickup-for-woocommerce' ),
						'description'  => __( 'Store-wide pickup overview with no input: how many orders are ready for pickup, how many were picked up today, and which pickup statuses are enabled. The quickest answer to "how is pickup doing today?". For the order list itself use list-pickup-orders.', 'advanced-local-pickup-for-woocommerce' ),
						'input_schema' => array( 'type' => 'object' ),
						'callback'     => array( __CLASS__, 'get_pickup_summary' ),
					),

					'get-pickup-settings' => array(
						'label'        => __( 'Get pickup settings', 'advanced-local-pickup-for-woocommerce' ),
						'description'  => __( 'How local pickup is configured: which pickup order statuses and customer emails are enabled and where pickup instructions are shown. Configuration only — for live order counts use get-pickup-summary instead.', 'advanced-local-pickup-for-woocommerce' ),
						'input_schema' => array( 'type' => 'object' ),
						'callback'     => array( __CLASS__, 'get_pickup_settings' ),
					),
				),
			)
		);
	}

	/*
	|--------------------------------------------------------------------------
	| Abilities API (Agents OS)
	|--------------------------------------------------------------------------
	*/

	/**
	 * One category so Agents OS and other clients group this plugin's abilities
	 * under its own name.
	 *
	 * @return void
	 */
	public static function register_ability_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::SLUG ) ) {
			return;
		}

		wp_register_ability_category(
			self::SLUG,
			array(
				'label'       => __( 'Advanced Local Pickup', 'advanced-local-pickup-for-woocommerce' ),
				'description' => __( 'Local pickup tools provided by Advanced Local Pickup.', 'advanced-local-pickup-for-woocommerce' ),
			)
		);
	}

	/**
	 * Register every tool this bridge handed the registry as a WordPress Ability,
	 * id `advanced-local-pickup/<tool>`. Reading the registry (rather than the
	 * tool list again) keeps the licence / stand-down decisions in one place:
	 * no registry entry, no abilities.
	 *
	 * @return void
	 */
	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) || ! class_exists( 'Zorem_MCP_Registry' ) ) {
			return;
		}

		$plugin = Zorem_MCP_Registry::instance()->plugin( self::SLUG );
		if ( empty( $plugin['tools'] ) || ! is_array( $plugin['tools'] ) ) {
			return;
		}

		foreach ( $plugin['tools'] as $short => $tool ) {
			$short = sanitize_key( $short );
			if ( '' === $short || empty( $tool['callback'] ) || ! is_callable( $tool['callback'] ) ) {
				continue;
			}

			$ability_id = self::SLUG . '/' . $short;

			// A library copy that registers abilities itself (≤2.12.x did) may have
			// beaten us to it; a duplicate id would raise a notice.
			if ( self::ability_exists( $ability_id ) ) {
				continue;
			}

			$callback    = $tool['callback'];
			$writes      = ! empty( $tool['writes'] );
			$destructive = ! empty( $tool['destructive'] );

			$label = ( isset( $tool['label'] ) && '' !== $tool['label'] )
				? $tool['label']
				: ucfirst( str_replace( array( '-', '_' ), ' ', $short ) );

			wp_register_ability(
				$ability_id,
				array(
					'label'               => $label,
					'description'         => isset( $tool['description'] ) ? $tool['description'] : '',
					'category'            => self::SLUG,
					'input_schema'        => self::normalize_schema( isset( $tool['input_schema'] ) ? $tool['input_schema'] : array( 'type' => 'object' ) ),
					'permission_callback' => array( __CLASS__, 'may_run_ability' ),
					'execute_callback'    => static function ( $input ) use ( $callback ) {
						// The result travels unchanged — a WP_Error becomes a message
						// the AI can read; wrapping it would hide the text.
						return call_user_func( $callback, is_array( $input ) ? $input : array() );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'mcp'          => array(
							'public' => true,
							'type'   => 'tool',
						),
						'annotations'  => array(
							'readOnlyHint'    => ! $writes,
							'readonly'        => ! $writes,
							'destructiveHint' => $destructive,
							'destructive'     => $destructive,
						),
						// Agents OS risk tier, declared so the admin shows the
						// author's word instead of an inferred guess.
						'zorem'        => array(
							'risk' => $destructive ? 'destructive' : ( $writes ? 'write' : 'read' ),
						),
					),
				)
			);
		}
	}

	/**
	 * Outer gate on every ability run; each tool's callback still applies its own
	 * capability check on its first line.
	 *
	 * @return bool
	 */
	public static function may_run_ability() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Whether an ability id is already registered — asked WITHOUT wp_get_ability(),
	 * whose registry lookup fires a _doing_it_wrong notice on a miss.
	 *
	 * @param string $ability_id Ability id.
	 * @return bool
	 */
	protected static function ability_exists( $ability_id ) {
		if ( function_exists( 'wp_has_ability' ) ) {
			return (bool) wp_has_ability( $ability_id );
		}
		if ( class_exists( 'WP_Abilities_Registry' ) && method_exists( 'WP_Abilities_Registry', 'get_instance' ) ) {
			$registry = WP_Abilities_Registry::get_instance();
			if ( is_object( $registry ) && method_exists( $registry, 'is_registered' ) ) {
				return (bool) $registry->is_registered( $ability_id );
			}
		}
		return false;
	}

	/**
	 * Make a JSON Schema safe for strict clients: the top-level `properties`
	 * must serialise as an object ({}), and an empty PHP array becomes [] in
	 * JSON. Top level ONLY — Agents OS re-encodes the schema on its MCP
	 * route, where a nested injected empty object comes back as [] and
	 * strict clients then drop the whole tool. A nested node that declares
	 * no type (a free-form value) is valid as it stands.
	 *
	 * @param mixed $schema Schema fragment.
	 * @return mixed
	 */
	protected static function normalize_schema( $schema ) {
		if ( ! is_array( $schema ) ) {
			return $schema;
		}

		if ( ! isset( $schema['properties'] ) || ( is_array( $schema['properties'] ) && empty( $schema['properties'] ) ) ) {
			$schema['properties'] = new stdClass();
		}

		return $schema;
	}

	/*
	|--------------------------------------------------------------------------
	| Guards & helpers
	|--------------------------------------------------------------------------
	*/

	/**
	 * Does the current MCP user have store-management rights?
	 *
	 * @return bool
	 */
	protected static function is_admin_user() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Standard refusal for store-manager tools.
	 *
	 * @return WP_Error
	 */
	protected static function deny() {
		return new WP_Error( 'alp_forbidden', __( 'This tool requires store-manager access on the connected account.', 'advanced-local-pickup-for-woocommerce' ) );
	}

	/**
	 * The plugin singleton.
	 *
	 * @return Woocommerce_Local_Pickup
	 */
	protected static function plugin() {
		return wc_local_pickup();
	}

	/**
	 * All location rows, ordered by position.
	 *
	 * @return array
	 */
	protected static function location_rows() {
		$admin = self::plugin()->admin;
		return $admin ? (array) $admin->get_data() : array();
	}

	/**
	 * The default location id (option `location_defualt`, falling back to the
	 * lowest row id — the same resolution the plugin itself uses).
	 *
	 * @param array $rows Location rows.
	 * @return int
	 */
	protected static function default_location_id( $rows ) {
		$ids = array();
		foreach ( $rows as $row ) {
			$ids[] = (int) $row->id;
		}
		$fallback = $ids ? min( $ids ) : 0;
		return (int) get_option( 'location_defualt', $fallback );
	}

	/**
	 * Shape one location row for output.
	 *
	 * @param object $row        Row from alp_pickup_location.
	 * @param int    $default_id Default location id.
	 * @return array
	 */
	protected static function shape_location( $row, $default_id ) {
		$country = (string) ( isset( $row->store_country ) ? $row->store_country : '' );
		$state   = '';
		if ( false !== strpos( $country, ':' ) ) {
			list( $country, $state ) = explode( ':', $country, 2 );
		}

		return array(
			'id'           => (int) $row->id,
			'name'         => self::text( isset( $row->store_name ) ? $row->store_name : '' ),
			'address'      => self::text( isset( $row->store_address ) ? $row->store_address : '' ),
			'address_2'    => self::text( isset( $row->store_address_2 ) ? $row->store_address_2 : '' ),
			'city'         => self::text( isset( $row->store_city ) ? $row->store_city : '' ),
			'state'        => $state,
			'country'      => $country,
			'postcode'     => self::text( isset( $row->store_postcode ) ? $row->store_postcode : '' ),
			'phone'        => self::text( isset( $row->store_phone ) ? $row->store_phone : '' ),
			'time_format'  => (string) ( isset( $row->store_time_format ) ? $row->store_time_format : '12' ),
			'hours'        => self::shape_hours( isset( $row->store_days ) ? $row->store_days : '' ),
			'instructions' => self::text( isset( $row->store_instruction ) ? $row->store_instruction : '' ),
			'is_default'   => ( (int) $row->id === (int) $default_id ),
		);
	}

	/**
	 * Unpack the serialized business-hours blob into weekday => windows.
	 *
	 * @param string $raw Serialized store_days.
	 * @return array
	 */
	protected static function shape_hours( $raw ) {
		$days = maybe_unserialize( $raw );
		$out  = array();

		foreach ( array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ) as $day ) {
			$d       = ( is_array( $days ) && isset( $days[ $day ] ) && is_array( $days[ $day ] ) ) ? $days[ $day ] : array();
			$open    = ! empty( $d['checked'] );
			$windows = array();

			if ( $open && ( ! empty( $d['wclp_store_hour'] ) || ! empty( $d['wclp_store_hour_end'] ) ) ) {
				$windows[] = array(
					'from' => (string) ( isset( $d['wclp_store_hour'] ) ? $d['wclp_store_hour'] : '' ),
					'to'   => (string) ( isset( $d['wclp_store_hour_end'] ) ? $d['wclp_store_hour_end'] : '' ),
				);
			}
			if ( $open && ( ! empty( $d['wclp_store_hour2'] ) || ! empty( $d['wclp_store_hour_end2'] ) ) ) {
				$windows[] = array(
					'from' => (string) ( isset( $d['wclp_store_hour2'] ) ? $d['wclp_store_hour2'] : '' ),
					'to'   => (string) ( isset( $d['wclp_store_hour_end2'] ) ? $d['wclp_store_hour_end2'] : '' ),
				);
			}

			$out[ $day ] = array(
				'open'  => $open,
				'hours' => $windows,
			);
		}

		return $out;
	}

	/**
	 * Clean a stored text column for output.
	 *
	 * @param mixed $value Raw column value.
	 * @return string
	 */
	protected static function text( $value ) {
		return trim( wp_strip_all_tags( stripslashes( (string) $value ) ) );
	}

	/**
	 * Whether an order was placed with a local-pickup shipping method.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	protected static function order_has_pickup_method( $order ) {
		foreach ( $order->get_items( 'shipping' ) as $item ) {
			if ( in_array( $item->get_method_id(), self::PICKUP_METHODS, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Which pickup statuses exist on this store (the custom ones are only
	 * registered while their setting is on).
	 *
	 * @return array status => enabled
	 */
	protected static function statuses_enabled() {
		return array(
			'processing'   => true,
			'ready-pickup' => (bool) get_option( 'wclp_status_ready_pickup' ),
			'pickup'       => (bool) get_option( 'wclp_status_picked_up' ),
		);
	}

	/**
	 * Shape one order for list output.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	protected static function shape_order_row( $order ) {
		return array(
			'order_id'     => $order->get_id(),
			'order_number' => $order->get_order_number(),
			'status'       => $order->get_status(),
			'date_created' => $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i' ) : '',
			'customer'     => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'item_count'   => (int) $order->get_item_count(),
			'total'        => $order->get_total(),
			'currency'     => $order->get_currency(),
		);
	}

	/**
	 * Count orders in one status (optionally only those modified since a date).
	 *
	 * @param string $status        Status slug (without wc-).
	 * @param string $modified_from Y-m-d to count only recently updated orders.
	 * @return int
	 */
	protected static function count_orders( $status, $modified_from = '' ) {
		$args = array(
			'status'   => array( $status ),
			'paginate' => true,
			'limit'    => 1,
			'return'   => 'ids',
		);
		if ( '' !== $modified_from ) {
			$args['date_modified'] = '>=' . $modified_from;
		}
		$query = wc_get_orders( $args );
		return isset( $query->total ) ? (int) $query->total : 0;
	}

	/*
	|--------------------------------------------------------------------------
	| Tools
	|--------------------------------------------------------------------------
	*/

	/**
	 * The store's pickup location(s).
	 *
	 * @param array $args Tool args.
	 * @return array|WP_Error
	 */
	public static function list_pickup_locations( $args ) {
		if ( ! self::is_admin_user() ) {
			return self::deny();
		}

		$rows = self::location_rows();
		if ( empty( $rows ) ) {
			return new WP_Error( 'alp_no_locations', __( 'No pickup location is configured yet. Add one under WooCommerce > Local Pickup > Locations.', 'advanced-local-pickup-for-woocommerce' ) );
		}

		$default_id = self::default_location_id( $rows );
		$out        = array();
		foreach ( $rows as $row ) {
			$out[] = self::shape_location( $row, $default_id );
		}

		return array(
			'count'               => count( $out ),
			'default_location_id' => $default_id,
			'locations'           => $out,
		);
	}

	/**
	 * Local-pickup orders by status.
	 *
	 * @param array $args Tool args.
	 * @return array|WP_Error
	 */
	public static function list_pickup_orders( $args ) {
		if ( ! self::is_admin_user() ) {
			return self::deny();
		}

		$status  = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'ready-pickup';
		$enabled = self::statuses_enabled();

		if ( ! array_key_exists( $status, $enabled ) ) {
			return new WP_Error( 'alp_bad_status', __( 'Unknown status. Use processing, ready-pickup or pickup.', 'advanced-local-pickup-for-woocommerce' ) );
		}
		if ( ! $enabled[ $status ] ) {
			return new WP_Error( 'alp_status_disabled', __( 'That pickup status is disabled on this store. Enable it under WooCommerce > Local Pickup > Settings first.', 'advanced-local-pickup-for-woocommerce' ) );
		}

		$limit  = isset( $args['limit'] ) ? max( 1, min( 50, absint( $args['limit'] ) ) ) : 20;
		$offset = isset( $args['offset'] ) ? max( 0, absint( $args['offset'] ) ) : 0;

		if ( 'processing' === $status ) {
			// Processing orders are not all pickup orders: scan the most recent
			// ones and keep those placed with a pickup shipping method.
			$scan_cap = 100;
			$orders   = wc_get_orders(
				array(
					'status'  => array( 'processing' ),
					'limit'   => $scan_cap,
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'objects',
				)
			);

			$matches = array();
			foreach ( (array) $orders as $order ) {
				if ( $order instanceof WC_Order && self::order_has_pickup_method( $order ) ) {
					$matches[] = $order;
				}
			}

			$page = array_slice( $matches, $offset, $limit );
			$out  = array_map( array( __CLASS__, 'shape_order_row' ), $page );

			$result = array(
				'status' => $status,
				'count'  => count( $out ),
				'total'  => count( $matches ),
				'orders' => $out,
			);
			if ( count( (array) $orders ) >= $scan_cap ) {
				/* translators: %d: number of orders scanned. */
				$result['note'] = sprintf( __( 'Only the %d most recent processing orders were scanned; older pickup orders may exist.', 'advanced-local-pickup-for-woocommerce' ), $scan_cap );
			}
			return $result;
		}

		// ready-pickup / pickup ARE pickup statuses — every order in them counts.
		$query = wc_get_orders(
			array(
				'status'   => array( $status ),
				'paginate' => true,
				'limit'    => $limit,
				'offset'   => $offset,
				'orderby'  => 'date',
				'order'    => 'DESC',
				'return'   => 'objects',
			)
		);

		$out = array();
		foreach ( (array) $query->orders as $order ) {
			$out[] = self::shape_order_row( $order );
		}

		return array(
			'status' => $status,
			'count'  => count( $out ),
			'total'  => (int) $query->total,
			'offset' => $offset,
			'orders' => $out,
		);
	}

	/**
	 * Full pickup detail for one order.
	 *
	 * @param array $args Tool args.
	 * @return array|WP_Error
	 */
	public static function get_order_pickup_details( $args ) {
		if ( ! self::is_admin_user() ) {
			return self::deny();
		}

		$order_id = isset( $args['order_id'] ) ? absint( $args['order_id'] ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'alp_no_order', __( 'Order not found.', 'advanced-local-pickup-for-woocommerce' ) );
		}

		$items = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = array(
				'name'       => $item->get_name(),
				'quantity'   => (int) $item->get_quantity(),
				'product_id' => (int) $item->get_product_id(),
			);
		}

		$rows       = self::location_rows();
		$default_id = self::default_location_id( $rows );
		$location   = null;
		foreach ( $rows as $row ) {
			if ( (int) $row->id === $default_id ) {
				$location = self::shape_location( $row, $default_id );
				break;
			}
		}
		if ( null === $location && $rows ) {
			$location = self::shape_location( $rows[0], $default_id );
		}

		return array(
			'order_id'        => $order->get_id(),
			'order_number'    => $order->get_order_number(),
			'status'          => $order->get_status(),
			'is_pickup_order' => self::order_has_pickup_method( $order ),
			'date_created'    => $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i' ) : '',
			'customer'        => array(
				'name'  => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'email' => $order->get_billing_email(),
				'phone' => $order->get_billing_phone(),
			),
			'items'           => $items,
			'total'           => $order->get_total(),
			'currency'        => $order->get_currency(),
			'pickup_location' => $location,
		);
	}

	/**
	 * Zero-input store-wide pickup overview.
	 *
	 * @param array $args Tool args.
	 * @return array|WP_Error
	 */
	public static function get_pickup_summary( $args ) {
		if ( ! self::is_admin_user() ) {
			return self::deny();
		}

		$enabled = self::statuses_enabled();
		$today   = gmdate( 'Y-m-d' );

		$rows       = self::location_rows();
		$default_id = self::default_location_id( $rows );
		$name       = '';
		foreach ( $rows as $row ) {
			if ( (int) $row->id === $default_id ) {
				$name = self::text( $row->store_name );
				break;
			}
		}

		return array(
			'ready_for_pickup' => $enabled['ready-pickup'] ? self::count_orders( 'ready-pickup' ) : null,
			'picked_up_today'  => $enabled['pickup'] ? self::count_orders( 'pickup', $today ) : null,
			'picked_up_total'  => $enabled['pickup'] ? self::count_orders( 'pickup' ) : null,
			'statuses_enabled' => $enabled,
			'pickup_location'  => $name,
		);
	}

	/**
	 * Pickup configuration overview.
	 *
	 * @param array $args Tool args.
	 * @return array|WP_Error
	 */
	public static function get_pickup_settings( $args ) {
		if ( ! self::is_admin_user() ) {
			return self::deny();
		}

		$ready_email  = get_option( 'woocommerce_customer_ready_pickup_order_settings', array() );
		$pickup_email = get_option( 'woocommerce_customer_pickup_order_settings', array() );
		$instruction  = get_option( 'wclp_show_pickup_instruction', array() );

		return array(
			'statuses_enabled'     => self::statuses_enabled(),
			'emails'               => array(
				'ready_for_pickup' => isset( $ready_email['enabled'] ) ? ( 'yes' === $ready_email['enabled'] ) : false,
				'picked_up'        => isset( $pickup_email['enabled'] ) ? ( 'yes' === $pickup_email['enabled'] ) : false,
			),
			'instructions_shown'   => array(
				'processing_email'    => ! empty( $instruction['display_in_processing_email'] ),
				'order_received_page' => ! empty( $instruction['display_in_order_received_page'] ),
				'order_details_page'  => ! empty( $instruction['display_in_order_details_page'] ),
			),
			'processing_email_note' => self::text( get_option( 'wclp_processing_additional_content', '' ) ),
		);
	}
}
