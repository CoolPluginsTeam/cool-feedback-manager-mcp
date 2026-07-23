<?php
/**
 * Tool: plugins_with_most_feedback
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Rank plugins by feedback volume.
 */
class PluginsWithMostFeedbackTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'plugins_with_most_feedback';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Rank plugins by number of deactivation feedbacks.';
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
				'limit' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 100,
					'default' => 10,
				),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new FeedbackRepository();
		return array( 'items' => $repo->plugins_with_most_feedback( $this->int_arg( $args, 'limit', 10 ) ) );
	}
}
