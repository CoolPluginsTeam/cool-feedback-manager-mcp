<?php
/**
 * Tool: search_feedback
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Full-text style search across feedback fields.
 */
class SearchFeedbackTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'search_feedback';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Search feedbacks by free-text query across plugin name, reason, review, domain, email, site_id, and extra details.';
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
			'required'   => array( 'query' ),
			'properties' => array_merge(
				array(
					'query' => array(
						'type'        => 'string',
						'description' => 'Search query.',
						'minLength'   => 1,
					),
				),
				$this->pagination_properties( FeedbackRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$query = $this->string_arg( $args, 'query' );
		if ( '' === $query ) {
			$query = $this->string_arg( $args, 'search' );
		}
		if ( '' === $query ) {
			return new \WP_Error( 'fmmcp_invalid', 'query is required.' );
		}
		$args['search'] = $query;
		$repo           = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'query' => 'too complicated', 'per_page' => 10 );
	}
}
