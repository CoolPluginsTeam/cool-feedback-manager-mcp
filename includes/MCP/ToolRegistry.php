<?php
/**
 * Tool registry with filesystem discovery.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Registers, discovers, and resolves tool classes used as Ability execute callbacks.
 */
class ToolRegistry {

	/**
	 * Registered tools keyed by name.
	 *
	 * @var array<string, ToolInterface>
	 */
	private $tools = array();

	/**
	 * Register a tool instance.
	 *
	 * @param ToolInterface $tool Tool.
	 * @return void
	 * @throws \InvalidArgumentException Duplicate name.
	 */
	public function register( ToolInterface $tool ) {
		$name = $tool->name();
		if ( isset( $this->tools[ $name ] ) ) {
			throw new \InvalidArgumentException( "Tool already registered: {$name}" );
		}
		$this->tools[ $name ] = $tool;
	}

	/**
	 * Recursively discover *Tool.php classes under a directory.
	 *
	 * @param string $directory Absolute path.
	 * @return void
	 */
	public function discover( $directory ) {
		if ( ! is_dir( $directory ) ) {
			return;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $directory, \FilesystemIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			/** @var \SplFileInfo $file */
			if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
				continue;
			}
			if ( ! preg_match( '/Tool\.php$/', $file->getFilename() ) ) {
				continue;
			}

			$class = $this->class_from_path( $file->getPathname() );
			if ( ! $class || ! class_exists( $class ) ) {
				continue;
			}

			if ( ! is_subclass_of( $class, ToolInterface::class ) ) {
				continue;
			}

			$ref = new \ReflectionClass( $class );
			if ( $ref->isAbstract() ) {
				continue;
			}

			try {
				$this->register( new $class() );
			} catch ( \InvalidArgumentException $e ) {
				continue;
			}
		}
	}

	/**
	 * Map file path under includes/ to FQCN.
	 *
	 * @param string $path Absolute file path.
	 * @return string|null
	 */
	private function class_from_path( $path ) {
		$normalized = str_replace( '\\', '/', $path );
		$needle     = '/includes/';
		$pos        = strpos( $normalized, $needle );
		if ( false === $pos ) {
			return null;
		}
		$relative = substr( $normalized, $pos + strlen( $needle ) );
		$relative = preg_replace( '/\.php$/', '', $relative );
		$relative = str_replace( '/', '\\', $relative );
		return 'CoolFeedbackManagerMCP\\' . $relative;
	}

	/**
	 * Get a tool by name.
	 *
	 * @param string $name Tool name.
	 * @return ToolInterface|null
	 */
	public function get( $name ) {
		return $this->tools[ $name ] ?? null;
	}

	/**
	 * All tools.
	 *
	 * @return array<string, ToolInterface>
	 */
	public function all() {
		ksort( $this->tools );
		return $this->tools;
	}

	/**
	 * Count of registered tools.
	 *
	 * @return int
	 */
	public function count() {
		return count( $this->tools );
	}
}
