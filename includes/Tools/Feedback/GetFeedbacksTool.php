<?php
/**
 * Tool: get_feedbacks
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * List feedbacks with pagination and filters.
 */
class GetFeedbacksTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedbacks';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List deactivation feedbacks with optional filters, pagination, and sorting.';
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
			'properties' => array_merge(
				$this->pagination_properties( FeedbackRepository::ORDERBY ),
				array(
					'plugin_name'    => array( 'type' => 'string', 'description' => 'Exact plugin name.' ),
					'plugin_initial' => array( 'type' => 'string', 'description' => 'Plugin initial/slug.' ),
					'reason'         => array( 'type' => 'string', 'description' => 'Exact deactivation reason.' ),
					'domain'         => array( 'type' => 'string', 'description' => 'Domain contains.' ),
					'site_id'        => array( 'type' => 'string', 'description' => 'Exact site ID.' ),
					'date_from'      => array( 'type' => 'string', 'description' => 'Deactivation date from (Y-m-d H:i:s).' ),
					'date_to'        => array( 'type' => 'string', 'description' => 'Deactivation date to (Y-m-d H:i:s).' ),
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'page' => 1, 'per_page' => 10, 'orderby' => 'deactivation_date', 'order' => 'DESC' );
	}
}
