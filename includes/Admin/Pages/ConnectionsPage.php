<?php
/**
 * Connections admin page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

use CoolFeedbackManagerMCP\Integrations\ConnectionConfigs;
use CoolFeedbackManagerMCP\MCP\AdapterServer;

defined( 'ABSPATH' ) || exit;

/**
 * AI client setup instructions + copyable JSON.
 */
class ConnectionsPage {

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}
		$configs  = ( new ConnectionConfigs() )->all();
		$endpoint = AdapterServer::endpoint_url();
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'Connections', 'cool-feedback-manager-mcp' ); ?></h1>
			<p><?php esc_html_e( 'Connect AI clients using WordPress Application Passwords and @automattic/mcp-wordpress-remote (official MCP Adapter path).', 'cool-feedback-manager-mcp' ); ?></p>
			<p><strong><?php esc_html_e( 'Endpoint:', 'cool-feedback-manager-mcp' ); ?></strong>
				<code><?php echo esc_html( $endpoint ); ?></code>
				<button type="button" class="button cfmmcp-copy-btn" data-copy="<?php echo esc_attr( $endpoint ); ?>"><?php esc_html_e( 'Copy', 'cool-feedback-manager-mcp' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'Create an Application Password under Users → Profile. MCP tools are named like cfmmcp-get-recent-feedback. Server ID: cool-feedback-manager-mcp.', 'cool-feedback-manager-mcp' ); ?></p>

			<?php foreach ( $configs as $key => $cfg ) : ?>
				<div class="cfmmcp-panel cfmmcp-connection" id="cfmmcp-conn-<?php echo esc_attr( $key ); ?>">
					<h2><?php echo esc_html( $cfg['title'] ); ?></h2>
					<ul class="cfmmcp-meta">
						<li><strong><?php esc_html_e( 'Transport:', 'cool-feedback-manager-mcp' ); ?></strong> <?php echo esc_html( $cfg['transport'] ); ?></li>
						<li><strong><?php esc_html_e( 'Auth:', 'cool-feedback-manager-mcp' ); ?></strong> <?php echo esc_html( $cfg['auth'] ); ?></li>
					</ul>
					<p><?php echo esc_html( $cfg['instructions'] ); ?></p>
					<?php
					$json = wp_json_encode( $cfg['config'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
					?>
					<pre class="cfmmcp-code"><code><?php echo esc_html( $json ); ?></code></pre>
					<button type="button" class="button button-primary cfmmcp-copy-btn" data-copy="<?php echo esc_attr( $json ); ?>"><?php esc_html_e( 'Copy configuration', 'cool-feedback-manager-mcp' ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
