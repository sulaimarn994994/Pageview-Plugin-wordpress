<?php
/**
 * Admin Dashboard Handler.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVTS_Admin {

	/**
	 * DB instance.
	 *
	 * @var PVTS_DB
	 */
	private $db;

	/**
	 * Admin menu page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook;

	/**
	 * Constructor.
	 *
	 * @param PVTS_DB $db DB class instance.
	 */
	public function __construct( $db ) {
		$this->db = $db;

		// Add Dashboard Menu.
		add_action( 'admin_menu', array( $this, 'add_dashboard_menu' ) );

		// Load Dashboard Assets.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Hook into Admin Bar.
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 99 );
	}

	/**
	 * Register Admin Dashboard Menu Page.
	 */
	public function add_dashboard_menu() {
		$this->page_hook = add_menu_page(
			__( 'Pageview Stats', 'pageview-tracker-stats' ),
			__( 'Pageview Stats', 'pageview-tracker-stats' ),
			'manage_options',
			'pageview-stats',
			array( $this, 'render_dashboard_page' ),
			'dashicons-chart-area',
			30
		);
	}

	/**
	 * Enqueue styles & scripts on the admin analytics page.
	 *
	 * @param string $hook The current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load assets on our custom admin page.
		if ( $hook !== $this->page_hook ) {
			return;
		}

		// Enqueue Chart.js CDN.
		wp_enqueue_script(
			'chartjs',
			'https://cdn.jsdelivr.net/npm/chart.js',
			array(),
			'4.4.1',
			false
		);

		// Enqueue our custom dashboard CSS.
		wp_enqueue_style(
			'pvts-dashboard-style',
			PVTS_URL . 'assets/css/dashboard.css',
			array(),
			PVTS_VERSION
		);

		// Enqueue our custom dashboard JS.
		wp_enqueue_script(
			'pvts-dashboard-script',
			PVTS_URL . 'assets/js/dashboard.js',
			array( 'chartjs', 'jquery' ),
			PVTS_VERSION,
			true
		);

		// Get 30 days view history for Chart data.
		$now        = current_datetime();
		$start_date = $now->modify( '-29 days' )->format( 'Y-m-d' );
		$end_date   = $now->format( 'Y-m-d' );
		$raw_data   = $this->db->get_views_by_date_range( $start_date, $end_date );

		// Index database rows by date.
		$views_by_date        = array();
		$unique_views_by_date = array();
		foreach ( $raw_data as $row ) {
			$views_by_date[ $row['view_date'] ]        = intval( $row['total_views'] );
			$unique_views_by_date[ $row['view_date'] ] = intval( $row['total_unique_views'] );
		}

		// Fill missing dates with 0 views to ensure a smooth, continuous chart.
		$chart_labels      = array();
		$chart_data        = array();
		$chart_unique_data = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$date         = $now->modify( '-' . $i . ' days' )->format( 'Y-m-d' );
			$display_date = $now->modify( '-' . $i . ' days' )->format( 'M d' );

			$chart_labels[]      = $display_date;
			$chart_data[]        = isset( $views_by_date[ $date ] ) ? $views_by_date[ $date ] : 0;
			$chart_unique_data[] = isset( $unique_views_by_date[ $date ] ) ? $unique_views_by_date[ $date ] : 0;
		}

		// Localize metrics data to dashboard.js.
		wp_localize_script(
			'pvts-dashboard-script',
			'pvts_chart_data',
			array(
				'labels'       => $chart_labels,
				'views'        => $chart_data,
				'unique_views' => $chart_unique_data,
			)
		);
	}

	/**
	 * Inject statistics node directly into WordPress top admin toolbar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar WP_Admin_Bar instance.
	 */
	public function add_admin_bar_node( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$today_views  = $this->db->get_today_views();
		$today_unique = $this->db->get_today_unique_views();

		$wp_admin_bar->add_node(
			array(
				'id'    => 'pvts-today-stats',
				'title' => sprintf(
					'<span class="ab-icon dashicons-chart-area" style="top:2px;"></span><span class="ab-label">%s: %s / %s</span>',
					__( 'Views Today', 'pageview-tracker-stats' ),
					number_format( $today_views ),
					number_format( $today_unique )
				),
				'href'  => admin_url( 'admin.php?page=pageview-stats' ),
				'meta'  => array(
					'title' => __( 'View Pageview Statistics Dashboard (Total / Unique)', 'pageview-tracker-stats' ),
				),
			)
		);
	}

	/**
	 * Render the main backend dashboard HTML interface.
	 */
	public function render_dashboard_page() {
		// Secure authorization check.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'pageview-tracker-stats' ) );
		}

		// Pull quick metrics.
		$today_views   = $this->db->get_today_views();
		$today_unique  = $this->db->get_today_unique_views();

		$week_views    = $this->db->get_total_views( 7 );
		$week_unique   = $this->db->get_total_unique_views( 7 );

		$month_views   = $this->db->get_total_views( 30 );
		$month_unique  = $this->db->get_total_unique_views( 30 );

		$all_time      = $this->db->get_total_views( 0 );
		$tracked_pages = $this->db->get_total_tracked_pages();
		$popular_pages = $this->db->get_popular_pages( 10 );
		?>
		<div class="wrap pvts-dashboard-wrap">
			<!-- Dashboard Header -->
			<div class="pvts-header">
				<div class="pvts-header-title">
					<h1>📊 <?php esc_html_e( 'Pageview Analytics', 'pageview-tracker-stats' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Real-time self-hosted website pageview insights.', 'pageview-tracker-stats' ); ?></p>
				</div>
				<div class="pvts-header-meta">
					<span class="pvts-badge active-live"><?php esc_html_e( 'Live Tracking Active', 'pageview-tracker-stats' ); ?></span>
				</div>
			</div>

			<!-- Grid of Metric Cards -->
			<div class="pvts-metrics-grid">
				<div class="pvts-card metric-card">
					<div class="metric-icon today-icon">📈</div>
					<div class="metric-details">
						<h3><?php esc_html_e( 'Views Today', 'pageview-tracker-stats' ); ?></h3>
						<p class="metric-number">
							<span class="total-count" title="<?php esc_attr_e( 'Total Views', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $today_views ) ); ?></span>
							<span class="metric-separator">/</span>
							<span class="unique-count" title="<?php esc_attr_e( 'Unique Views (IP Check)', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $today_unique ) ); ?></span>
						</p>
						<span class="metric-subtext"><?php esc_html_e( 'Total / Unique IP', 'pageview-tracker-stats' ); ?></span>
					</div>
				</div>

				<div class="pvts-card metric-card">
					<div class="metric-icon week-icon">📅</div>
					<div class="metric-details">
						<h3><?php esc_html_e( 'Last 7 Days', 'pageview-tracker-stats' ); ?></h3>
						<p class="metric-number">
							<span class="total-count" title="<?php esc_attr_e( 'Total Views', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $week_views ) ); ?></span>
							<span class="metric-separator">/</span>
							<span class="unique-count" title="<?php esc_attr_e( 'Unique Views (IP Check)', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $week_unique ) ); ?></span>
						</p>
						<span class="metric-subtext"><?php esc_html_e( 'Total / Unique IP', 'pageview-tracker-stats' ); ?></span>
					</div>
				</div>

				<div class="pvts-card metric-card">
					<div class="metric-icon month-icon">📊</div>
					<div class="metric-details">
						<h3><?php esc_html_e( 'Last 30 Days', 'pageview-tracker-stats' ); ?></h3>
						<p class="metric-number">
							<span class="total-count" title="<?php esc_attr_e( 'Total Views', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $month_views ) ); ?></span>
							<span class="metric-separator">/</span>
							<span class="unique-count" title="<?php esc_attr_e( 'Unique Views (IP Check)', 'pageview-tracker-stats' ); ?>"><?php echo esc_html( number_format( $month_unique ) ); ?></span>
						</p>
						<span class="metric-subtext"><?php esc_html_e( 'Total / Unique IP', 'pageview-tracker-stats' ); ?></span>
					</div>
				</div>

				<div class="pvts-card metric-card">
					<div class="metric-icon pages-icon">📄</div>
					<div class="metric-details">
						<h3><?php esc_html_e( 'Tracked Pages', 'pageview-tracker-stats' ); ?></h3>
						<p class="metric-number"><?php echo esc_html( number_format( $tracked_pages ) ); ?></p>
						<span class="metric-subtext"><?php printf( esc_html__( 'All-time: %s total views', 'pageview-tracker-stats' ), number_format( $all_time ) ); ?></span>
					</div>
				</div>
			</div>

			<!-- Main Chart Visualization -->
			<div class="pvts-card chart-card">
				<div class="card-header">
					<h2>📈 <?php esc_html_e( 'Pageviews Over Time (Last 30 Days)', 'pageview-tracker-stats' ); ?></h2>
				</div>
				<div class="chart-container">
					<canvas id="pvtsChart"></canvas>
				</div>
			</div>

			<!-- Popular Pages Section -->
			<div class="pvts-card table-card">
				<div class="card-header">
					<h2>🔥 <?php esc_html_e( 'Most Visited Pages', 'pageview-tracker-stats' ); ?></h2>
				</div>
				<div class="table-container">
					<table class="pvts-table">
						<thead>
							<tr>
								<th class="col-rank">#</th>
								<th class="col-title"><?php esc_html_e( 'Page / Post Title', 'pageview-tracker-stats' ); ?></th>
								<th class="col-type"><?php esc_html_e( 'Type', 'pageview-tracker-stats' ); ?></th>
								<th class="col-views"><?php esc_html_e( 'Total Views', 'pageview-tracker-stats' ); ?></th>
								<th class="col-unique-views"><?php esc_html_e( 'Unique Views (IP)', 'pageview-tracker-stats' ); ?></th>
								<th class="col-actions"><?php esc_html_e( 'Actions', 'pageview-tracker-stats' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( ! empty( $popular_pages ) ) : ?>
								<?php 
								$rank = 1;
								foreach ( $popular_pages as $page ) : 
									?>
									<tr>
										<td class="col-rank"><?php echo esc_html( $rank++ ); ?></td>
										<td class="col-title font-medium">
											<?php echo esc_html( $page['post_title'] ); ?>
										</td>
										<td class="col-type">
											<span class="type-badge badge-<?php echo esc_attr( $page['post_type'] ); ?>">
												<?php echo esc_html( ucfirst( $page['post_type'] ) ); ?>
											</span>
										</td>
										<td class="col-views font-bold">
											<?php echo esc_html( number_format( $page['total_views'] ) ); ?>
										</td>
										<td class="col-unique-views font-bold" style="color: #10b981;">
											<?php echo esc_html( number_format( $page['total_unique_views'] ) ); ?>
										</td>
										<td class="col-actions">
											<?php if ( $page['post_id'] > 0 ) : ?>
												<a href="<?php echo esc_url( get_permalink( $page['post_id'] ) ); ?>" class="btn-action view-btn" target="_blank" title="<?php esc_attr_e( 'View Page', 'pageview-tracker-stats' ); ?>">🔗</a>
												<a href="<?php echo esc_url( get_edit_post_link( $page['post_id'] ) ); ?>" class="btn-action edit-btn" title="<?php esc_attr_e( 'Edit Page', 'pageview-tracker-stats' ); ?>">⚙️</a>
											<?php else : ?>
												<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn-action view-btn" target="_blank" title="<?php esc_attr_e( 'View Page', 'pageview-tracker-stats' ); ?>">🔗</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="6" class="no-data">
										<?php esc_html_e( 'No pageview records tracked yet. Start browsing your site frontend to populate data.', 'pageview-tracker-stats' ); ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}
}
