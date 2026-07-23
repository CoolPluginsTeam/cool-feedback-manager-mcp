<?php
/**
 * Apache/LiteSpeed Authorization header pass-through rules.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Ensures Authorization headers reach PHP on common Apache hosts.
 */
class HtaccessHelper {

	const MARKER = 'Cool Feedback Manager MCP OAuth';

	/**
	 * Insert Authorization pass-through rules into .htaccess.
	 *
	 * @return void
	 */
	public static function ensure_auth_rules() {
		$htaccess = self::htaccess_path();
		if ( '' === $htaccess ) {
			return;
		}

		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}

		insert_with_markers(
			$htaccess,
			self::MARKER,
			array(
				'<IfModule mod_setenvif.c>',
				'SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1',
				'</IfModule>',
				'<IfModule mod_rewrite.c>',
				'RewriteEngine On',
				'RewriteCond %{HTTP:Authorization} .',
				'RewriteRule ^ - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]',
				'</IfModule>',
			)
		);
	}

	/**
	 * Remove plugin marker block from .htaccess.
	 *
	 * @return void
	 */
	public static function remove_auth_rules() {
		$htaccess = self::htaccess_path();
		if ( '' === $htaccess ) {
			return;
		}
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		insert_with_markers( $htaccess, self::MARKER, array() );
	}

	/**
	 * @return string Writable .htaccess path or empty string.
	 */
	private static function htaccess_path() {
		global $is_apache, $is_litespeed;
		if ( empty( $is_apache ) && empty( $is_litespeed ) ) {
			return '';
		}
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$path = get_home_path() . '.htaccess';
		$dir  = dirname( $path );
		if ( file_exists( $path ) ? ! wp_is_writable( $path ) : ! wp_is_writable( $dir ) ) {
			return '';
		}
		return $path;
	}
}
