<?php
/**
 * Connections admin page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

use CoolFeedbackManagerMCP\Core\Plugin;
use CoolFeedbackManagerMCP\Integrations\ConnectionConfigs;
use CoolFeedbackManagerMCP\MCP\AdapterServer;
use CoolFeedbackManagerMCP\OAuth\OAuthConfig;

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

		$configs       = ( new ConnectionConfigs() )->all();
		$endpoint      = AdapterServer::endpoint_url();
		$oauth          = Plugin::instance()->get_oauth_server()->credentials();
		$client_id      = $oauth->get_client_id();
		$pending_secret = $oauth->get_pending_secret();
		$regenerated    = isset( $_GET['cfmmcp_oauth_regenerated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'Connections', 'cool-feedback-manager-mcp' ); ?></h1>
			<p><?php esc_html_e( 'Connect desktop AI clients with Application Passwords, or Claude web with the remote MCP URL and OAuth credentials below.', 'cool-feedback-manager-mcp' ); ?></p>
			<p><strong><?php esc_html_e( 'Remote MCP URL:', 'cool-feedback-manager-mcp' ); ?></strong>
				<code><?php echo esc_html( $endpoint ); ?></code>
				<button type="button" class="button cfmmcp-copy-btn" data-copy="<?php echo esc_attr( $endpoint ); ?>"><?php esc_html_e( 'Copy', 'cool-feedback-manager-mcp' ); ?></button>
			</p>

			<div class="cfmmcp-panel cfmmcp-connection" id="cfmmcp-conn-claude-web">
				<h2><?php esc_html_e( 'Claude web (claude.ai)', 'cool-feedback-manager-mcp' ); ?></h2>
				<p><?php esc_html_e( 'Use this for Claude web custom connectors. Your site must be publicly reachable over HTTPS.', 'cool-feedback-manager-mcp' ); ?></p>
				<ol>
					<li><?php esc_html_e( 'In Claude: Settings → Connectors → Add custom connector', 'cool-feedback-manager-mcp' ); ?></li>
					<li><?php esc_html_e( 'Paste the Remote MCP URL above', 'cool-feedback-manager-mcp' ); ?></li>
					<li><?php esc_html_e( 'Open Advanced settings and paste the OAuth Client ID and Client Secret below', 'cool-feedback-manager-mcp' ); ?></li>
					<li><?php esc_html_e( 'Click Connect and approve access on the WordPress consent screen', 'cool-feedback-manager-mcp' ); ?></li>
				</ol>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'OAuth Client ID', 'cool-feedback-manager-mcp' ); ?></th>
						<td>
							<code><?php echo esc_html( $client_id ); ?></code>
							<button type="button" class="button cfmmcp-copy-btn" data-copy="<?php echo esc_attr( $client_id ); ?>"><?php esc_html_e( 'Copy', 'cool-feedback-manager-mcp' ); ?></button>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'OAuth Client Secret', 'cool-feedback-manager-mcp' ); ?></th>
						<td>
							<?php if ( '' !== $pending_secret ) : ?>
								<p><code><?php echo esc_html( $pending_secret ); ?></code>
								<button type="button" class="button cfmmcp-copy-btn" data-copy="<?php echo esc_attr( $pending_secret ); ?>"><?php esc_html_e( 'Copy', 'cool-feedback-manager-mcp' ); ?></button></p>
								<p class="description"><?php esc_html_e( 'Copy this secret now — it will not be shown again.', 'cool-feedback-manager-mcp' ); ?></p>
							<?php elseif ( $regenerated ) : ?>
								<p class="description"><?php esc_html_e( 'New credentials were generated. Refresh this page if the secret is not visible.', 'cool-feedback-manager-mcp' ); ?></p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Hidden for security. Regenerate credentials to reveal a new secret.', 'cool-feedback-manager-mcp' ); ?></p>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=cfmmcp-connections' ) ); ?>" style="margin-top:.5rem">
								<?php wp_nonce_field( 'cfmmcp_regenerate_oauth' ); ?>
								<?php submit_button( __( 'Regenerate OAuth credentials', 'cool-feedback-manager-mcp' ), 'secondary', 'cfmmcp_regenerate_oauth', false ); ?>
							</form>
						</td>
					</tr>
				</table>
				<p class="description">
					<?php
					printf(
						/* translators: 1: authorization server metadata URL, 2: protected resource metadata URL */
						esc_html__( 'Discovery: %1$s and %2$s', 'cool-feedback-manager-mcp' ),
						esc_html( home_url( '/.well-known/oauth-authorization-server' ) ),
						esc_html( OAuthConfig::protected_resource_metadata_url() )
					);
					?>
				</p>
			</div>

			<h2><?php esc_html_e( 'Desktop clients', 'cool-feedback-manager-mcp' ); ?></h2>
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
