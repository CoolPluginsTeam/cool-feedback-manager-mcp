<?php
/**
 * Read-only repository for wp_cpfm_site_info.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Database;

use CoolFeedbackManagerMCP\Helpers\QueryParams;
use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Site information retrieval only — no writes.
 */
class SiteRepository {

	/**
	 * Allowed orderby columns.
	 *
	 * @var string[]
	 */
	const ORDERBY = array(
		'id',
		'site_id',
		'plugin_name',
		'plugin_version',
		'domain',
		'created_date',
		'update_date',
	);

	/**
	 * Selectable columns.
	 *
	 * @var string[]
	 */
	const COLUMNS = array(
		'id',
		'site_id',
		'plugin_version',
		'plugin_name',
		'plugin_initial',
		'domain',
		'email',
		'extra_details',
		'server_info',
		'created_date',
		'update_date',
	);

	/**
	 * DB connection.
	 *
	 * @var ReadOnlyConnection
	 */
	private $db;

	/**
	 * Constructor.
	 *
	 * @param ReadOnlyConnection|null $db Connection.
	 */
	public function __construct( ReadOnlyConnection $db = null ) {
		$this->db = $db ? $db : new ReadOnlyConnection();
	}

	/**
	 * Whether the sites table exists.
	 *
	 * @return bool
	 */
	public function available() {
		return $this->db->table_exists( $this->db->sites_table() );
	}

	/**
	 * Column list for SELECT.
	 *
	 * @return string
	 */
	private function select_list() {
		return implode( ', ', array_map( 'esc_sql', self::COLUMNS ) );
	}

	/**
	 * Escape for LIKE.
	 *
	 * @param string $value Raw.
	 * @return string
	 */
	private function like_escape( $value ) {
		global $wpdb;
		return $wpdb->esc_like( sanitize_text_field( $value ) );
	}

	/**
	 * Build WHERE clause.
	 *
	 * @param array<string, mixed> $filters Filters.
	 * @return array{0:string,1:array}
	 */
	private function build_where( array $filters ) {
		$where = array( '1=1' );
		$args  = array();

		if ( ! empty( $filters['id'] ) ) {
			$where[] = 'id = %d';
			$args[]  = absint( $filters['id'] );
		}
		if ( ! empty( $filters['site_id'] ) ) {
			$where[] = 'site_id = %s';
			$args[]  = sanitize_text_field( (string) $filters['site_id'] );
		}
		if ( ! empty( $filters['plugin_name'] ) ) {
			$where[] = 'plugin_name = %s';
			$args[]  = sanitize_text_field( (string) $filters['plugin_name'] );
		}
		if ( ! empty( $filters['plugin_initial'] ) ) {
			$where[] = 'plugin_initial = %s';
			$args[]  = sanitize_text_field( (string) $filters['plugin_initial'] );
		}
		if ( ! empty( $filters['domain'] ) ) {
			$where[] = 'domain LIKE %s';
			$args[]  = '%' . $this->like_escape( (string) $filters['domain'] ) . '%';
		}
		if ( ! empty( $filters['email'] ) ) {
			$where[] = 'email LIKE %s';
			$args[]  = '%' . $this->like_escape( (string) $filters['email'] ) . '%';
		}
		if ( ! empty( $filters['search'] ) ) {
			$like    = '%' . $this->like_escape( (string) $filters['search'] ) . '%';
			$where[] = '(site_id LIKE %s OR plugin_name LIKE %s OR domain LIKE %s OR email LIKE %s OR extra_details LIKE %s)';
			array_push( $args, $like, $like, $like, $like, $like );
		}

		return array( implode( ' AND ', $where ), $args );
	}

	/**
	 * List sites with filters + pagination.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public function query( array $args = array() ) {
		if ( ! $this->available() ) {
			return QueryParams::paginated_response( array(), 0, QueryParams::normalize( $args, self::ORDERBY ) );
		}

		$query                 = QueryParams::normalize( $args, self::ORDERBY );
		$filters               = $args;
		$filters['search']     = $query['search'];
		list( $where, $wargs ) = $this->build_where( $filters );

		$table = $this->db->sites_table();

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		if ( ! empty( $wargs ) ) {
			$count_sql = $this->db->prepare( $count_sql, ...$wargs );
		}
		$total = (int) $this->db->get_var( $count_sql );

		$orderby  = esc_sql( $query['orderby'] );
		$order    = $query['order'];
		$limit    = (int) $query['per_page'];
		$offset   = (int) $query['offset'];
		$sql      = "SELECT {$this->select_list()} FROM {$table} WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$all_args = array_merge( $wargs, array( $limit, $offset ) );
		$sql      = $this->db->prepare( $sql, ...$all_args );
		$items    = $this->db->get_results( $sql );

		return QueryParams::paginated_response( $items, $total, $query );
	}

	/**
	 * Find by primary key.
	 *
	 * @param int $id Row ID.
	 * @return array<string, mixed>|null
	 */
	public function find( $id ) {
		if ( ! $this->available() ) {
			return null;
		}
		$table = $this->db->sites_table();
		$sql   = $this->db->prepare(
			"SELECT {$this->select_list()} FROM {$table} WHERE id = %d LIMIT 1",
			absint( $id )
		);
		return $this->db->get_row( $sql );
	}

	/**
	 * Find by site_id string.
	 *
	 * @param string $site_id Site identifier.
	 * @return array<string, mixed>|null
	 */
	public function find_by_site_id( $site_id ) {
		if ( ! $this->available() ) {
			return null;
		}
		$table = $this->db->sites_table();
		$sql   = $this->db->prepare(
			"SELECT {$this->select_list()} FROM {$table} WHERE site_id = %s LIMIT 1",
			sanitize_text_field( $site_id )
		);
		return $this->db->get_row( $sql );
	}

	/**
	 * Site statistics.
	 *
	 * @return array<string, mixed>
	 */
	public function statistics() {
		if ( ! $this->available() ) {
			return array(
				'total'           => 0,
				'unique_plugins'  => 0,
				'unique_domains'  => 0,
				'table_available' => false,
			);
		}
		$table   = $this->db->sites_table();
		$total   = (int) $this->db->get_var( "SELECT COUNT(*) FROM {$table}" );
		$plugins = (int) $this->db->get_var( "SELECT COUNT(DISTINCT plugin_name) FROM {$table}" );
		$domains = (int) $this->db->get_var( "SELECT COUNT(DISTINCT domain) FROM {$table}" );

		return array(
			'total'           => $total,
			'unique_plugins'  => $plugins,
			'unique_domains'  => $domains,
			'table_available' => true,
		);
	}

	/**
	 * Active / distinct domains.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function active_domains( $limit = 50 ) {
		if ( ! $this->available() ) {
			return array();
		}
		$table = $this->db->sites_table();
		$limit = max( 1, min( (int) Settings::get_value( 'max_page_size', 100 ), absint( $limit ) ) );
		$sql   = $this->db->prepare(
			"SELECT domain, COUNT(*) AS count, MAX(update_date) AS last_seen FROM {$table} WHERE domain IS NOT NULL AND domain != '' GROUP BY domain ORDER BY count DESC LIMIT %d",
			$limit
		);
		return $this->db->get_results( $sql );
	}

	/**
	 * Combined site summary.
	 *
	 * @return array<string, mixed>
	 */
	public function site_summary() {
		$stats = $this->statistics();
		$stats['top_domains'] = $this->active_domains( 10 );
		return $stats;
	}
}
