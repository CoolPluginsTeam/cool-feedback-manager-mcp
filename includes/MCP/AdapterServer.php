<?php
/**
 * Official WordPress MCP Adapter server wiring.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\MCP;

use CoolFeedbackManagerMCP\Abilities\AbilityRegistrar;
use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Creates a custom MCP Adapter server exposing Feedback Manager abilities as tools.
 */
class AdapterServer {

	/**
	 * Server ID used by MCP Adapter / WP-CLI.
	 */
	const SERVER_ID = 'cool-feedback-manager-mcp';

	/**
	 * REST namespace (endpoint: /wp-json/cfmmcp/mcp).
	 */
	const ROUTE_NAMESPACE = 'cfmmcp';

	/**
	 * REST route.
	 */
	const ROUTE = 'mcp';

	/**
	 * Ability registrar.
	 *
	 * @var AbilityRegistrar
	 */
	private $abilities;

	/**
	 * Whether adapter bootstrap was attempted.
	 *
	 * @var bool
	 */
	private $bootstrapped = false;

	/**
	 * Constructor.
	 *
	 * @param AbilityRegistrar $abilities Ability registrar.
	 */
	public function __construct( AbilityRegistrar $abilities ) {
		$this->abilities = $abilities;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'mcp_adapter_init', array( $this, 'create_server' ) );
		add_action( 'admin_notices', array( $this, 'maybe_admin_notice' ) );

		if ( did_action( 'plugins_loaded' ) ) {
			$this->bootstrap_adapter();
		} else {
			add_action( 'plugins_loaded', array( $this, 'bootstrap_adapter' ), 20 );
		}
	}

	/**
	 * Transport permission: WordPress Application Password / logged-in admin.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function check_transport_permission( $request ) {
		unset( $request );
		return is_user_logged_in() && current_user_can( CFMMCP_CAPABILITY );
	}

	/**
	 * Ensure MCP Adapter singleton is initialized.
	 *
	 * @return void
	 */
	public function bootstrap_adapter() {
		if ( $this->bootstrapped ) {
			return;
		}
		$this->bootstrapped = true;

		if ( ! class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
			return;
		}

		\WP\MCP\Core\McpAdapter::instance();
	}

	/**
	 * Create the custom MCP server during mcp_adapter_init.
	 *
	 * @param \WP\MCP\Core\McpAdapter $adapter Adapter instance.
	 * @return void
	 */
	public function create_server( $adapter ) {
		if ( ! Settings::is_enabled() ) {
			return;
		}

		if ( ! $adapter instanceof \WP\MCP\Core\McpAdapter ) {
			return;
		}

		$ability_ids = $this->abilities->ability_ids();
		if ( empty( $ability_ids ) ) {
			return;
		}

		$result = $adapter->create_server(
			self::SERVER_ID,
			self::ROUTE_NAMESPACE,
			self::ROUTE,
			'Cool Feedback Manager MCP',
			__( 'Read-only Feedback Manager data for AI clients.', 'cool-feedback-manager-mcp' ),
			CFMMCP_VERSION,
			array( \WP\MCP\Transport\HttpTransport::class ),
			\WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler::class,
			\WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler::class,
			$ability_ids,
			array(),
			array(),
			array( $this, 'check_transport_permission' )
		);

		if ( is_wp_error( $result ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'CFMMCP MCP server error: ' . $result->get_error_message() );
		}
	}

	/**
	 * Public MCP endpoint URL.
	 *
	 * @return string
	 */
	public static function endpoint_url() {
		return rest_url( self::ROUTE_NAMESPACE . '/' . self::ROUTE );
	}

	/**
	 * Whether required WordPress AI building blocks are available.
	 *
	 * @return bool
	 */
	public static function dependencies_available() {
		return function_exists( 'wp_register_ability' )
			&& class_exists( '\WP\MCP\Core\McpAdapter' );
	}

	/**
	 * Admin notice when Abilities API or MCP Adapter is missing.
	 *
	 * @return void
	 */
	public function maybe_admin_notice() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}

		if ( self::dependencies_available() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'cfmmcp' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__(
			'Cool Feedback Manager MCP requires WordPress 6.9+ (Abilities API) and the wordpress/mcp-adapter package. Run composer install in the plugin directory.',
			'cool-feedback-manager-mcp'
		);
		echo '</p></div>';
	}
}
