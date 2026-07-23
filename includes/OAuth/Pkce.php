<?php
/**
 * PKCE verification (RFC 7636).
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Validates S256 code challenges.
 */
class Pkce {

	/**
	 * Verify a PKCE code_verifier against an S256 code_challenge.
	 *
	 * @param string $verifier  Code verifier from token request.
	 * @param string $challenge Code challenge from authorize request.
	 * @return bool
	 */
	public static function verify_s256( $verifier, $challenge ) {
		if ( '' === $verifier || '' === $challenge ) {
			return false;
		}
		$computed = OAuthConfig::base64url( hash( 'sha256', $verifier, true ) );
		return hash_equals( $challenge, $computed );
	}
}
