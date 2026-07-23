<?php
/**
 * Settings accessor with defaults merge.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Read/write plugin settings via Options API.
 */
class Settings {

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$stored = get_option( CFMMCP_OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, Defaults::settings() );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback if missing.
	 * @return mixed
	 */
	public static function get_value( $key, $default = null ) {
		$all = self::get();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Persist settings (sanitized).
	 *
	 * @param array<string, mixed> $settings Settings to save.
	 * @return bool
	 */
	public static function update( array $settings ) {
		$clean = self::sanitize( $settings );
		return update_option( CFMMCP_OPTION_KEY, $clean, false );
	}

	/**
	 * Sanitize settings payload.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ) {
		$defaults = Defaults::settings();

		return array(
			'enabled'           => ! empty( $input['enabled'] ),
			'oauth_enabled'     => ! empty( $input['oauth_enabled'] ),
			'default_page_size' => max( 1, min( 100, absint( $input['default_page_size'] ?? $defaults['default_page_size'] ) ) ),
			'max_page_size'     => max( 1, min( 500, absint( $input['max_page_size'] ?? $defaults['max_page_size'] ) ) ),
		);
	}

	/**
	 * Whether the MCP server is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) self::get_value( 'enabled', true );
	}

	/**
	 * Whether OAuth 2.1 is enabled for remote MCP clients (Claude web).
	 *
	 * @return bool
	 */
	public static function is_oauth_enabled() {
		return self::is_enabled() && (bool) self::get_value( 'oauth_enabled', true );
	}
}
