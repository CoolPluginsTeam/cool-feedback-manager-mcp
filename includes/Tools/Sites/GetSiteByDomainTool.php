<?php
/**
 * Tool: get_site_by_domain
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Tools\Sites;

use CoolFeedbackManagerMCP\Database\SiteRepository;
use CoolFeedbackManagerMCP\MCP\AbstractTool;

defined( 'ABSPATH' ) || exit;

/**
 * Sites filtered by domain.
 */
class GetSiteByDomainTool extends AbstractTool {

	/**
	 * {@inheritdoc}
	 */
	public function name() {
		return 'get_site_by_domain';
	}

	/**
	 * {@inheritdoc}
	 */
	public function description() {
		return 'List site records whose domain contains the given value.';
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
			'required'   => array( 'domain' ),
			'properties' => array_merge(
				array(
					'domain' => array( 'type' => 'string' ),
				),
				$this->pagination_properties( SiteRepository::ORDERBY )
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute( array $args ) {
		if ( '' === $this->string_arg( $args, 'domain' ) ) {
			return new \WP_Error( 'fmmcp_invalid', 'domain is required.' );
		}
		$repo = new SiteRepository();
		return $repo->query( $args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function example_request() {
		return array( 'domain' => 'example.com' );
	}
}
