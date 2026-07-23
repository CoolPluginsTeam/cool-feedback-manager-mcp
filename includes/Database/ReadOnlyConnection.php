<?php
/**
 * Read-only database connection guard.
 *
 * Rejects any SQL that is not a SELECT / SHOW / DESCRIBE / EXPLAIN.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around $wpdb that enforces read-only queries.
 */
class ReadOnlyConnection {

	/**
	 * WordPress DB instance.
	 *
	 * @var \wpdb
	 */
	private $wpdb;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;
		$this->wpdb = $wpdb;
	}

	/**
	 * Table prefix.
	 *
	 * @return string
	 */
	public function prefix() {
		return $this->wpdb->prefix;
	}

	/**
	 * Feedbacks table name.
	 *
	 * @return string
	 */
	public function feedbacks_table() {
		return $this->wpdb->prefix . 'cpfm_feedbacks';
	}

	/**
	 * Site info table name.
	 *
	 * @return string
	 */
	public function sites_table() {
		return $this->wpdb->prefix . 'cpfm_site_info';
	}

	/**
	 * Whether a Feedback Manager table exists.
	 *
	 * @param string $table Full table name.
	 * @return bool
	 */
	public function table_exists( $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare( 'SHOW TABLES LIKE %s', $table )
		);
		return ( $found === $table );
	}

	/**
	 * Assert SQL is a read-only statement.
	 *
	 * @param string $sql SQL string.
	 * @throws \RuntimeException If write detected.
	 * @return void
	 */
	public function assert_read_only( $sql ) {
		$normalized = ltrim( (string) $sql );
		// Strip leading comments.
		$normalized = preg_replace( '/^(\/\*.*?\*\/|--[^\n]*\n|\s)+/s', '', $normalized );
		$normalized = strtoupper( (string) $normalized );

		$allowed = ( 0 === strpos( $normalized, 'SELECT' ) )
			|| ( 0 === strpos( $normalized, 'SHOW' ) )
			|| ( 0 === strpos( $normalized, 'DESCRIBE' ) )
			|| ( 0 === strpos( $normalized, 'DESC ' ) )
			|| ( 0 === strpos( $normalized, 'EXPLAIN' ) );

		if ( ! $allowed ) {
			throw new \RuntimeException( 'Write operations are forbidden in Cool Feedback Manager MCP.' );
		}

		// Extra guard against stacked queries.
		if ( preg_match( '/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|REPLACE|CREATE|GRANT|REVOKE|LOAD\s+DATA|INTO\s+OUTFILE)\b/i', $sql ) ) {
			throw new \RuntimeException( 'Mutating SQL keywords are forbidden.' );
		}
	}

	/**
	 * Prepared get_results (read-only).
	 *
	 * @param string $sql  Prepared SQL with placeholders, or already prepared via $wpdb->prepare.
	 * @param string $type OBJECT|ARRAY_A|ARRAY_N.
	 * @return array<int, mixed>
	 */
	public function get_results( $sql, $type = ARRAY_A ) {
		$this->assert_read_only( $sql );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $this->wpdb->get_results( $sql, $type );
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Prepared get_row (read-only).
	 *
	 * @param string $sql  SQL.
	 * @param string $type Return type.
	 * @return array<string, mixed>|null
	 */
	public function get_row( $sql, $type = ARRAY_A ) {
		$this->assert_read_only( $sql );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$row = $this->wpdb->get_row( $sql, $type );
		return $row ? (array) $row : null;
	}

	/**
	 * Prepared get_var (read-only).
	 *
	 * @param string $sql SQL.
	 * @return mixed
	 */
	public function get_var( $sql ) {
		$this->assert_read_only( $sql );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return $this->wpdb->get_var( $sql );
	}

	/**
	 * Proxy to $wpdb->prepare.
	 *
	 * @param string $query Query with placeholders.
	 * @param mixed  ...$args Values.
	 * @return string|null
	 */
	public function prepare( $query, ...$args ) {
		return $this->wpdb->prepare( $query, ...$args );
	}

	/**
	 * Last DB error.
	 *
	 * @return string
	 */
	public function last_error() {
		return (string) $this->wpdb->last_error;
	}
}
