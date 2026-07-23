<?php
/**
 * Minimal HS256 JWT helper.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Encode and decode plugin-issued access tokens.
 */
class Jwt {

	/**
	 * Encode claims into a JWT.
	 *
	 * @param array<string, mixed> $claims Token claims.
	 * @param string               $key    Signing key.
	 * @return string
	 */
	public static function encode( array $claims, $key ) {
		$header = array(
			'alg' => 'HS256',
			'typ' => 'JWT',
		);
		$segments = array(
			OAuthConfig::base64url( (string) wp_json_encode( $header ) ),
			OAuthConfig::base64url( (string) wp_json_encode( $claims ) ),
		);
		$signing_input = implode( '.', $segments );
		$signature     = hash_hmac( 'sha256', $signing_input, $key, true );
		$segments[]    = OAuthConfig::base64url( $signature );
		return implode( '.', $segments );
	}

	/**
	 * Decode and verify a JWT.
	 *
	 * @param string $jwt JWT string.
	 * @param string $key Signing key.
	 * @return array<string, mixed>|null
	 */
	public static function decode( $jwt, $key ) {
		$parts = explode( '.', $jwt );
		if ( 3 !== count( $parts ) ) {
			return null;
		}

		list( $header_b64, $payload_b64, $signature_b64 ) = $parts;
		$header = json_decode( OAuthConfig::base64url_decode( $header_b64 ), true );
		if ( ! is_array( $header ) || 'HS256' !== ( $header['alg'] ?? '' ) ) {
			return null;
		}

		$expected  = hash_hmac( 'sha256', $header_b64 . '.' . $payload_b64, $key, true );
		$signature = OAuthConfig::base64url_decode( $signature_b64 );
		if ( '' === $signature || ! hash_equals( $expected, $signature ) ) {
			return null;
		}

		$payload = json_decode( OAuthConfig::base64url_decode( $payload_b64 ), true );
		if ( ! is_array( $payload ) ) {
			return null;
		}
		if ( isset( $payload['exp'] ) && time() >= (int) $payload['exp'] ) {
			return null;
		}

		return $payload;
	}
}
