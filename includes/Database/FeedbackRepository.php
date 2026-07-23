<?php
/**
 * Read-only repository for wp_cpfm_feedbacks.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Database;

use CoolFeedbackManagerMCP\Helpers\QueryParams;
use CoolFeedbackManagerMCP\Helpers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Feedback retrieval only — no writes.
 */
class FeedbackRepository {

	/**
	 * Allowed orderby columns.
	 *
	 * @var string[]
	 */
	const ORDERBY = array(
		'id',
		'plugin_name',
		'plugin_version',
		'reason',
		'domain',
		'deactivation_date',
		'site_id',
	);

	/**
	 * Selectable columns (avoid SELECT * for performance).
	 *
	 * @var string[]
	 */
	const COLUMNS = array(
		'id',
		'plugin_version',
		'plugin_name',
		'reason',
		'review',
		'domain',
		'email',
		'deactivation_date',
		'extra_details',
		'server_info',
		'plugin_initial',
		'site_id',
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
	 * Whether the feedbacks table is available.
	 *
	 * @return bool
	 */
	public function available() {
		return $this->db->table_exists( $this->db->feedbacks_table() );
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
	 * Build WHERE + args from filters.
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
		if ( ! empty( $filters['plugin_name'] ) ) {
			$where[] = 'plugin_name = %s';
			$args[]  = sanitize_text_field( (string) $filters['plugin_name'] );
		}
		if ( ! empty( $filters['plugin_initial'] ) ) {
			$where[] = 'plugin_initial = %s';
			$args[]  = sanitize_text_field( (string) $filters['plugin_initial'] );
		}
		if ( ! empty( $filters['reason'] ) ) {
			$where[] = 'reason = %s';
			$args[]  = sanitize_text_field( (string) $filters['reason'] );
		}
		if ( ! empty( $filters['domain'] ) ) {
			$where[] = 'domain LIKE %s';
			$args[]  = '%' . $this->like_escape( (string) $filters['domain'] ) . '%';
		}
		if ( ! empty( $filters['site_id'] ) ) {
			$where[] = 'site_id = %s';
			$args[]  = sanitize_text_field( (string) $filters['site_id'] );
		}
		if ( ! empty( $filters['email'] ) ) {
			$where[] = 'email LIKE %s';
			$args[]  = '%' . $this->like_escape( (string) $filters['email'] ) . '%';
		}
		if ( ! empty( $filters['date_from'] ) ) {
			$where[] = 'deactivation_date >= %s';
			$args[]  = sanitize_text_field( (string) $filters['date_from'] );
		}
		if ( ! empty( $filters['date_to'] ) ) {
			$where[] = 'deactivation_date <= %s';
			$args[]  = sanitize_text_field( (string) $filters['date_to'] );
		}
		if ( ! empty( $filters['search'] ) ) {
			$like    = '%' . $this->like_escape( (string) $filters['search'] ) . '%';
			$where[] = '(plugin_name LIKE %s OR reason LIKE %s OR review LIKE %s OR domain LIKE %s OR email LIKE %s OR site_id LIKE %s OR extra_details LIKE %s)';
			array_push( $args, $like, $like, $like, $like, $like, $like, $like );
		}

		return array( implode( ' AND ', $where ), $args );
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
	 * List feedbacks with filters + pagination.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<string, mixed>
	 */
	public function query( array $args = array() ) {
		if ( ! $this->available() ) {
			return QueryParams::paginated_response( array(), 0, QueryParams::normalize( $args, self::ORDERBY ) );
		}

		$query               = QueryParams::normalize( $args, self::ORDERBY );
		$filters             = $args;
		$filters['search']   = $query['search'];
		list( $where, $wargs ) = $this->build_where( $filters );

		$table = $this->db->feedbacks_table();

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		if ( ! empty( $wargs ) ) {
			$count_sql = $this->db->prepare( $count_sql, ...$wargs );
		}
		$total = (int) $this->db->get_var( $count_sql );

		$orderby = esc_sql( $query['orderby'] );
		$order   = $query['order'];
		$limit   = (int) $query['per_page'];
		$offset  = (int) $query['offset'];

		$sql = "SELECT {$this->select_list()} FROM {$table} WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$all_args = array_merge( $wargs, array( $limit, $offset ) );
		$sql      = $this->db->prepare( $sql, ...$all_args );

		$items = $this->db->get_results( $sql );

		return QueryParams::paginated_response( $items, $total, $query );
	}

	/**
	 * Get one feedback by ID.
	 *
	 * @param int $id Feedback ID.
	 * @return array<string, mixed>|null
	 */
	public function find( $id ) {
		if ( ! $this->available() ) {
			return null;
		}
		$table = $this->db->feedbacks_table();
		$sql   = $this->db->prepare(
			"SELECT {$this->select_list()} FROM {$table} WHERE id = %d LIMIT 1",
			absint( $id )
		);
		return $this->db->get_row( $sql );
	}

	/**
	 * Aggregate statistics.
	 *
	 * @return array<string, mixed>
	 */
	public function statistics() {
		if ( ! $this->available() ) {
			return array(
				'total'           => 0,
				'unique_plugins'  => 0,
				'unique_domains'  => 0,
				'unique_sites'    => 0,
				'top_reasons'     => array(),
				'table_available' => false,
			);
		}

		$table = $this->db->feedbacks_table();
		$total = (int) $this->db->get_var( "SELECT COUNT(*) FROM {$table}" );
		$plugins = (int) $this->db->get_var( "SELECT COUNT(DISTINCT plugin_name) FROM {$table}" );
		$domains = (int) $this->db->get_var( "SELECT COUNT(DISTINCT domain) FROM {$table}" );
		$sites   = (int) $this->db->get_var( "SELECT COUNT(DISTINCT site_id) FROM {$table} WHERE site_id IS NOT NULL AND site_id != ''" );

		$reasons = $this->db->get_results(
			"SELECT reason, COUNT(*) AS count FROM {$table} GROUP BY reason ORDER BY count DESC LIMIT 10"
		);

		return array(
			'total'           => $total,
			'unique_plugins'  => $plugins,
			'unique_domains'  => $domains,
			'unique_sites'    => $sites,
			'top_reasons'     => $reasons,
			'table_available' => true,
		);
	}

	/**
	 * Count feedbacks optionally filtered.
	 *
	 * @param array<string, mixed> $filters Filters.
	 * @return int
	 */
	public function count( array $filters = array() ) {
		if ( ! $this->available() ) {
			return 0;
		}
		list( $where, $wargs ) = $this->build_where( $filters );
		$table = $this->db->feedbacks_table();
		$sql   = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		if ( ! empty( $wargs ) ) {
			$sql = $this->db->prepare( $sql, ...$wargs );
		}
		return (int) $this->db->get_var( $sql );
	}

	/**
	 * Plugins ranked by feedback volume.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function plugins_with_most_feedback( $limit = 10 ) {
		if ( ! $this->available() ) {
			return array();
		}
		$table = $this->db->feedbacks_table();
		$limit = max( 1, min( (int) Settings::get_value( 'max_page_size', 100 ), absint( $limit ) ) );
		$sql   = $this->db->prepare(
			"SELECT plugin_name, plugin_initial, COUNT(*) AS count FROM {$table} GROUP BY plugin_name, plugin_initial ORDER BY count DESC LIMIT %d",
			$limit
		);
		return $this->db->get_results( $sql );
	}

	/**
	 * Most common deactivation reasons.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function most_common_reasons( $limit = 10 ) {
		if ( ! $this->available() ) {
			return array();
		}
		$table = $this->db->feedbacks_table();
		$limit = max( 1, min( (int) Settings::get_value( 'max_page_size', 100 ), absint( $limit ) ) );
		$sql   = $this->db->prepare(
			"SELECT reason, COUNT(*) AS count FROM {$table} GROUP BY reason ORDER BY count DESC LIMIT %d",
			$limit
		);
		return $this->db->get_results( $sql );
	}

	/**
	 * Feedback counts over time (by day).
	 *
	 * @param string $date_from Start date Y-m-d.
	 * @param string $date_to   End date Y-m-d.
	 * @return array<int, array<string, mixed>>
	 */
	public function feedback_over_time( $date_from = '', $date_to = '' ) {
		if ( ! $this->available() ) {
			return array();
		}
		$table = $this->db->feedbacks_table();
		$where = array( '1=1' );
		$args  = array();

		if ( $date_from ) {
			$where[] = 'deactivation_date >= %s';
			$args[]  = sanitize_text_field( $date_from );
		}
		if ( $date_to ) {
			$where[] = 'deactivation_date <= %s';
			$args[]  = sanitize_text_field( $date_to );
		}

		$w = implode( ' AND ', $where );
		$sql = "SELECT DATE(deactivation_date) AS day, COUNT(*) AS count FROM {$table} WHERE {$w} GROUP BY DATE(deactivation_date) ORDER BY day ASC";
		if ( ! empty( $args ) ) {
			$sql = $this->db->prepare( $sql, ...$args );
		}
		return $this->db->get_results( $sql );
	}

	/**
	 * Distinct plugin versions with counts.
	 *
	 * @param string $plugin_name Optional plugin filter.
	 * @param int    $limit       Limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function plugin_versions( $plugin_name = '', $limit = 50 ) {
		if ( ! $this->available() ) {
			return array();
		}
		$table = $this->db->feedbacks_table();
		$limit = max( 1, min( 200, absint( $limit ) ) );

		if ( $plugin_name ) {
			$sql = $this->db->prepare(
				"SELECT plugin_name, plugin_version, COUNT(*) AS count FROM {$table} WHERE plugin_name = %s GROUP BY plugin_name, plugin_version ORDER BY count DESC LIMIT %d",
				sanitize_text_field( $plugin_name ),
				$limit
			);
		} else {
			$sql = $this->db->prepare(
				"SELECT plugin_name, plugin_version, COUNT(*) AS count FROM {$table} GROUP BY plugin_name, plugin_version ORDER BY count DESC LIMIT %d",
				$limit
			);
		}
		return $this->db->get_results( $sql );
	}
}
