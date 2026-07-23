<?php
/**
 * OAuth token issuance and verification.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Issues audience-bound access tokens and rotating refresh tokens.
 */
class TokenManager {

	/**
	 * OAuth store.
	 *
	 * @var OAuthStore
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param OAuthStore $store OAuth store.
	 */
	public function __construct( OAuthStore $store ) {
		$this->store = $store;
	}

	/**
	 * Issue an access + refresh token pair.
	 *
	 * @param int    $user_id   WordPress user ID.
	 * @param string $client_id OAuth client ID.
	 * @param string $scope     Granted scope.
	 * @param string $resource  Resource audience.
	 * @return array<string, mixed>
	 */
	public function issue_token_set( $user_id, $client_id, $scope, $resource ) {
		$now    = time();
		$claims = array(
			'iss'       => OAuthConfig::issuer(),
			'sub'       => (string) $user_id,
			'aud'       => $resource,
			'scope'     => $scope,
			'client_id' => $client_id,
			'iat'       => $now,
			'exp'       => $now + OAuthConfig::ACCESS_TTL,
			'jti'       => bin2hex( random_bytes( 8 ) ),
		);
		$access  = Jwt::encode( $claims, OAuthConfig::signing_key() );
		$refresh = bin2hex( random_bytes( 32 ) );

		$this->store->save_refresh(
			$refresh,
			array(
				'user_id'   => (int) $user_id,
				'client_id' => $client_id,
				'scope'     => $scope,
				'resource'  => $resource,
			),
			OAuthConfig::REFRESH_TTL
		);

		return array(
			'access_token'  => $access,
			'token_type'    => 'Bearer',
			'expires_in'    => OAuthConfig::ACCESS_TTL,
			'refresh_token' => $refresh,
			'scope'         => $scope,
		);
	}

	/**
	 * Exchange a refresh token for a new token set.
	 *
	 * @param string $refresh_token Refresh token.
	 * @param string $client_id     OAuth client ID.
	 * @return array<string, mixed>|null
	 */
	public function refresh( $refresh_token, $client_id ) {
		$record = $this->store->consume_refresh( $refresh_token );
		if ( null === $record ) {
			return null;
		}
		if ( (string) $record['client_id'] !== $client_id ) {
			return null;
		}
		return $this->issue_token_set(
			(int) $record['user_id'],
			(string) $record['client_id'],
			(string) $record['scope'],
			(string) $record['resource']
		);
	}

	/**
	 * Verify a bearer access token for the MCP resource.
	 *
	 * @param string $token    Access token.
	 * @param string $resource Expected audience.
	 * @return int|null WordPress user ID or null.
	 */
	public function verify( $token, $resource ) {
		$claims = Jwt::decode( $token, OAuthConfig::signing_key() );
		if ( null === $claims ) {
			return null;
		}
		if ( ( $claims['iss'] ?? '' ) !== OAuthConfig::issuer() ) {
			return null;
		}
		if ( ( $claims['aud'] ?? '' ) !== $resource ) {
			return null;
		}
		$user_id = (int) ( $claims['sub'] ?? 0 );
		return $user_id > 0 ? $user_id : null;
	}
}
