<?php
/**
 * OAuth authorization endpoint handler.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the browser-based OAuth authorization code flow.
 */
class AuthorizeHandler {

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
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_post_cfmmcp_oauth_authorize', array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_cfmmcp_oauth_authorize', array( $this, 'handle' ) );
	}

	/**
	 * Process authorize requests.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! Settings::is_enabled() || ! Settings::is_oauth_enabled() ) {
			wp_die( esc_html__( 'OAuth is disabled.', 'cool-feedback-manager-mcp' ), 403 );
		}

		$params = $this->collect_params();

		if ( 'approve' === $params['cfmmcp_consent'] ) {
			check_admin_referer( 'cfmmcp_oauth_consent', '_cfmmcp_oauth_nonce' );
		}

		if ( 'code' !== $params['response_type'] ) {
			$this->fail_request( $params, 'unsupported_response_type', 'Only response_type=code is supported' );
		}

		if ( '' === $params['client_id'] || '' === $params['redirect_uri'] ) {
			$this->fail_request( $params, 'invalid_request', 'Missing client_id or redirect_uri' );
		}

		$client = $this->store->get_client( $params['client_id'] );
		if ( ! is_array( $client ) ) {
			$this->fail_request( $params, 'invalid_client', 'Unknown client_id' );
		}

		if ( ! $this->redirect_uri_allowed( $client, $params['redirect_uri'] ) ) {
			$this->fail_request( $params, 'invalid_redirect_uri', 'redirect_uri is not registered for this client' );
		}

		if ( 'S256' !== $params['code_challenge_method'] || '' === $params['code_challenge'] ) {
			$this->fail_request( $params, 'invalid_request', 'PKCE S256 code_challenge is required' );
		}

		if ( '' !== $params['resource'] && ! $this->is_our_resource( $params['resource'] ) ) {
			$this->fail_request( $params, 'invalid_target', 'Unknown resource' );
		}

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $this->current_url() ) );
			exit;
		}

		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			$this->fail_request( $params, 'access_denied', 'Your WordPress account cannot access MCP tools' );
		}

		if ( 'approve' !== $params['cfmmcp_consent'] ) {
			$this->render_consent( $client, $params );
		}

		$scope    = '' !== $params['scope'] ? $params['scope'] : OAuthConfig::SCOPE;
		$resource = '' !== $params['resource'] ? $params['resource'] : OAuthConfig::resource_url();
		$code     = bin2hex( random_bytes( 32 ) );

		$this->store->save_code(
			$code,
			array(
				'client_id'      => $params['client_id'],
				'redirect_uri'   => $params['redirect_uri'],
				'code_challenge' => $params['code_challenge'],
				'scope'          => $scope,
				'resource'       => $resource,
				'user_id'        => get_current_user_id(),
			),
			OAuthConfig::CODE_TTL
		);

		$target = add_query_arg(
			array_filter(
				array(
					'code'  => $code,
					'state' => '' !== $params['state'] ? $params['state'] : null,
				)
			),
			$params['redirect_uri']
		);
		wp_redirect( $target ); // phpcs:ignore WordPress.Security.SafeRedirect -- validated redirect URI.
		exit;
	}

	/**
	 * @param array<string, mixed> $client Client record.
	 * @param array<string, string> $params Request params.
	 * @return void
	 */
	private function render_consent( array $client, array $params ) {
		$user = wp_get_current_user();
		$hidden = array(
			'action'                => 'cfmmcp_oauth_authorize',
			'response_type'         => 'code',
			'client_id'             => $params['client_id'],
			'redirect_uri'          => $params['redirect_uri'],
			'code_challenge'        => $params['code_challenge'],
			'code_challenge_method' => 'S256',
			'scope'                 => '' !== $params['scope'] ? $params['scope'] : OAuthConfig::SCOPE,
			'resource'              => '' !== $params['resource'] ? $params['resource'] : OAuthConfig::resource_url(),
		);
		if ( '' !== $params['state'] ) {
			$hidden['state'] = $params['state'];
		}

		$client_name = isset( $client['client_name'] ) ? (string) $client['client_name'] : 'MCP Client';
		$user_label  = $user->display_name ? $user->display_name : $user->user_login;

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo ConsentScreen::render( $hidden, admin_url( 'admin-post.php' ), $client_name, (string) $user_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * @return array<string, string>
	 */
	private function collect_params() {
		$get = static function ( $key ) {
			if ( ! isset( $_REQUEST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return '';
			}
			return trim( (string) wp_unslash( $_REQUEST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		};

		return array(
			'client_id'             => sanitize_text_field( $get( 'client_id' ) ),
			'redirect_uri'          => esc_url_raw( $get( 'redirect_uri' ) ),
			'response_type'         => sanitize_text_field( $get( 'response_type' ) ),
			'code_challenge'        => sanitize_text_field( $get( 'code_challenge' ) ),
			'code_challenge_method' => sanitize_text_field( $get( 'code_challenge_method' ) ),
			'scope'                 => sanitize_text_field( $get( 'scope' ) ),
			'state'                 => sanitize_text_field( $get( 'state' ) ),
			'resource'              => esc_url_raw( $get( 'resource' ) ),
			'cfmmcp_consent'        => sanitize_text_field( $get( 'cfmmcp_consent' ) ),
		);
	}

	/**
	 * @param array<string, mixed> $client       Client record.
	 * @param string               $redirect_uri Redirect URI.
	 * @return bool
	 */
	private function redirect_uri_allowed( array $client, $redirect_uri ) {
		$registered = isset( $client['redirect_uris'] ) && is_array( $client['redirect_uris'] ) ? $client['redirect_uris'] : array();
		if ( ! empty( $registered ) ) {
			return in_array( $redirect_uri, $registered, true );
		}

		$host   = wp_parse_url( $redirect_uri, PHP_URL_HOST );
		$scheme = wp_parse_url( $redirect_uri, PHP_URL_SCHEME );
		if ( ! is_string( $host ) || 'https' !== $scheme ) {
			return false;
		}
		if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) ) {
			return true;
		}
		foreach ( array( 'claude.ai', 'claude.com', 'anthropic.com' ) as $allowed ) {
			if ( self::host_matches( $host, $allowed ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param string $requested Resource URL from client.
	 * @return bool
	 */
	private function is_our_resource( $requested ) {
		$requested = untrailingslashit( $requested );
		if ( untrailingslashit( OAuthConfig::resource_url() ) === $requested ) {
			return true;
		}
		$query = (string) wp_parse_url( $requested, PHP_URL_QUERY );
		if ( '' !== $query ) {
			parse_str( $query, $query_vars );
			$rest_route = isset( $query_vars['rest_route'] ) && is_string( $query_vars['rest_route'] ) ? $query_vars['rest_route'] : '';
			if ( untrailingslashit( '/' . ltrim( $rest_route, '/' ) ) === '/' . OAuthConfig::server_route() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string, string> $params OAuth params.
	 * @param string                $error  Error code.
	 * @param string                $description Description.
	 * @return void
	 */
	private function fail_request( array $params, $error, $description ) {
		if ( '' !== $params['redirect_uri'] && $this->is_allowed_redirect_host( $params['redirect_uri'] ) ) {
			$this->redirect_error( $params['redirect_uri'], $error, $description, $params['state'] );
		}
		wp_die( esc_html( $description ), esc_html( $error ), array( 'response' => 400 ) );
	}

	/**
	 * @param string $redirect_uri Redirect URI.
	 * @return bool
	 */
	private function is_allowed_redirect_host( $redirect_uri ) {
		$host   = wp_parse_url( $redirect_uri, PHP_URL_HOST );
		$scheme = wp_parse_url( $redirect_uri, PHP_URL_SCHEME );
		if ( ! is_string( $host ) ) {
			return false;
		}
		if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) ) {
			return true;
		}
		if ( 'https' !== $scheme ) {
			return false;
		}
		foreach ( array( 'claude.ai', 'claude.com', 'anthropic.com' ) as $allowed ) {
			if ( self::host_matches( $host, $allowed ) ) {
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

	/**
	 * @param string $redirect_uri Redirect URI.
	 * @param string $error Error code.
	 * @param string $description Description.
	 * @param string $state OAuth state.
	 * @return void
	 */
	private function redirect_error( $redirect_uri, $error, $description, $state ) {
		$target = add_query_arg(
			array_filter(
				array(
					'error'             => $error,
					'error_description' => rawurlencode( $description ),
					'state'             => '' !== $state ? $state : null,
				)
			),
			$redirect_uri
		);
		wp_redirect( $target ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}

	/**
	 * @return string
	 */
	private function current_url() {
		$scheme = is_ssl() ? 'https://' : 'http://';
		$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return esc_url_raw( $scheme . $host . $uri );
	}
}
