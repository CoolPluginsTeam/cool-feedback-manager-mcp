<?php
/**
 * Main plugin bootstrapper (singleton).
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Core;

use CoolFeedbackManagerMCP\Abilities\AbilityRegistrar;
use CoolFeedbackManagerMCP\Admin\AdminMenu;
use CoolFeedbackManagerMCP\MCP\AdapterServer;
use CoolFeedbackManagerMCP\MCP\ToolRegistry;
use CoolFeedbackManagerMCP\OAuth\OAuthServer;

defined( 'ABSPATH' ) || exit;

/**
 * Orchestrates Abilities registration and MCP Adapter wiring.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Tool registry.
	 *
	 * @var ToolRegistry
	 */
	private $registry;

	/**
	 * Ability registrar.
	 *
	 * @var AbilityRegistrar
	 */
	private $abilities;

	/**
	 * MCP Adapter server wiring.
	 *
	 * @var AdapterServer
	 */
	private $adapter_server;

	/**
	 * OAuth authorization server.
	 *
	 * @var OAuthServer
	 */
	private $oauth_server;

	/**
	 * Get singleton.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->registry       = new ToolRegistry();
		$this->abilities      = new AbilityRegistrar( $this->registry );
		$this->adapter_server = new AdapterServer( $this->abilities );
		$this->oauth_server   = new OAuthServer();
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		load_plugin_textdomain( 'cool-feedback-manager-mcp', false, dirname( CFMMCP_BASENAME ) . '/languages' );

		$this->register_tools();
		$this->abilities->hooks();
		$this->oauth_server->hooks();
		$this->oauth_server->ensure_credentials();
		$this->adapter_server->hooks();

		if ( is_admin() ) {
			( new AdminMenu( $this->registry ) )->hooks();
		}

		/**
		 * Fires after Cool Feedback Manager MCP has initialized.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'cfmmcp_init', $this );
	}

	/**
	 * Discover tool classes (Ability execute layer).
	 *
	 * @return void
	 */
	public function register_tools() {
		$this->registry->discover( CFMMCP_PATH . 'includes/Tools' );

		/**
		 * Allow third parties to register additional read-only tools.
		 *
		 * @param ToolRegistry $registry Tool registry.
		 */
		do_action( 'cfmmcp_register_tools', $this->registry );
	}

	/**
	 * Expose registry.
	 *
	 * @return ToolRegistry
	 */
	public function get_registry() {
		return $this->registry;
	}

	/**
	 * Expose ability registrar.
	 *
	 * @return AbilityRegistrar
	 */
	public function get_abilities() {
		return $this->abilities;
	}

	/**
	 * Expose adapter server helper.
	 *
	 * @return AdapterServer
	 */
	public function get_adapter_server() {
		return $this->adapter_server;
	}

	/**
	 * Expose OAuth server helper.
	 *
	 * @return OAuthServer
	 */
	public function get_oauth_server() {
		return $this->oauth_server;
	}
}
