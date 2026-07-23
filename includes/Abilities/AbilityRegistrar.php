<?php
/**
 * Registers Feedback Manager tools as WordPress Abilities.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Abilities;

use CoolFeedbackManagerMCP\MCP\ToolInterface;
use CoolFeedbackManagerMCP\MCP\ToolRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Bridges ToolRegistry tools to wp_register_ability().
 */
class AbilityRegistrar {

	/**
	 * Ability namespace prefix.
	 */
	const ABILITY_NAMESPACE = 'cfmmcp';

	/**
	 * Tool registry.
	 *
	 * @var ToolRegistry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param ToolRegistry $registry Registry.
	 */
	public function __construct( ToolRegistry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_abilities_api_init', array( $this, 'register' ) );
	}

	/**
	 * Register all discovered tools as abilities.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		foreach ( $this->registry->all() as $tool ) {
			$this->register_tool( $tool );
		}
	}

	/**
	 * Register one tool as an ability.
	 *
	 * @param ToolInterface $tool Tool.
	 * @return void
	 */
	private function register_tool( ToolInterface $tool ) {
		$name = self::ability_name_for_tool( $tool );

		wp_register_ability(
			$name,
			array(
				'label'               => self::label_for_tool( $tool ),
				'description'         => $tool->description(),
				'category'            => 'site',
				'input_schema'        => $tool->input_schema(),
				'output_schema'       => array(
					'type' => 'object',
				),
				'execute_callback'    => static function ( $input = null ) use ( $tool ) {
					$args = is_array( $input ) ? $input : array();
					return $tool->execute( $args );
				},
				'permission_callback' => static function ( $input = null ) {
					unset( $input );
					return current_user_can( CFMMCP_CAPABILITY );
				},
				'meta'                => array(
					'annotations' => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);
	}

	/**
	 * Ability ID for a tool (cfmmcp/kebab-name).
	 *
	 * @param ToolInterface $tool Tool.
	 * @return string
	 */
	public static function ability_name_for_tool( ToolInterface $tool ) {
		return self::ABILITY_NAMESPACE . '/' . str_replace( '_', '-', $tool->name() );
	}

	/**
	 * MCP tool name for a tool (cfmmcp-kebab-name).
	 *
	 * @param ToolInterface $tool Tool.
	 * @return string
	 */
	public static function mcp_tool_name_for_tool( ToolInterface $tool ) {
		return str_replace( '/', '-', self::ability_name_for_tool( $tool ) );
	}

	/**
	 * Human label from tool name.
	 *
	 * @param ToolInterface $tool Tool.
	 * @return string
	 */
	public static function label_for_tool( ToolInterface $tool ) {
		$label = str_replace( '_', ' ', $tool->name() );
		return ucwords( $label );
	}

	/**
	 * All ability IDs for MCP server create_server().
	 *
	 * @return string[]
	 */
	public function ability_ids() {
		$ids = array();
		foreach ( $this->registry->all() as $tool ) {
			$ids[] = self::ability_name_for_tool( $tool );
		}
		return $ids;
	}
}
