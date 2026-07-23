<?php
/**
 * Plugin activation routines.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Core;

use CoolFeedbackManagerMCP\Helpers\Defaults;
use CoolFeedbackManagerMCP\OAuth\OAuthServer;

defined( 'ABSPATH' ) || exit;

/**
 * Runs once on plugin activation.
 */
class Activator {

	/**
	 * Activate the plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( CFMMCP_OPTION_KEY ) ) {
			add_option( CFMMCP_OPTION_KEY, Defaults::settings(), '', false );
		}
		( new OAuthServer() )->ensure_credentials();
		flush_rewrite_rules();
	}
}
