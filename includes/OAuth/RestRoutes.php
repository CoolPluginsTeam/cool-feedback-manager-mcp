<?php
/**
 * OAuth REST routes (register + token).
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers OAuth token and dynamic client registration endpoints.
 */
class RestRoutes {

	/**
	 * OAuth store.
	 *
	 * @var OAuthStore
	 */
	private $store;

	/**
	 * Token manager.
	 *
	 * @var TokenManager
	 */
	private $tokens;

	/**
	 * Client credentials helper.
	 *
	 * @var ClientCredentials
	 */
	private $credentials;

	/**
	 * Constructor.
	 *
	 * @param OAuthStore        $store       OAuth store.
	 * @param TokenManager      $tokens      Token manager.
	 * @param ClientCredentials $credentials Client credentials helper.
	 */
	public function __construct( OAuthStore $store, TokenManager $tokens, ClientCredentials $credentials ) {
		$this->store       = $store;
		$this->tokens      = $tokens;
		$this->credentials = $credentials;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			CFMMCP_REST_NAMESPACE,
			'/oauth/register',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_register' ),
				'permission_callback' => array( $this, 'oauth_enabled' ),
			)
		);

		register_rest_route(
			CFMMCP_REST_NAMESPACE,
			'/oauth/token',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_token' ),
				'permission_callback' => array( $this, 'oauth_enabled' ),
			)
		);
	}

	/**
	 * @return bool
	 */
	public function oauth_enabled() {
		return Settings::is_enabled() && Settings::is_oauth_enabled();
	}

	/**
	 * Dynamic Client Registration (RFC 7591).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function handle_register( $request ) {
		$redirect_uris = $request->get_param( 'redirect_uris' );
		if ( ! is_array( $redirect_uris ) ) {
			$redirect_uris = array();
		}
		$redirect_uris = array_values( array_filter( $redirect_uris, 'is_string' ) );

		if ( empty( $redirect_uris ) ) {
			return $this->error( 'invalid_redirect_uri', 'At least one redirect_uri is required', 400 );
		}

		foreach ( $redirect_uris as $uri ) {
			if ( ! $this->is_redirect_allowed( $uri ) ) {
				return $this->error( 'invalid_redirect_uri', 'redirect_uri host not allowed: ' . $uri, 400 );
			}
		}

		$client_name = $request->get_param( 'client_name' );
		$client_name = is_string( $client_name ) && '' !== $client_name ? $client_name : 'MCP Client';

		$client_id = 'cfmmcp_' . bin2hex( random_bytes( 16 ) );
		$client    = array(
			'client_id'                  => $client_id,
			'redirect_uris'              => $redirect_uris,
			'client_name'                => $client_name,
			'token_endpoint_auth_method' => 'none',
			'grant_types'                => array( 'authorization_code', 'refresh_token' ),
			'response_types'             => array( 'code' ),
			'scope'                      => OAuthConfig::SCOPE,
			'created_at'                 => time(),
		);
		$this->store->save_client( $client );

		$response = new \WP_REST_Response(
			array(
				'client_id'                  => $client_id,
				'client_id_issued_at'        => $client['created_at'],
				'redirect_uris'              => $redirect_uris,
				'token_endpoint_auth_method' => 'none',
				'grant_types'                => $client['grant_types'],
				'response_types'             => $client['response_types'],
				'scope'                      => OAuthConfig::SCOPE,
				'client_name'                => $client_name,
			),
			201
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Token endpoint.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function handle_token( $request ) {
		$grant_type = (string) $request->get_param( 'grant_type' );

		if ( 'authorization_code' === $grant_type ) {
			return $this->grant_authorization_code( $request );
		}
		if ( 'refresh_token' === $grant_type ) {
			return $this->grant_refresh_token( $request );
		}
		return $this->error( 'unsupported_grant_type', 'Unsupported grant_type', 400 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	private function grant_authorization_code( $request ) {
		$code_value    = (string) $request->get_param( 'code' );
		$code_verifier = (string) $request->get_param( 'code_verifier' );
		$client_id     = (string) $request->get_param( 'client_id' );
		$redirect_uri  = (string) $request->get_param( 'redirect_uri' );

		if ( '' === $code_value || '' === $code_verifier || '' === $client_id ) {
			return $this->error( 'invalid_request', 'Missing code, code_verifier, or client_id', 400 );
		}

		$client = $this->store->get_client( $client_id );
		if ( ! is_array( $client ) ) {
			return $this->error( 'invalid_client', 'Unknown client_id', 401 );
		}

		if ( $this->credentials->client_requires_secret( $client ) ) {
			$secret = $this->extract_client_secret( $request );
			if ( ! $this->credentials->verify_secret( $client_id, $secret ) ) {
				return $this->error( 'invalid_client', 'Invalid client credentials', 401 );
			}
		}

		$code = $this->store->consume_code( $code_value );
		if ( null === $code ) {
			return $this->error( 'invalid_grant', 'Authorization code is invalid or expired', 400 );
		}
		if ( (string) $code['client_id'] !== $client_id ) {
			return $this->error( 'invalid_grant', 'Authorization code was issued to another client', 400 );
		}
		if ( '' !== $redirect_uri && (string) $code['redirect_uri'] !== $redirect_uri ) {
			return $this->error( 'invalid_grant', 'redirect_uri mismatch', 400 );
		}
		if ( ! Pkce::verify_s256( $code_verifier, (string) $code['code_challenge'] ) ) {
			return $this->error( 'invalid_grant', 'PKCE verification failed', 400 );
		}

		$user_id = (int) $code['user_id'];
		if ( $user_id <= 0 || ! user_can( $user_id, CFMMCP_CAPABILITY ) ) {
			return $this->error( 'invalid_grant', 'User is not authorized for MCP access', 400 );
		}

		$token_set = $this->tokens->issue_token_set(
			$user_id,
			$client_id,
			(string) $code['scope'],
			(string) $code['resource']
		);

		return $this->token_response( $token_set );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	private function grant_refresh_token( $request ) {
		$refresh_token = (string) $request->get_param( 'refresh_token' );
		$client_id     = (string) $request->get_param( 'client_id' );

		if ( '' === $refresh_token || '' === $client_id ) {
			return $this->error( 'invalid_request', 'Missing refresh_token or client_id', 400 );
		}

		$client = $this->store->get_client( $client_id );
		if ( ! is_array( $client ) ) {
			return $this->error( 'invalid_client', 'Unknown client_id', 401 );
		}

		if ( $this->credentials->client_requires_secret( $client ) ) {
			$secret = $this->extract_client_secret( $request );
			if ( ! $this->credentials->verify_secret( $client_id, $secret ) ) {
				return $this->error( 'invalid_client', 'Invalid client credentials', 401 );
			}
		}

		$token_set = $this->tokens->refresh( $refresh_token, $client_id );
		if ( null === $token_set ) {
			return $this->error( 'invalid_grant', 'The refresh token is invalid or expired', 400 );
		}

		return $this->token_response( $token_set );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return string
	 */
	private function extract_client_secret( $request ) {
		$secret = (string) $request->get_param( 'client_secret' );
		if ( '' !== $secret ) {
			return $secret;
		}

		$auth = BearerAuth::authorization_header();
		if ( preg_match( '/^Basic\s+(.+)$/i', $auth['value'], $matches ) ) {
			$decoded = base64_decode( $matches[1], true );
			if ( is_string( $decoded ) && false !== strpos( $decoded, ':' ) ) {
				$parts = explode( ':', $decoded, 2 );
				return (string) ( $parts[1] ?? '' );
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $token_set Token response.
	 * @return \WP_REST_Response
	 */
	private function token_response( array $token_set ) {
		$response = new \WP_REST_Response( $token_set, 200 );
		$response->header( 'Cache-Control', 'no-store' );
		$response->header( 'Pragma', 'no-cache' );
		return $response;
	}

	/**
	 * @param string $code        Error code.
	 * @param string $description Description.
	 * @param int    $status      HTTP status.
	 * @return \WP_REST_Response
	 */
	private function error( $code, $description, $status ) {
		$response = new \WP_REST_Response(
			array(
				'error'             => $code,
				'error_description' => $description,
			),
			$status
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * @param string $uri Redirect URI.
	 * @return bool
	 */
	private function is_redirect_allowed( $uri ) {
		$host   = wp_parse_url( $uri, PHP_URL_HOST );
		$scheme = wp_parse_url( $uri, PHP_URL_SCHEME );
		if ( ! is_string( $host ) ) {
			return false;
		}

		if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) ) {
			return true;
		}

		$allowed = array( 'claude.ai', 'claude.com', 'anthropic.com' );
		/**
		 * Filter additional allowed OAuth redirect hosts.
		 *
		 * @param string[] $hosts Hostnames permitted as redirect targets.
		 */
		$extra = apply_filters( 'cfmmcp_oauth_allowed_redirect_hosts', array() );
		if ( is_array( $extra ) ) {
			$allowed = array_merge( $allowed, array_values( array_filter( $extra, 'is_string' ) ) );
		}

		if ( 'https' !== $scheme ) {
			return false;
		}

		foreach ( $allowed as $allowed_host ) {
			if ( self::host_matches( $host, $allowed_host ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $host    Request host.
	 * @param string $allowed Allowed host.
	 * @return bool
	 */
	private static function host_matches( $host, $allowed ) {
		if ( $host === $allowed ) {
			return true;
		}
		$suffix = '.' . $allowed;
		return strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix;
	}
}
