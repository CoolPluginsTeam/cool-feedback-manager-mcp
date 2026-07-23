<?php
/**
 * Tool: feedback_count
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Count feedbacks with filters.
 */
class FeedbackCountTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'feedback_count';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Count feedbacks with optional filters (plugin_name, reason, domain, site_id, date range).';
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
				'reason'      => array( 'type' => 'string' ),
				'domain'      => array( 'type' => 'string' ),
				'site_id'     => array( 'type' => 'string' ),
				'date_from'   => array( 'type' => 'string' ),
				'date_to'     => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new FeedbackRepository();
		return array( 'count' => $repo->count( $args ) );
	}
}
