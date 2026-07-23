<?php
/**
 * Tool: most_common_deactivation_reason
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Most common deactivation reasons.
 */
class MostCommonDeactivationReasonTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'most_common_deactivation_reason';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Return the most common deactivation reasons with counts.';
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
		return array( 'items' => $repo->most_common_reasons( $this->int_arg( $args, 'limit', 10 ) ) );
	}
}
