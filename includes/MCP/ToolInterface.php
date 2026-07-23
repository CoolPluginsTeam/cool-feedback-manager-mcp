<?php
/**
 * Contract for MCP tools.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Every tool must declare schema and an execute() that returns structured data.
 */
interface ToolInterface {

	/**
	 * Unique tool name (snake_case).
	 *
	 * @return string
	 */
	public function name();

	/**
	 * Human description for AI clients.
	 *
	 * @return string
	 */
	public function description();

	/**
	 * JSON Schema for input arguments.
	 *
	 * @return array<string, mixed>
	 */
	public function input_schema();

	/**
	 * Category for admin grouping.
	 *
	 * @return string
	 */
	public function category();

	/**
	 * Execute the tool with validated arguments.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function execute( array $args );
}
