<?php
/**
 * Plugin deactivation routines.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Core;

use CoolFeedbackManagerMCP\OAuth\HtaccessHelper;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin deactivation.
 */
class Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		HtaccessHelper::remove_auth_rules();
		flush_rewrite_rules();
	}
}
