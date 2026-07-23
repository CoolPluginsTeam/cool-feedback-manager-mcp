<?php
/**
 * Dashboard admin page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\Helpers\Settings;
use CoolFeedbackManagerMCP\MCP\AdapterServer;
use CoolFeedbackManagerMCP\MCP\ToolRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Overview status cards.
 */
class DashboardPage {

	/**
	 * Registry.
	 *
	 * @var ToolRegistry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param ToolRegistry $registry Registry.
	 */
	public function __construct( ToolRegistry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Render page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}

		$fb      = new FeedbackRepository();
		$sites   = new SiteRepository();
		$enabled = Settings::is_enabled();
		$deps_ok = AdapterServer::dependencies_available();
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'Cool Feedback Manager MCP', 'cool-feedback-manager-mcp' ); ?></h1>
			<p class="cfmmcp-lead"><?php esc_html_e( 'Read-only Feedback Manager data via WordPress Abilities API and MCP Adapter.', 'cool-feedback-manager-mcp' ); ?></p>

			<div class="cfmmcp-cards">
				<div class="cfmmcp-card">
					<span class="cfmmcp-card__label"><?php esc_html_e( 'MCP Server', 'cool-feedback-manager-mcp' ); ?></span>
					<strong class="cfmmcp-card__value <?php echo ( $enabled && $deps_ok ) ? 'is-ok' : 'is-off'; ?>">
						<?php
						if ( ! $deps_ok ) {
							esc_html_e( 'Missing deps', 'cool-feedback-manager-mcp' );
						} else {
							echo $enabled ? esc_html__( 'Online', 'cool-feedback-manager-mcp' ) : esc_html__( 'Disabled', 'cool-feedback-manager-mcp' );
						}
						?>
					</strong>
				</div>
				<div class="cfmmcp-card">
					<span class="cfmmcp-card__label"><?php esc_html_e( 'Abilities / Tools', 'cool-feedback-manager-mcp' ); ?></span>
					<strong class="cfmmcp-card__value"><?php echo esc_html( (string) $this->registry->count() ); ?></strong>
				</div>
				<div class="cfmmcp-card">
					<span class="cfmmcp-card__label"><?php esc_html_e( 'Auth', 'cool-feedback-manager-mcp' ); ?></span>
					<strong class="cfmmcp-card__value cfmmcp-card__value--sm"><?php echo Settings::is_oauth_enabled() ? esc_html__( 'OAuth + App Passwords', 'cool-feedback-manager-mcp' ) : esc_html__( 'Application Passwords', 'cool-feedback-manager-mcp' ); ?></strong>
				</div>
				<div class="cfmmcp-card">
					<span class="cfmmcp-card__label"><?php esc_html_e( 'Plugin Version', 'cool-feedback-manager-mcp' ); ?></span>
					<strong class="cfmmcp-card__value cfmmcp-card__value--sm"><?php echo esc_html( CFMMCP_VERSION ); ?></strong>
				</div>
			</div>

			<div class="cfmmcp-panel">
				<h2><?php esc_html_e( 'Endpoint', 'cool-feedback-manager-mcp' ); ?></h2>
				<p><code class="cfmmcp-copy-target"><?php echo esc_html( AdapterServer::endpoint_url() ); ?></code>
					<button type="button" class="button cfmmcp-copy-btn" data-copy="<?php echo esc_attr( AdapterServer::endpoint_url() ); ?>"><?php esc_html_e( 'Copy', 'cool-feedback-manager-mcp' ); ?></button>
				</p>
				<p>
					<?php
					printf(
						/* translators: 1: feedback table status, 2: sites table status */
						esc_html__( 'Data tables — Feedbacks: %1$s · Sites: %2$s', 'cool-feedback-manager-mcp' ),
						$fb->available() ? esc_html__( 'found', 'cool-feedback-manager-mcp' ) : esc_html__( 'missing', 'cool-feedback-manager-mcp' ),
						$sites->available() ? esc_html__( 'found', 'cool-feedback-manager-mcp' ) : esc_html__( 'missing', 'cool-feedback-manager-mcp' )
					);
					?>
				</p>
			</div>
		</div>
		<?php
	}
}
