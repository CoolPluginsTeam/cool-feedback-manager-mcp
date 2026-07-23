<?php
/**
 * Tool: get_site_by_id
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Fetch site by numeric ID or site_id string.
 */
class GetSiteByIdTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_site_by_id';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Retrieve a site record by numeric primary key (id) or by site_id string.';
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
			'properties' => array(
				'id'      => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Numeric row ID.' ),
				'site_id' => array( 'type' => 'string', 'description' => 'External site_id string.' ),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		$repo = new SiteRepository();
		$row  = null;

		if ( ! empty( $args['id'] ) ) {
			$row = $repo->find( $this->int_arg( $args, 'id' ) );
		} elseif ( ! empty( $args['site_id'] ) ) {
			$row = $repo->find_by_site_id( $this->string_arg( $args, 'site_id' ) );
		} else {
			return new \WP_Error( 'fmmcp_invalid', 'id or site_id is required.' );
		}

		if ( ! $row ) {
			return new \WP_Error( 'fmmcp_not_found', 'Site not found.' );
		}
		return array( 'item' => $row );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'site_id' => 'abc123' );
	}
}
