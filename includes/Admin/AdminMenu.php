<?php
/**
 * Admin menu and page router.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin;

use CoolFeedbackManagerMCP\Admin\Pages\AboutPage;
use CoolFeedbackManagerMCP\Admin\Pages\ConnectionsPage;
use CoolFeedbackManagerMCP\Admin\Pages\DashboardPage;
use CoolFeedbackManagerMCP\Admin\Pages\SettingsPage;
use CoolFeedbackManagerMCP\Admin\Pages\ToolsPage;
use CoolFeedbackManagerMCP\Core\Plugin;
use CoolFeedbackManagerMCP\MCP\ToolRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Cool Feedback Manager MCP admin pages.
 */
class AdminMenu {

	/**
	 * Tool registry.
	 *
	 * @var ToolRegistry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param ToolRegistry $registry Registry.
	 */
	public function __construct( ToolRegistry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Hook into admin.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_filter( 'plugin_action_links_' . CFMMCP_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Add Settings link on the Plugins screen.
	 *
	 * @param array<string, string> $links Existing action links.
	 * @return array<string, string>
	 */
	public function plugin_action_links( $links ) {
		$settings_url = admin_url( 'admin.php?page=cfmmcp-settings' );
		$settings     = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $settings_url ),
			esc_html__( 'Settings', 'cool-feedback-manager-mcp' )
		);

		return array_merge( array( 'settings' => $settings ), $links );
	}

	/**
	 * Register top-level menu + subpages.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Cool Feedback Manager MCP', 'cool-feedback-manager-mcp' ),
			__( 'Cool Feedback MCP', 'cool-feedback-manager-mcp' ),
			CFMMCP_CAPABILITY,
			'cfmmcp-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-rest-api',
			58
		);

		$subs = array(
			'cfmmcp-dashboard'   => array( __( 'Dashboard', 'cool-feedback-manager-mcp' ), array( $this, 'render_dashboard' ) ),
			'cfmmcp-connections' => array( __( 'Connections', 'cool-feedback-manager-mcp' ), array( $this, 'render_connections' ) ),
			'cfmmcp-tools'       => array( __( 'Tools', 'cool-feedback-manager-mcp' ), array( $this, 'render_tools' ) ),
			'cfmmcp-settings'    => array( __( 'Settings', 'cool-feedback-manager-mcp' ), array( $this, 'render_settings' ) ),
			'cfmmcp-about'       => array( __( 'About', 'cool-feedback-manager-mcp' ), array( $this, 'render_about' ) ),
		);

		foreach ( $subs as $slug => $cfg ) {
			add_submenu_page(
				'cfmmcp-dashboard',
				$cfg[0],
				$cfg[0],
				CFMMCP_CAPABILITY,
				$slug,
				$cfg[1]
			);
		}
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'cfmmcp-' ) ) {
			return;
		}

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
		remove_all_actions( 'user_admin_notices' );

		wp_enqueue_style(
			'cfmmcp-admin',
			CFMMCP_URL . 'assets/css/admin.css',
			array(),
			CFMMCP_VERSION
		);
		wp_enqueue_script(
			'cfmmcp-admin',
			CFMMCP_URL . 'assets/js/admin.js',
			array(),
			CFMMCP_VERSION,
			true
		);
	}

	/**
	 * Handle settings save.
	 *
	 * @return void
	 */
	public function handle_actions() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}

		if ( isset( $_POST['cfmmcp_save_settings'] ) ) {
			check_admin_referer( 'cfmmcp_save_settings' );
			$input = isset( $_POST['cfmmcp'] ) && is_array( $_POST['cfmmcp'] ) ? wp_unslash( $_POST['cfmmcp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			\CoolFeedbackManagerMCP\Helpers\Settings::update( $input );
		}

		if ( isset( $_POST['cfmmcp_regenerate_oauth'] ) ) {
			check_admin_referer( 'cfmmcp_regenerate_oauth' );
			Plugin::instance()->get_oauth_server()->credentials()->regenerate_static_client();
			Plugin::instance()->get_oauth_server()->store()->reset_dynamic_clients();
			wp_safe_redirect( admin_url( 'admin.php?page=cfmmcp-connections&cfmmcp_oauth_regenerated=1' ) );
			exit;
		}
	}

	/**
	 * @return void
	 */
	public function render_dashboard() {
		( new DashboardPage( $this->registry ) )->render();
	}

	/**
	 * @return void
	 */
	public function render_connections() {
		( new ConnectionsPage() )->render();
	}

	/**
	 * @return void
	 */
	public function render_tools() {
		( new ToolsPage( $this->registry ) )->render();
	}

	/**
	 * @return void
	 */
	public function render_settings() {
		( new SettingsPage() )->render();
	}

	/**
	 * @return void
	 */
	public function render_about() {
		( new AboutPage() )->render();
	}
}
