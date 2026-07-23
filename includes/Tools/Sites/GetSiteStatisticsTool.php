<?php
/**
 * Tool: get_site_statistics
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregate site statistics.
 */
class GetSiteStatisticsTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_site_statistics';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Return aggregate site statistics: totals and unique plugins/domains.';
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
			'properties' => (object) array(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new SiteRepository();
		return $repo->statistics();
	}
}
