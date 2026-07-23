<?php
/**
 * Tool: site_summary
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * High-level site summary.
 */
class SiteSummaryTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'site_summary';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'High-level site summary including totals and top domains.';
	}

	/**
	 * {@inheritdoc}
	 */
	public function category() {
		return 'analytics';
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
		return $repo->site_summary();
	}
}
