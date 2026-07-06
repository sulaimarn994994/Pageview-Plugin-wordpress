<?php
/**
 * Plugin Name: Pageview Tracker & Stats
 * Plugin URI:  https://github.com/google-deepmind/antigravity
 * Description: A lightweight, self-hosted WordPress plugin to track page views and display detailed visual graphs in the WordPress backend, along with real-time stats in the admin toolbar.
 * Version:     1.1.0
 * Author:      Antigravity AI
 * Author URI:  https://github.com/google-deepmind/antigravity
 * License:     GPL2
 * Text Domain: pageview-tracker-stats
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Constants.
define( 'PVTS_VERSION', '1.1.0' );
define( 'PVTS_PATH', plugin_dir_path( __FILE__ ) );
define( 'PVTS_URL', plugin_dir_url( __FILE__ ) );
define( 'PVTS_BASENAME', plugin_basename( __FILE__ ) );

// Include required classes.
require_once PVTS_PATH . 'includes/class-db.php';
require_once PVTS_PATH . 'includes/class-tracker.php';
require_once PVTS_PATH . 'includes/class-admin.php';

/**
 * Main Plugin Class.
 */
class Pageview_Tracker_Stats {

	/**
	 * Instance of this class.
	 *
	 * @var Pageview_Tracker_Stats
	 */
	private static $instance = null;

	/**
	 * Database helper instance.
	 *
	 * @var PVTS_DB
	 */
	public $db;

	/**
	 * Tracker engine instance.
	 *
	 * @var PVTS_Tracker
	 */
	public $tracker;

	/**
	 * Admin dashboard instance.
	 *
	 * @var PVTS_Admin
	 */
	public $admin;

	/**
	 * Get class instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Initialize DB first.
		$this->db = new PVTS_DB();

		// Initialize tracker and admin dashboard.
		$this->tracker = new PVTS_Tracker( $this->db );
		$this->admin   = new PVTS_Admin( $this->db );

		// Hook activation.
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
	}

	/**
	 * Activation callback.
	 */
	public function activate() {
		// Create DB tables.
		$this->db->create_table();

		// Flush rewrite rules just in case (e.g. for REST API).
		flush_rewrite_rules();
	}
}

// Instantiate the plugin.
function run_pageview_tracker_stats() {
	return Pageview_Tracker_Stats::get_instance();
}
run_pageview_tracker_stats();
