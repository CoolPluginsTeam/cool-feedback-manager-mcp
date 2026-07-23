<?php
/**
 * Base class for read-only ability/tool implementations.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Provides common pagination schema helpers and argument sanitization.
 */
abstract class AbstractTool implements ToolInterface {

	/**
	 * Default category.
	 *
	 * @return string
	 */
	public function category() {
		return 'general';
	}

	/**
	 * Shared pagination / sorting properties for JSON Schema.
	 *
	 * @param string[] $orderby_enum Allowed orderby values.
	 * @return array<string, mixed>
	 */
	protected function pagination_properties( array $orderby_enum = array( 'id' ) ) {
		return array(
			'page'     => array(
				'type'        => 'integer',
				'description' => 'Page number (1-based).',
				'minimum'     => 1,
				'default'     => 1,
			),
			'per_page' => array(
				'type'        => 'integer',
				'description' => 'Results per page.',
				'minimum'     => 1,
				'maximum'     => 500,
				'default'     => 20,
			),
			'orderby'  => array(
				'type'        => 'string',
				'description' => 'Sort column.',
				'enum'        => array_values( $orderby_enum ),
			),
			'order'    => array(
				'type'        => 'string',
				'description' => 'Sort direction.',
				'enum'        => array( 'ASC', 'DESC' ),
				'default'     => 'DESC',
			),
			'search'   => array(
				'type'        => 'string',
				'description' => 'Free-text search across common fields.',
			),
		);
	}

	/**
	 * Sanitize a string argument.
	 *
	 * @param array  $args Args.
	 * @param string $key  Key.
	 * @param string $default Default.
	 * @return string
	 */
	protected function string_arg( array $args, $key, $default = '' ) {
		return isset( $args[ $key ] ) ? sanitize_text_field( (string) $args[ $key ] ) : $default;
	}

	/**
	 * Sanitize an integer argument.
	 *
	 * @param array  $args Args.
	 * @param string $key  Key.
	 * @param int    $default Default.
	 * @return int
	 */
	protected function int_arg( array $args, $key, $default = 0 ) {
		return isset( $args[ $key ] ) ? absint( $args[ $key ] ) : absint( $default );
	}
}
