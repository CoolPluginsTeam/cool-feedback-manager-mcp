<?php
/**
 * Tool: get_feedback_statistics
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregate feedback statistics.
 */
class GetFeedbackStatisticsTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_statistics';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Return aggregate feedback statistics: totals, unique plugins/domains/sites, and top reasons.';
	}

	/**
	 * {@inheritdoc}
	 */
	public function category() {
		return 'feedback';
	}

	/**
	 * {@inheritdoc}
	 */
	public function input_schema() {
		return array(
			'type'       => 'object',
			'properties' => (object) array(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new FeedbackRepository();
		return $repo->statistics();
	}
}
