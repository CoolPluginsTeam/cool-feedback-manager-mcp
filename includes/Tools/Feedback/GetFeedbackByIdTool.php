<?php
/**
 * Tool: get_feedback_by_id
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Fetch a single feedback row by primary key.
 */
class GetFeedbackByIdTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_by_id';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Retrieve a single feedback record by its numeric ID.';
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
			'required'   => array( 'id' ),
			'properties' => array(
				'id' => array(
					'type'        => 'integer',
					'description' => 'Feedback row ID.',
					'minimum'     => 1,
				),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$id = $this->int_arg( $args, 'id' );
		if ( $id < 1 ) {
			return new \WP_Error( 'fmmcp_invalid_id', 'Valid id is required.' );
		}
		$repo = new FeedbackRepository();
		$row  = $repo->find( $id );
		if ( ! $row ) {
			return new \WP_Error( 'fmmcp_not_found', "Feedback {$id} not found." );
		}
		return array( 'item' => $row );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'id' => 1 );
	}
}
