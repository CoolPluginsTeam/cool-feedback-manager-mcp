<?php
/**
 * Tool: get_feedback_by_plugin
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Feedback;

use CoolFeedbackManagerMCP\Database\FeedbackRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Feedback filtered by plugin name or initial.
 */
class GetFeedbackByPluginTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_feedback_by_plugin';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List feedbacks for a specific plugin (by plugin_name and/or plugin_initial).';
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
				array(
					'plugin_name'    => array( 'type' => 'string', 'description' => 'Exact plugin name.' ),
					'plugin_initial' => array( 'type' => 'string', 'description' => 'Plugin initial/slug.' ),
				),
				$this->pagination_properties( FeedbackRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		if ( empty( $args['plugin_name'] ) && empty( $args['plugin_initial'] ) ) {
			return new \WP_Error( 'fmmcp_invalid', 'plugin_name or plugin_initial is required.' );
		}
		$repo = new FeedbackRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'plugin_name' => 'Events Widgets For Elementor And The Events Calendar', 'per_page' => 20 );
	}
}
