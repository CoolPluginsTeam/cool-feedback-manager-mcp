<?php
/**
 * Plugin activation routines.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Core;

use CoolFeedbackManagerMCP\Helpers\Defaults;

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
		flush_rewrite_rules();
	}
}
