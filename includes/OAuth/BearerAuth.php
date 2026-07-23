<?php
/**
 * Bearer token authentication for MCP transport.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Authenticates MCP requests using OAuth bearer tokens.
 */
class BearerAuth {

	/**
	 * Token manager.
	 *
	 * @var TokenManager
	 */
	private $tokens;

	/**
	 * Metadata helper.
	 *
	 * @var Metadata
	 */
	private $metadata;

	/**
	 * Constructor.
	 *
	 * @param TokenManager $tokens   Token manager.
	 * @param Metadata     $metadata Metadata helper.
	 */
	public function __construct( TokenManager $tokens, Metadata $metadata ) {
		$this->tokens   = $tokens;
		$this->metadata = $metadata;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'determine_current_user', array( $this, 'authenticate_bearer' ), 20 );
		add_filter( 'rest_pre_dispatch', array( $this, 'maybe_challenge' ), 10, 3 );
	}

	/**
	 * Resolve WordPress user from OAuth bearer token on MCP requests.
	 *
	 * @param int|false $user_id Current user ID.
	 * @return int|false
	 */
	public function authenticate_bearer( $user_id ) {
		if ( $user_id || ! Settings::is_enabled() || ! Settings::is_oauth_enabled() ) {
			return $user_id;
		}
		if ( ! $this->is_mcp_request() ) {
			return $user_id;
		}

		$token = $this->bearer_token();
		if ( '' === $token ) {
			return $user_id;
		}

		$resolved = $this->tokens->verify( $token, OAuthConfig::resource_url() );
		if ( null === $resolved || ! user_can( $resolved, CFMMCP_CAPABILITY ) ) {
			return $user_id;
		}

		return $resolved;
	}

	/**
	 * Issue a 401 with resource metadata for unauthenticated MCP requests.
	 *
	 * @param mixed            $result  Existing result.
	 * @param \WP_REST_Server  $server  REST server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function maybe_challenge( $result, $server, $request ) {
		unset( $server );

		if ( ! Settings::is_enabled() || ! Settings::is_oauth_enabled() ) {
			return $result;
		}

		$route  = (string) $request->get_route();
		$prefix = '/' . CFMMCP_REST_NAMESPACE . '/';
		$on_mcp = 0 === strpos( $route, $prefix . 'mcp' );

		if ( ! $on_mcp || null !== $result ) {
			return $result;
		}
		if ( is_user_logged_in() && current_user_can( CFMMCP_CAPABILITY ) ) {
			return $result;
		}

		$response = new \WP_REST_Response(
			array(
				'error'             => 'unauthorized',
				'error_description' => 'Authentication required',
			),
			401
		);
		$response->header(
			'WWW-Authenticate',
			'Bearer resource_metadata="' . esc_url_raw( OAuthConfig::protected_resource_metadata_url() ) . '"'
		);
		self::no_cache_headers( $response );
		return $response;
	}

	/**
	 * Extract bearer token from Authorization header.
	 *
	 * @return string
	 */
	private function bearer_token() {
		$header = self::authorization_header()['value'];
		if ( '' === $header ) {
			return '';
		}
		if ( preg_match( '/Bearer\s+(.+)/i', $header, $matches ) ) {
			return trim( $matches[1] );
		}
		return '';
	}

	/**
	 * Read Authorization header with common server fallbacks.
	 *
	 * @return array{value:string,source:string}
	 */
	public static function authorization_header() {
		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			return array(
				'value'  => (string) wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ),
				'source' => 'server',
			);
		}
		if ( ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			return array(
				'value'  => (string) wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ),
				'source' => 'redirect',
			);
		}
		foreach ( array( 'getallheaders', 'apache_request_headers' ) as $fn ) {
			if ( function_exists( $fn ) ) {
				foreach ( (array) $fn() as $name => $value ) {
					if ( 'authorization' === strtolower( (string) $name ) && '' !== (string) $value ) {
						return array(
							'value'  => (string) $value,
							'source' => $fn,
						);
					}
				}
			}
		}
		return array(
			'value'  => '',
			'source' => 'none',
		);
	}

	/**
	 * @param \WP_REST_Response $response Response.
	 * @return void
	 */
	private static function no_cache_headers( $response ) {
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	/**
	 * @return bool
	 */
	private function is_mcp_request() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return false;
		}

		$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$resource    = OAuthConfig::resource_path();

		if ( '' !== $resource && 0 === strpos( $path, $resource ) ) {
			return true;
		}

		$home_path  = OAuthConfig::home_path();
		$index_form = $home_path . '/index.php' . substr( $resource, strlen( $home_path ) );
		if ( '' !== $resource && 0 === strpos( $path, $index_form ) ) {
			return true;
		}

		$query = (string) wp_parse_url( $request_uri, PHP_URL_QUERY );
		if ( '' !== $query ) {
			parse_str( $query, $query_vars );
			$rest_route = isset( $query_vars['rest_route'] ) && is_string( $query_vars['rest_route'] )
				? $query_vars['rest_route']
				: '';
			if ( '' !== $rest_route && 0 === strpos( '/' . ltrim( $rest_route, '/' ), '/' . OAuthConfig::server_route() ) ) {
				return true;
			}
		}

		return false;
	}
}
