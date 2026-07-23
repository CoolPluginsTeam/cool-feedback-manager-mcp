<?php
/**
 * Static OAuth client credentials for Claude web.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Generates and validates the admin-managed Claude web OAuth client.
 */
class ClientCredentials {

	const PENDING_SECRET_TRANSIENT = 'cfmmcp_oauth_pending_secret';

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
	 * Ensure a static client exists (activation / first use).
	 *
	 * @return array<string, mixed> Client record (without plaintext secret).
	 */
	public function ensure_static_client() {
		$existing = $this->store->static_client();
		if ( is_array( $existing ) && ! empty( $existing['client_id'] ) ) {
			return $existing;
		}
		return $this->regenerate_static_client();
	}

	/**
	 * Generate new static client credentials.
	 *
	 * @return array<string, mixed> Client record (without plaintext secret).
	 */
	public function regenerate_static_client() {
		$client_id     = 'cfmmcp_' . bin2hex( random_bytes( 16 ) );
		$client_secret = bin2hex( random_bytes( 32 ) );

		$client = array(
			'client_id'                  => $client_id,
			'client_secret_hash'         => wp_hash_password( $client_secret ),
			'client_name'                => 'Claude Web Connector',
			'redirect_uris'              => array(),
			'token_endpoint_auth_method' => 'client_secret_post',
			'grant_types'                => array( 'authorization_code', 'refresh_token' ),
			'response_types'             => array( 'code' ),
			'scope'                      => OAuthConfig::SCOPE,
			'created_at'                 => time(),
			'is_static'                  => true,
		);

		$this->store->save_static_client( $client );
		set_transient( self::PENDING_SECRET_TRANSIENT, $client_secret, 300 );

		unset( $client['client_secret_hash'] );
		return $client;
	}

	/**
	 * Plaintext secret shown once after generation (if available).
	 *
	 * @return string
	 */
	public function get_pending_secret() {
		$secret = get_transient( self::PENDING_SECRET_TRANSIENT );
		return is_string( $secret ) ? $secret : '';
	}

	/**
	 * Clear the one-time secret display transient.
	 *
	 * @return void
	 */
	public function clear_pending_secret() {
		delete_transient( self::PENDING_SECRET_TRANSIENT );
	}

	/**
	 * Current static client ID for admin display.
	 *
	 * @return string
	 */
	public function get_client_id() {
		$client = $this->store->static_client();
		return is_array( $client ) ? (string) ( $client['client_id'] ?? '' ) : '';
	}

	/**
	 * Verify a confidential client's secret.
	 *
	 * @param string $client_id     Client ID.
	 * @param string $client_secret Plaintext secret.
	 * @return bool
	 */
	public function verify_secret( $client_id, $client_secret ) {
		if ( '' === $client_id || '' === $client_secret ) {
			return false;
		}
		$client = $this->store->get_client( $client_id );
		if ( ! is_array( $client ) ) {
			return false;
		}
		$hash = (string) ( $client['client_secret_hash'] ?? '' );
		if ( '' === $hash ) {
			return false;
		}
		return wp_check_password( $client_secret, $hash );
	}

	/**
	 * Whether the client requires a secret at the token endpoint.
	 *
	 * @param array<string, mixed> $client Client record.
	 * @return bool
	 */
	public function client_requires_secret( array $client ) {
		$method = (string) ( $client['token_endpoint_auth_method'] ?? 'none' );
		return in_array( $method, array( 'client_secret_post', 'client_secret_basic' ), true );
	}
}
