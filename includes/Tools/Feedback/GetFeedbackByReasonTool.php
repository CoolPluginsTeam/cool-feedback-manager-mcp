<?php
/**
 * Tool: get_feedback_by_reason
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Feedback filtered by deactivation reason.
 */
class GetFeedbackByReasonTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_by_reason';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List feedbacks matching an exact deactivation reason.';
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
			'required'   => array( 'reason' ),
			'properties' => array_merge(
				array(
					'reason' => array( 'type' => 'string', 'description' => 'Exact reason string.' ),
				),
				$this->pagination_properties( FeedbackRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		if ( '' === $this->string_arg( $args, 'reason' ) ) {
			return new \WP_Error( 'fmmcp_invalid', 'reason is required.' );
		}
		$repo = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'reason' => 'I found a better plugin', 'per_page' => 20 );
	}
}
