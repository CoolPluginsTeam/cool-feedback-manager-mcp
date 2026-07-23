<?php
/**
 * Generates AI client connection configs.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Integrations;

use CoolFeedbackManagerMCP\MCP\AdapterServer;

defined( 'ABSPATH' ) || exit;

/**
 * Ready-to-copy configs for popular MCP clients (Application Passwords).
 */
class ConnectionConfigs {

	/**
	 * Endpoint URL.
	 *
	 * @var string
	 */
	private $endpoint;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->endpoint = AdapterServer::endpoint_url();
	}

	/**
	 * All client configs.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all() {
		return array(
			'cursor'         => $this->cursor(),
			'claude_desktop' => $this->claude_desktop(),
			'vscode'         => $this->vscode(),
			'windsurf'       => $this->windsurf(),
		);
	}

	/**
	 * Shared mcp-wordpress-remote env block.
	 *
	 * @return array<string, mixed>
	 */
	private function remote_proxy_config() {
		return array(
			'command' => 'npx',
			'args'    => array(
				'-y',
				'@automattic/mcp-wordpress-remote@latest',
			),
			'env'     => array(
				'WP_API_URL'      => $this->endpoint,
				'WP_API_USERNAME' => 'YOUR_WP_USERNAME',
				'WP_API_PASSWORD' => 'YOUR_APPLICATION_PASSWORD',
			),
		);
	}

	/**
	 * Cursor.
	 *
	 * @return array<string, mixed>
	 */
	public function cursor() {
		return array(
			'title'        => 'Cursor',
			'transport'    => 'HTTP via @automattic/mcp-wordpress-remote',
			'auth'         => 'WordPress Application Password',
			'headers'      => array( 'HTTP Basic (username + application password)' ),
			'endpoint'     => $this->endpoint,
			'instructions' => 'Create an Application Password under Users → Profile. Paste into ~/.cursor/mcp.json (or Cursor Settings → MCP).',
			'config'       => array(
				'mcpServers' => array(
					'feedback-manager' => $this->remote_proxy_config(),
				),
			),
		);
	}

	/**
	 * Claude Desktop.
	 *
	 * @return array<string, mixed>
	 */
	public function claude_desktop() {
		return array(
			'title'        => 'Claude Desktop',
			'transport'    => 'HTTP via @automattic/mcp-wordpress-remote',
			'auth'         => 'WordPress Application Password',
			'headers'      => array( 'HTTP Basic (username + application password)' ),
			'endpoint'     => $this->endpoint,
			'instructions' => 'Edit claude_desktop_config.json. Requires Node.js for the remote proxy.',
			'config'       => array(
				'mcpServers' => array(
					'feedback-manager' => $this->remote_proxy_config(),
				),
			),
		);
	}

	/**
	 * VS Code.
	 *
	 * @return array<string, mixed>
	 */
	public function vscode() {
		return array(
			'title'        => 'VS Code',
			'transport'    => 'HTTP via @automattic/mcp-wordpress-remote',
			'auth'         => 'WordPress Application Password',
			'headers'      => array( 'HTTP Basic (username + application password)' ),
			'endpoint'     => $this->endpoint,
			'instructions' => 'Add to .vscode/mcp.json (or user MCP settings).',
			'config'       => array(
				'servers' => array(
					'feedback-manager' => $this->remote_proxy_config(),
				),
			),
		);
	}

	/**
	 * Windsurf.
	 *
	 * @return array<string, mixed>
	 */
	public function windsurf() {
		return array(
			'title'        => 'Windsurf',
			'transport'    => 'HTTP via @automattic/mcp-wordpress-remote',
			'auth'         => 'WordPress Application Password',
			'headers'      => array( 'HTTP Basic (username + application password)' ),
			'endpoint'     => $this->endpoint,
			'instructions' => 'Add to Windsurf MCP settings (Cascade → MCP servers).',
			'config'       => array(
				'mcpServers' => array(
					'feedback-manager' => $this->remote_proxy_config(),
				),
			),
		);
	}
}
