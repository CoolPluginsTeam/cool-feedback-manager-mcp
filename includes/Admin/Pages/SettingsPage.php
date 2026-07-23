<?php
/**
 * Settings admin page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin configuration form.
 */
class SettingsPage {

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}
		$s = Settings::get();
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'Settings', 'cool-feedback-manager-mcp' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Authentication uses WordPress Application Passwords (Users → Profile). No custom API tokens.', 'cool-feedback-manager-mcp' ); ?></p>
			<form method="post">
				<?php wp_nonce_field( 'cfmmcp_save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'Enable MCP', 'cool-feedback-manager-mcp' ); ?></th>
						<td><label><input type="checkbox" name="cfmmcp[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> /> <?php esc_html_e( 'Server online', 'cool-feedback-manager-mcp' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Pagination defaults', 'cool-feedback-manager-mcp' ); ?></th>
						<td>
							<label><?php esc_html_e( 'Default page size', 'cool-feedback-manager-mcp' ); ?>
								<input type="number" min="1" max="100" name="cfmmcp[default_page_size]" value="<?php echo esc_attr( (string) $s['default_page_size'] ); ?>" class="small-text" />
							</label>
							&nbsp;
							<label><?php esc_html_e( 'Max per request', 'cool-feedback-manager-mcp' ); ?>
								<input type="number" min="1" max="500" name="cfmmcp[max_page_size]" value="<?php echo esc_attr( (string) $s['max_page_size'] ); ?>" class="small-text" />
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'cool-feedback-manager-mcp' ), 'primary', 'cfmmcp_save_settings' ); ?>
			</form>
		</div>
		<?php
	}
}
