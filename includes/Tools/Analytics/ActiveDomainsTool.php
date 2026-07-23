<?php
/**
 * Tool: active_domains
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Analytics;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Domains ranked by occurrence.
 */
class ActiveDomainsTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'active_domains';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List domains from site info ranked by occurrence, with last_seen timestamp.';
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
			'properties' => array(
				'limit' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 100,
					'default' => 50,
				),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new SiteRepository();
		return array( 'items' => $repo->active_domains( $this->int_arg( $args, 'limit', 50 ) ) );
	}
}
