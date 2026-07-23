<?php
/**
 * OAuth server bootstrap.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\OAuth;

defined( 'ABSPATH' ) || exit;

/**
 * Wires OAuth discovery, routes, authorization, and bearer auth.
 */
class OAuthServer {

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
	 * Metadata handler.
	 *
	 * @var Metadata
	 */
	private $metadata;

	/**
	 * REST routes.
	 *
	 * @var RestRoutes
	 */
	private $rest;

	/**
	 * Authorize handler.
	 *
	 * @var AuthorizeHandler
	 */
	private $authorize;

	/**
	 * Bearer auth.
	 *
	 * @var BearerAuth
	 */
	private $bearer;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->store       = new OAuthStore();
		$this->tokens      = new TokenManager( $this->store );
		$this->credentials = new ClientCredentials( $this->store );
		$this->metadata    = new Metadata();
		$this->rest        = new RestRoutes( $this->store, $this->tokens, $this->credentials );
		$this->authorize   = new AuthorizeHandler( $this->store );
		$this->bearer      = new BearerAuth( $this->tokens, $this->metadata );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		$this->metadata->hooks();
		$this->rest->hooks();
		$this->authorize->hooks();
		$this->bearer->hooks();
	}

	/**
	 * Ensure static OAuth client exists (activation).
	 *
	 * @return void
	 */
	public function ensure_credentials() {
		OAuthConfig::signing_key();
		$this->credentials->ensure_static_client();
		HtaccessHelper::ensure_auth_rules();
	}

	/**
	 * @return ClientCredentials
	 */
	public function credentials() {
		return $this->credentials;
	}

	/**
	 * @return OAuthStore
	 */
	public function store() {
		return $this->store;
	}
}
