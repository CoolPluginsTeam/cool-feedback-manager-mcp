<?php
/**
 * Tool: plugin_versions
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin version distribution.
 */
class PluginVersionsTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'plugin_versions';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List plugin versions with feedback counts, optionally filtered by plugin_name.';
	}

	/**
	 * {@inheritdoc}
	 */
	public function category() {
		return 'analytics';
	}

	/**
	 * {@inheritdoc}
	 */
	public function input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'plugin_name' => array( 'type' => 'string' ),
				'limit'       => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 200,
					'default' => 50,
				),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new FeedbackRepository();
		return array(
			'items' => $repo->plugin_versions(
				$this->string_arg( $args, 'plugin_name' ),
				$this->int_arg( $args, 'limit', 50 )
			),
		);
	}
}
