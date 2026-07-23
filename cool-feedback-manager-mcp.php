<?php
/**
 * Plugin Name:       Cool Feedback Manager MCP
 * Plugin URI:        https://coolplugins.net/cool-feedback-manager-mcp/
 * Description:       Read-only MCP server exposing Feedback Manager data to AI clients via WordPress Abilities API and MCP Adapter.
 * Version:           1.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Cool Plugins
 * Author URI:        https://coolplugins.net/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cool-feedback-manager-mcp
 * Domain Path:       /languages
 *
 * @package CoolFeedbackManagerMCP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin constants.
 */
define( 'CFMMCP_VERSION', '1.0.0' );
define( 'CFMMCP_FILE', __FILE__ );
define( 'CFMMCP_PATH', plugin_dir_path( __FILE__ ) );
define( 'CFMMCP_URL', plugin_dir_url( __FILE__ ) );
define( 'CFMMCP_BASENAME', plugin_basename( __FILE__ ) );
define( 'CFMMCP_REST_NAMESPACE', 'cfmmcp' );
define( 'CFMMCP_OPTION_KEY', 'cfmmcp_settings' );
define( 'CFMMCP_CAPABILITY', 'manage_options' );

$cfmmcp_autoloader = CFMMCP_PATH . 'vendor/autoload_packages.php';
if ( is_readable( $cfmmcp_autoloader ) ) {
	require_once $cfmmcp_autoloader;
}

/**
 * PSR-4 style autoloader for CoolFeedbackManagerMCP namespace.
 *
 * @param string $class Fully-qualified class name.
 * @return void
 */
function cfmmcp_autoload( $class ) {
	$prefix = 'CoolFeedbackManagerMCP\\';

	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}

	$relative = substr( $class, strlen( $prefix ) );
	$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
	$file     = CFMMCP_PATH . 'includes/' . $relative . '.php';

	if ( is_readable( $file ) ) {
		require_once $file;
	}
}
spl_autoload_register( 'cfmmcp_autoload' );

/**
 * Activation: seed defaults, create log table, generate API token if missing.
 *
 * @return void
 */
function cfmmcp_activate() {
	require_once CFMMCP_PATH . 'includes/Core/Activator.php';
	CoolFeedbackManagerMCP\Core\Activator::activate();
}
register_activation_hook( __FILE__, 'cfmmcp_activate' );

/**
 * Deactivation: clear scheduled events / transients.
 *
 * @return void
 */
function cfmmcp_deactivate() {
	require_once CFMMCP_PATH . 'includes/Core/Deactivator.php';
	CoolFeedbackManagerMCP\Core\Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'cfmmcp_deactivate' );

/**
 * Boot the plugin after all plugins are loaded.
 *
 * @return void
 */
function cfmmcp_boot() {
	$plugin = CoolFeedbackManagerMCP\Core\Plugin::instance();
	$plugin->init();
}
add_action( 'plugins_loaded', 'cfmmcp_boot' );
