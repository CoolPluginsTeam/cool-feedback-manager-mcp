<?php
/**
 * OAuth persistence (clients, codes, refresh tokens).
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Stores OAuth clients and short-lived authorization artifacts.
 */
class OAuthStore {

	/**
	 * Save an OAuth client record.
	 *
	 * @param array<string, mixed> $client Client data including client_id.
	 * @return void
	 */
	public function save_client( array $client ) {
		$clients = $this->clients();
		$clients[ (string) $client['client_id'] ] = $client;
		update_option( OAuthConfig::OPTION_CLIENTS, $clients, false );
	}

	/**
	 * Fetch a client by ID.
	 *
	 * @param string $client_id Client identifier.
	 * @return array<string, mixed>|null
	 */
	public function get_client( $client_id ) {
		$clients = $this->clients();
		if ( isset( $clients[ $client_id ] ) && is_array( $clients[ $client_id ] ) ) {
			return $clients[ $client_id ];
		}

		$static = $this->static_client();
		if ( is_array( $static ) && (string) ( $static['client_id'] ?? '' ) === $client_id ) {
			return $static;
		}

		return null;
	}

	/**
	 * Persist the admin-managed static client (Claude web credentials).
	 *
	 * @param array<string, mixed> $client Client record.
	 * @return void
	 */
	public function save_static_client( array $client ) {
		update_option( OAuthConfig::OPTION_STATIC_CLIENT, $client, false );
		$this->save_client( $client );
	}

	/**
	 * Static client used for Claude web Advanced settings.
	 *
	 * @return array<string, mixed>|null
	 */
	public function static_client() {
		$client = get_option( OAuthConfig::OPTION_STATIC_CLIENT );
		return is_array( $client ) ? $client : null;
	}

	/**
	 * Remove all dynamically registered clients.
	 *
	 * @return void
	 */
	public function reset_dynamic_clients() {
		update_option( OAuthConfig::OPTION_CLIENTS, array(), false );
	}

	/**
	 * Save an authorization code.
	 *
	 * @param string               $code Authorization code.
	 * @param array<string, mixed> $data Code payload.
	 * @param int                  $ttl  Lifetime in seconds.
	 * @return void
	 */
	public function save_code( $code, array $data, $ttl ) {
		set_transient( $this->code_key( $code ), $data, $ttl );
	}

	/**
	 * Consume a single-use authorization code.
	 *
	 * @param string $code Authorization code.
	 * @return array<string, mixed>|null
	 */
	public function consume_code( $code ) {
		$key  = $this->code_key( $code );
		$data = get_transient( $key );
		if ( false !== $data ) {
			delete_transient( $key );
			return is_array( $data ) ? $data : null;
		}
		return null;
	}

	/**
	 * Save a refresh token.
	 *
	 * @param string               $token Refresh token.
	 * @param array<string, mixed> $data  Token payload.
	 * @param int                  $ttl   Lifetime in seconds.
	 * @return void
	 */
	public function save_refresh( $token, array $data, $ttl ) {
		set_transient( $this->refresh_key( $token ), $data, $ttl );
	}

	/**
	 * Consume a refresh token (single use / rotation).
	 *
	 * @param string $token Refresh token.
	 * @return array<string, mixed>|null
	 */
	public function consume_refresh( $token ) {
		$key  = $this->refresh_key( $token );
		$data = get_transient( $key );
		if ( false !== $data ) {
			delete_transient( $key );
			return is_array( $data ) ? $data : null;
		}
		return null;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function clients() {
		$clients = get_option( OAuthConfig::OPTION_CLIENTS, array() );
		return is_array( $clients ) ? $clients : array();
	}

	/**
	 * @param string $code Authorization code.
	 * @return string
	 */
	private function code_key( $code ) {
		return 'cfmmcp_ac_' . hash( 'sha256', $code );
	}

	/**
	 * @param string $token Refresh token.
	 * @return string
	 */
	private function refresh_key( $token ) {
		return 'cfmmcp_rt_' . hash( 'sha256', $token );
	}
}
