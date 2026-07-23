<?php
/**
 * OAuth configuration and derived URLs.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Central OAuth constants and URL helpers.
 */
class OAuthConfig {

	const OPTION_SIGNING_KEY   = 'cfmmcp_oauth_signing_key';
	const OPTION_STATIC_CLIENT = 'cfmmcp_oauth_static_client';
	const OPTION_CLIENTS       = 'cfmmcp_oauth_clients';

	const ACCESS_TTL  = 3600;
	const REFRESH_TTL = 2592000;
	const CODE_TTL    = 600;
	const SCOPE       = 'mcp';

	/**
	 * MCP REST route segment (namespace/route).
	 *
	 * @return string
	 */
	public static function server_route() {
		return CFMMCP_REST_NAMESPACE . '/mcp';
	}

	/**
	 * Absolute MCP resource URL (token audience).
	 *
	 * @return string
	 */
	public static function resource_url() {
		return home_url( '/' . rest_get_url_prefix() . '/' . self::server_route() );
	}

	/**
	 * Path portion of the MCP resource URL.
	 *
	 * @return string
	 */
	public static function resource_path() {
		$path = wp_parse_url( self::resource_url(), PHP_URL_PATH );
		return is_string( $path ) ? $path : '';
	}

	/**
	 * WordPress install path prefix without trailing slash.
	 *
	 * @return string
	 */
	public static function home_path() {
		$path = wp_parse_url( home_url(), PHP_URL_PATH );
		return is_string( $path ) ? untrailingslashit( $path ) : '';
	}

	/**
	 * OAuth issuer (site home URL).
	 *
	 * @return string
	 */
	public static function issuer() {
		return untrailingslashit( home_url() );
	}

	/**
	 * Authorization endpoint URL.
	 *
	 * @return string
	 */
	public static function authorize_endpoint() {
		return admin_url( 'admin-post.php' ) . '?action=cfmmcp_oauth_authorize';
	}

	/**
	 * Token endpoint URL.
	 *
	 * @return string
	 */
	public static function token_endpoint() {
		return rest_url( CFMMCP_REST_NAMESPACE . '/oauth/token' );
	}

	/**
	 * Dynamic client registration endpoint URL.
	 *
	 * @return string
	 */
	public static function registration_endpoint() {
		return rest_url( CFMMCP_REST_NAMESPACE . '/oauth/register' );
	}

	/**
	 * Protected resource metadata URL for WWW-Authenticate challenges.
	 *
	 * @return string
	 */
	public static function protected_resource_metadata_url() {
		$suffix    = self::resource_path();
		$home_path = self::home_path();
		if ( '' !== $home_path && 0 === strpos( $suffix, $home_path . '/' ) ) {
			$suffix = substr( $suffix, strlen( $home_path ) );
		}
		return home_url( '/.well-known/oauth-protected-resource' . $suffix );
	}

	/**
	 * HMAC signing key for access tokens.
	 *
	 * @return string
	 */
	public static function signing_key() {
		$key = get_option( self::OPTION_SIGNING_KEY );
		if ( ! is_string( $key ) || '' === $key ) {
			$key = self::regenerate_signing_key();
		}
		return $key;
	}

	/**
	 * Generate and persist a new signing key.
	 *
	 * @return string
	 */
	public static function regenerate_signing_key() {
		$key = self::base64url( random_bytes( 48 ) );
		update_option( self::OPTION_SIGNING_KEY, $key, false );
		return $key;
	}

	/**
	 * URL-safe base64 encode.
	 *
	 * @param string $data Raw bytes.
	 * @return string
	 */
	public static function base64url( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * URL-safe base64 decode.
	 *
	 * @param string $data Encoded string.
	 * @return string
	 */
	public static function base64url_decode( $data ) {
		$decoded = base64_decode( strtr( $data, '-_', '+/' ), true );
		return false === $decoded ? '' : $decoded;
	}
}
