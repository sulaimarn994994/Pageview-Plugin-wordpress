<?php
/**
 * Database Handler.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVTS_DB {

	/**
	 * Table name for pageview history.
	 *
	 * @var string
	 */
	private $table_name;

	/**
	 * Constructor.
	 */
	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'pageview_history';

		// Run database setup if version is older or if tables/columns are missing.
		$db_version      = get_option( 'pvts_db_version', '0' );
		$ip_table        = $wpdb->prefix . 'pageview_ips';
		
		// Check schema health to prevent database migration traps.
		$column_exists   = $wpdb->get_results( "SHOW COLUMNS FROM {$this->table_name} LIKE 'unique_views'" );
		$ip_table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $ip_table ) );

		if ( version_compare( $db_version, PVTS_VERSION, '<' ) || empty( $column_exists ) || empty( $ip_table_exists ) ) {
			$this->create_table();
			update_option( 'pvts_db_version', PVTS_VERSION );
		}
	}

	/**
	 * Create the custom database table.
	 */
	public function create_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$this->table_name} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			post_id bigint(20) NOT NULL,
			view_date date NOT NULL,
			views bigint(20) NOT NULL DEFAULT 1,
			unique_views bigint(20) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY post_date (post_id,view_date),
			KEY post_id (post_id),
			KEY view_date (view_date)
		) $charset_collate;";

		$ip_table = $wpdb->prefix . 'pageview_ips';
		$sql_ips = "CREATE TABLE {$ip_table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			post_id bigint(20) NOT NULL,
			ip_address varchar(100) NOT NULL,
			first_visited date NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY post_ip (post_id,ip_address),
			KEY post_id (post_id),
			KEY ip_address (ip_address)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		dbDelta( $sql_ips );
	}

	/**
	 * Increment view count for a specific post.
	 *
	 * @param int $post_id Post or page ID. 0 represents homepage.
	 * @return int|bool Number of rows affected or false on failure.
	 */
	public function log_view( $post_id ) {
		global $wpdb;

		$post_id = intval( $post_id );
		$today   = current_time( 'Y-m-d' ); // Matches WP timezone settings.
		$ip      = $this->get_ip_address();

		$ip_table = $wpdb->prefix . 'pageview_ips';

		// Try to insert the IP log.
		$insert_ip_query = $wpdb->prepare(
			"INSERT IGNORE INTO {$ip_table} (post_id, ip_address, first_visited)
			VALUES (%d, %s, %s)",
			$post_id,
			$ip,
			$today
		);
		$affected_rows = $wpdb->query( $insert_ip_query );
		$is_new_ip     = ( $affected_rows > 0 );

		if ( $is_new_ip ) {
			// Increment both views and unique_views.
			$query = $wpdb->prepare(
				"INSERT INTO {$this->table_name} (post_id, view_date, views, unique_views)
				VALUES (%d, %s, 1, 1)
				ON DUPLICATE KEY UPDATE views = views + 1, unique_views = unique_views + 1",
				$post_id,
				$today
			);
		} else {
			// Increment only views.
			$query = $wpdb->prepare(
				"INSERT INTO {$this->table_name} (post_id, view_date, views, unique_views)
				VALUES (%d, %s, 1, 0)
				ON DUPLICATE KEY UPDATE views = views + 1",
				$post_id,
				$today
			);
		}

		return $wpdb->query( $query );
	}

	/**
	 * Get visitor IP address.
	 *
	 * @return string IP address.
	 */
	private function get_ip_address() {
		$ip = '';
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
			$ip_list = explode( ',', $ip );
			$ip = trim( $ip_list[0] );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Get total views for a specific date range.
	 *
	 * @param int $days Number of days to look back. 0 for all-time.
	 * @return int Total views.
	 */
	public function get_total_views( $days = 0 ) {
		global $wpdb;

		if ( $days > 0 ) {
			// Find views starting from N days ago (e.g. today is 1 day ago)
			$start_date = current_datetime()->modify( '-' . ( intval( $days ) - 1 ) . ' days' )->format( 'Y-m-d' );
			$query      = $wpdb->prepare(
				"SELECT SUM(views) FROM {$this->table_name} WHERE view_date >= %s",
				$start_date
			);
		} else {
			// All-time views
			$query = "SELECT SUM(views) FROM {$this->table_name}";
		}

		$result = $wpdb->get_var( $query );
		return $result ? intval( $result ) : 0;
	}

	/**
	 * Get total unique views for a specific date range.
	 *
	 * @param int $days Number of days to look back. 0 for all-time.
	 * @return int Total unique views.
	 */
	public function get_total_unique_views( $days = 0 ) {
		global $wpdb;

		if ( $days > 0 ) {
			$start_date = current_datetime()->modify( '-' . ( intval( $days ) - 1 ) . ' days' )->format( 'Y-m-d' );
			$query      = $wpdb->prepare(
				"SELECT SUM(unique_views) FROM {$this->table_name} WHERE view_date >= %s",
				$start_date
			);
		} else {
			$query = "SELECT SUM(unique_views) FROM {$this->table_name}";
		}

		$result = $wpdb->get_var( $query );
		return $result ? intval( $result ) : 0;
	}

	/**
	 * Get views count for today.
	 *
	 * @return int
	 */
	public function get_today_views() {
		global $wpdb;
		$today  = current_time( 'Y-m-d' );
		$query  = $wpdb->prepare( "SELECT SUM(views) FROM {$this->table_name} WHERE view_date = %s", $today );
		$result = $wpdb->get_var( $query );
		return $result ? intval( $result ) : 0;
	}

	/**
	 * Get unique views count for today.
	 *
	 * @return int
	 */
	public function get_today_unique_views() {
		global $wpdb;
		$today  = current_time( 'Y-m-d' );
		$query  = $wpdb->prepare( "SELECT SUM(unique_views) FROM {$this->table_name} WHERE view_date = %s", $today );
		$result = $wpdb->get_var( $query );
		return $result ? intval( $result ) : 0;
	}

	/**
	 * Get historical views grouped by date.
	 *
	 * @param string $start_date Start date (Y-m-d format).
	 * @param string $end_date End date (Y-m-d format).
	 * @return array List of objects containing view_date, total_views, and total_unique_views.
	 */
	public function get_views_by_date_range( $start_date, $end_date ) {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT view_date, SUM(views) as total_views, SUM(unique_views) as total_unique_views 
			FROM {$this->table_name} 
			WHERE view_date BETWEEN %s AND %s 
			GROUP BY view_date 
			ORDER BY view_date ASC",
			$start_date,
			$end_date
		);

		return $wpdb->get_results( $query, ARRAY_A );
	}

	/**
	 * Get popular pages.
	 *
	 * @param int $limit Max number of pages to return.
	 * @return array List of popular pages with post title, ID, total views, and total unique views.
	 */
	public function get_popular_pages( $limit = 10 ) {
		global $wpdb;

		$query = $wpdb->prepare(
			"SELECT h.post_id, SUM(h.views) as total_views, SUM(h.unique_views) as total_unique_views, p.post_title, p.post_type
			FROM {$this->table_name} h
			LEFT JOIN {$wpdb->posts} p ON h.post_id = p.ID
			GROUP BY h.post_id
			ORDER BY total_views DESC
			LIMIT %d",
			intval( $limit )
		);

		$results = $wpdb->get_results( $query, ARRAY_A );

		// Format names for homepage or pages without titles.
		foreach ( $results as &$row ) {
			if ( 0 === intval( $row['post_id'] ) ) {
				$row['post_title'] = __( 'Homepage', 'pageview-tracker-stats' );
				$row['post_type']  = 'homepage';
			} elseif ( empty( $row['post_title'] ) ) {
				$row['post_title'] = __( '(Trash or Deleted Post)', 'pageview-tracker-stats' ) . ' [ID: ' . $row['post_id'] . ']';
				$row['post_type']  = 'unknown';
			}
		}

		return $results;
	}

	/**
	 * Get total count of unique posts tracked.
	 *
	 * @return int
	 */
	public function get_total_tracked_pages() {
		global $wpdb;
		$query  = "SELECT COUNT(DISTINCT post_id) FROM {$this->table_name}";
		$result = $wpdb->get_var( $query );
		return $result ? intval( $result ) : 0;
	}
}
