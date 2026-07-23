<?php
/**
 * Tool: get_recent_feedback
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Most recent feedbacks by deactivation_date.
 */
class GetRecentFeedbackTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_recent_feedback';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Return the most recent feedbacks ordered by deactivation_date DESC.';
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
			'properties' => array(
				'per_page' => array(
					'type'        => 'integer',
					'description' => 'Number of recent rows.',
					'minimum'     => 1,
					'maximum'     => 100,
					'default'     => 20,
				),
				'plugin_name' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$args['page']    = 1;
		$args['orderby'] = 'deactivation_date';
		$args['order']   = 'DESC';
		$repo            = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'per_page' => 15 );
	}
}
