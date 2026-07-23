<?php
/**
 * Tool: search_sites
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Free-text site search.
 */
class SearchSitesTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'search_sites';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'Search site records by free-text across site_id, plugin name, domain, email, and extra details.';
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
			'required'   => array( 'query' ),
			'properties' => array_merge(
				array(
					'query' => array( 'type' => 'string', 'minLength' => 1 ),
				),
				$this->pagination_properties( SiteRepository::ORDERBY )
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
		$repo           = new SiteRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'query' => 'woocommerce' );
	}
}
