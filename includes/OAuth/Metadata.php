<?php
/**
 * OAuth discovery metadata (RFC 8414 / RFC 9728).
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Serves well-known OAuth metadata for remote MCP clients.
 */
class Metadata {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'maybe_serve_metadata' ), 0 );
	}

	/**
	 * Serve /.well-known/oauth-* discovery documents.
	 *
	 * @return void
	 */
	public function maybe_serve_metadata() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );

		if ( '/.well-known/oauth-authorization-server' === $path ) {
			$this->send_json( $this->authorization_server_metadata() );
		}

		if ( 0 === strpos( $path, '/.well-known/oauth-protected-resource' ) ) {
			$this->send_json( $this->protected_resource_metadata() );
		}
	}

	/**
	 * RFC 8414 authorization server metadata.
	 *
	 * @return array<string, mixed>
	 */
	public function authorization_server_metadata() {
		return array(
			'issuer'                                => OAuthConfig::issuer(),
			'authorization_endpoint'                => OAuthConfig::authorize_endpoint(),
			'token_endpoint'                          => OAuthConfig::token_endpoint(),
			'registration_endpoint'                 => OAuthConfig::registration_endpoint(),
			'scopes_supported'                      => array( OAuthConfig::SCOPE ),
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'query' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'token_endpoint_auth_methods_supported' => array( 'none', 'client_secret_post', 'client_secret_basic' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
		);
	}

	/**
	 * RFC 9728 protected resource metadata.
	 *
	 * @return array<string, mixed>
	 */
	public function protected_resource_metadata() {
		return array(
			'resource'                  => OAuthConfig::resource_url(),
			'authorization_servers'     => array( OAuthConfig::issuer() ),
			'scopes_supported'          => array( OAuthConfig::SCOPE ),
			'bearer_methods_supported'  => array( 'header' ),
			'resource_name'             => get_bloginfo( 'name' ) . ' — Cool Feedback Manager MCP',
		);
	}

	/**
	 * @param array<string, mixed> $data Metadata payload.
	 * @return void
	 */
	private function send_json( array $data ) {
		if ( ! headers_sent() ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
			header( 'Access-Control-Allow-Origin: *' );
		}
		echo wp_json_encode( $data );
		exit;
	}
}
