<?php
/**
 * Tool: get_site_by_plugin
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Sites filtered by plugin.
 */
class GetSiteByPluginTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_site_by_plugin';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List site records for a specific plugin_name or plugin_initial.';
	}

	/**
	 * {@inheritdoc}
	 */
	public function category() {
		return 'sites';
	}

	/**
	 * {@inheritdoc}
	 */
	public function input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array_merge(
				array(
					'plugin_name'    => array( 'type' => 'string' ),
					'plugin_initial' => array( 'type' => 'string' ),
				),
				$this->pagination_properties( SiteRepository::ORDERBY )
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
		$repo = new SiteRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'plugin_initial' => 'ect' );
	}
}
