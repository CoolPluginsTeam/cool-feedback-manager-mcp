<?php
/**
 * Tool: get_feedback_by_site_id
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Feedback filtered by site_id.
 */
class GetFeedbackBySiteIdTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_by_site_id';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List feedbacks for an exact site_id.';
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
			'required'   => array( 'site_id' ),
			'properties' => array_merge(
				array(
					'site_id' => array( 'type' => 'string', 'description' => 'Exact site ID.' ),
				),
				$this->pagination_properties( FeedbackRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		if ( '' === $this->string_arg( $args, 'site_id' ) ) {
			return new \WP_Error( 'fmmcp_invalid', 'site_id is required.' );
		}
		$repo = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'site_id' => 'abc123' );
	}
}
