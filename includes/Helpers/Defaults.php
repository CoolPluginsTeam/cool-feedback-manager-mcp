<?php
/**
 * Default configuration values.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Central defaults for settings and query limits.
 */
class Defaults {

	/**
	 * Default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		return array(
			'enabled'             => true,
			'oauth_enabled'       => true,
			'default_page_size'   => 20,
			'max_page_size'       => 100,
		);
	}

	/**
	 * Allowed sort directions.
	 *
	 * @return string[]
	 */
	public static function sort_directions() {
		return array( 'ASC', 'DESC' );
	}
}
