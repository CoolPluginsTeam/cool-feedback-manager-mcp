<?php
/**
 * Tools documentation page.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Admin\Pages;

use CoolFeedbackManagerMCP\Abilities\AbilityRegistrar;
use CoolFeedbackManagerMCP\MCP\ToolRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Lists registered abilities / MCP tools.
 */
class ToolsPage {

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
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( CFMMCP_CAPABILITY ) ) {
			return;
		}
		$grouped = array();
		foreach ( $this->registry->all() as $tool ) {
			$cat                 = $tool->category();
			$grouped[ $cat ][] = $tool;
		}
		ksort( $grouped );
		?>
		<div class="wrap cfmmcp-wrap">
			<h1><?php esc_html_e( 'MCP Tools', 'cool-feedback-manager-mcp' ); ?></h1>
			<p><?php printf( esc_html__( '%d read-only WordPress abilities exposed as MCP tools.', 'cool-feedback-manager-mcp' ), (int) $this->registry->count() ); ?></p>

			<?php foreach ( $grouped as $category => $tools ) : ?>
				<h2 class="cfmmcp-cat"><?php echo esc_html( ucfirst( $category ) ); ?></h2>
				<?php foreach ( $tools as $tool ) : ?>
					<div class="cfmmcp-panel cfmmcp-tool">
						<h3><code><?php echo esc_html( AbilityRegistrar::mcp_tool_name_for_tool( $tool ) ); ?></code></h3>
						<p class="description"><code><?php echo esc_html( AbilityRegistrar::ability_name_for_tool( $tool ) ); ?></code></p>
						<p><?php echo esc_html( $tool->description() ); ?></p>
						<details>
							<summary><?php esc_html_e( 'Input schema', 'cool-feedback-manager-mcp' ); ?></summary>
							<pre class="cfmmcp-code"><code><?php echo esc_html( wp_json_encode( $tool->input_schema(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></code></pre>
						</details>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
