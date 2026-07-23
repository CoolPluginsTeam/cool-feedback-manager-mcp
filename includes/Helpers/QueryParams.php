<?php
/**
 * Query parameter sanitizer / normalizer for list endpoints.
 *
 * @package CoolFeedbackManagerMCP
 */

namespace CoolFeedbackManagerMCP\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Normalizes pagination, sorting, and common filters.
 */
class QueryParams {

	/**
	 * Normalize list/query arguments.
	 *
	 * @param array<string, mixed> $args            Raw args.
	 * @param string[]             $allowed_orderby Whitelisted orderby columns.
	 * @return array<string, mixed>
	 */
	public static function normalize( array $args, array $allowed_orderby ) {
		$settings = Settings::get();
		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = absint( $args['per_page'] ?? $settings['default_page_size'] );
		$per_page = max( 1, min( (int) $settings['max_page_size'], $per_page ) );

		$orderby = sanitize_key( (string) ( $args['orderby'] ?? $allowed_orderby[0] ) );
		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = $allowed_orderby[0];
		}

		$order = strtoupper( (string) ( $args['order'] ?? 'DESC' ) );
		if ( ! in_array( $order, Defaults::sort_directions(), true ) ) {
			$order = 'DESC';
		}

		$offset = ( $page - 1 ) * $per_page;

		return array(
			'page'     => $page,
			'per_page' => $per_page,
			'offset'   => $offset,
			'orderby'  => $orderby,
			'order'    => $order,
			'search'   => isset( $args['search'] ) ? sanitize_text_field( (string) $args['search'] ) : '',
		);
	}

	/**
	 * Build a standard paginated response envelope.
	 *
	 * @param array<int, mixed> $items Items.
	 * @param int               $total Total matching rows.
	 * @param array             $query Normalized query.
	 * @return array<string, mixed>
	 */
	public static function paginated_response( array $items, $total, array $query ) {
		$total    = (int) $total;
		$per_page = (int) $query['per_page'];
		$page     = (int) $query['page'];

		return array(
			'items'       => $items,
			'total'       => $total,
			'page'        => $page,
			'per_page'    => $per_page,
			'total_pages' => $per_page > 0 ? (int) ceil( $total / $per_page ) : 0,
		);
	}
}
