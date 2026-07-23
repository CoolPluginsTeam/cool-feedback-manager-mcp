<?php
/**
 * Tool: get_feedback_by_domain
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Feedback filtered by domain.
 */
class GetFeedbackByDomainTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_by_domain';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List feedbacks whose domain contains the given value.';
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
			'required'   => array( 'domain' ),
			'properties' => array_merge(
				array(
					'domain' => array( 'type' => 'string', 'description' => 'Domain substring.' ),
				),
				$this->pagination_properties( FeedbackRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		if ( '' === $this->string_arg( $args, 'domain' ) ) {
			return new \WP_Error( 'fmmcp_invalid', 'domain is required.' );
		}
		$repo = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'domain' => 'example.com' );
	}
}
