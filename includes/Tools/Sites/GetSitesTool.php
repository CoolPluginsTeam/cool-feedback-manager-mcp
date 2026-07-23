<?php
/**
 * Tool: get_sites
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * List site info rows.
 */
class GetSitesTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_sites';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List registered site information records with pagination and filters.';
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
				$this->pagination_properties( SiteRepository::ORDERBY ),
				array(
					'plugin_name'    => array( 'type' => 'string' ),
					'plugin_initial' => array( 'type' => 'string' ),
					'domain'         => array( 'type' => 'string' ),
					'site_id'        => array( 'type' => 'string' ),
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new SiteRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'page' => 1, 'per_page' => 20 );
	}
}
