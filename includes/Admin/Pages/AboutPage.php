<?php
/**
 * About page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin about / architecture notes.
 */
class AboutPage {

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'About Cool Feedback Manager MCP', 'cool-feedback-manager-mcp' ); ?></h1>
			<div class="cfmmcp-panel">
				<p><?php esc_html_e( 'Read-only Feedback Manager access for AI clients, using WordPress Abilities API and the official MCP Adapter.', 'cool-feedback-manager-mcp' ); ?></p>
				<ul>
					<li><strong><?php esc_html_e( 'Version:', 'cool-feedback-manager-mcp' ); ?></strong> <?php echo esc_html( CFMMCP_VERSION ); ?></li>
					<li><strong><?php esc_html_e( 'Stack:', 'cool-feedback-manager-mcp' ); ?></strong> <?php esc_html_e( 'Abilities API + wordpress/mcp-adapter', 'cool-feedback-manager-mcp' ); ?></li>
					<li><strong><?php esc_html_e( 'Endpoint:', 'cool-feedback-manager-mcp' ); ?></strong> <code>/wp-json/cfmmcp/mcp</code></li>
					<li><strong><?php esc_html_e( 'Auth:', 'cool-feedback-manager-mcp' ); ?></strong> <?php esc_html_e( 'WordPress Application Passwords', 'cool-feedback-manager-mcp' ); ?></li>
					<li><strong><?php esc_html_e( 'Tables:', 'cool-feedback-manager-mcp' ); ?></strong> <code>wp_cpfm_feedbacks</code>, <code>wp_cpfm_site_info</code></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
