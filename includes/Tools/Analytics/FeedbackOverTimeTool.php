<?php
/**
 * Tool: feedback_over_time
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Daily feedback counts.
 */
class FeedbackOverTimeTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'feedback_over_time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Daily feedback counts between optional date_from and date_to.';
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
				'date_from' => array(
					'type'        => 'string',
					'description' => 'Start datetime.',
				),
				'date_to'   => array(
					'type'        => 'string',
					'description' => 'End datetime.',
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
			'items' => $repo->feedback_over_time(
				$this->string_arg( $args, 'date_from' ),
				$this->string_arg( $args, 'date_to' )
			),
		);
	}
}
