<?php
/**
 * Tracker Engine.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PVTS_Tracker {

	/**
	 * DB instance.
	 *
	 * @var PVTS_DB
	 */
	private $db;

	/**
	 * Constructor.
	 *
	 * @param PVTS_DB $db DB class instance.
	 */
	public function __construct( $db ) {
		$this->db = $db;

		// Hook frontend scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_tracker_script' ) );

		// Hook REST API registration.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Enqueue frontend script.
	 */
	public function enqueue_tracker_script() {
		// Only track actual page views, not feeds or admin screens.
		if ( is_feed() || is_admin() || is_preview() ) {
			return;
		}

		// Determine Post ID.
		// 0 for Homepage/Frontpage.
		// Singular ID for posts, pages, custom posts.
		// Skip other archive lists to keep statistics clean.
		$post_id = -1;
		if ( is_front_page() || is_home() ) {
			$post_id = 0;
		} elseif ( is_singular() ) {
			$post_id = get_the_ID();
		}

		// If page is not trackable, skip script enqueuing.
		if ( $post_id < 0 ) {
			return;
		}

		wp_enqueue_script(
			'pvts-tracker',
			PVTS_URL . 'assets/js/tracker.js',
			array(),
			PVTS_VERSION,
			true
		);

		// Localize parameters for the JS fetch request.
		wp_localize_script(
			'pvts-tracker',
			'pvts_config',
			array(
				'rest_url' => esc_url_raw( rest_url( 'pageview-tracker/v1/track' ) ),
				'post_id'  => $post_id,
				'nonce'    => wp_create_nonce( 'wp_rest' ), // Rest API standard authorization nonce.
			)
		);
	}

	/**
	 * Register REST API route.
	 */
	public function register_routes() {
		register_rest_route(
			'pageview-tracker/v1',
			'/track',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_tracking_request' ),
				'permission_callback' => '__return_true', // Open endpoint for public frontend hits.
			)
		);
	}

	/**
	 * Handle incoming REST tracking request.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function handle_tracking_request( $request ) {
		// Bot check: ignore known search engines & spiders to avoid skewing views.
		if ( $this->is_bot_request() ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Skipped bot view.' ), 200 );
		}

		$post_id = intval( $request->get_param( 'post_id' ) );

		// Validate post ID. Must be 0 (homepage) or a valid published post ID.
		if ( $post_id < 0 ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid Post ID.' ), 400 );
		}

		if ( $post_id > 0 ) {
			$post_status = get_post_status( $post_id );
			if ( ! $post_status || 'publish' !== $post_status ) {
				return new WP_REST_Response( array( 'success' => false, 'message' => 'Post not published or invalid.' ), 400 );
			}

			// Ensure the post type is publicly viewable.
			$post_type = get_post_type( $post_id );
			if ( ! is_post_type_viewable( $post_type ) ) {
				return new WP_REST_Response( array( 'success' => false, 'message' => 'Post type is not viewable.' ), 400 );
			}
		}

		// Log view in database.
		$result = $this->db->log_view( $post_id );

		if ( false === $result ) {
			return new WP_REST_Response( array( 'success' => false, 'message' => 'Database log failure.' ), 500 );
		}

		return new WP_REST_Response( array( 'success' => true, 'message' => 'View tracked successfully.' ), 200 );
	}

	/**
	 * Identify standard bots and crawlers.
	 *
	 * @return bool
	 */
	private function is_bot_request() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return true;
		}

		$user_agent = strtolower( $_SERVER['HTTP_USER_AGENT'] );
		$bots       = array(
			'googlebot',
			'bingbot',
			'slurp',
			'duckduckbot',
			'baiduspider',
			'yandexbot',
			'sogou',
			'exabot',
			'facebot',
			'ia_archiver',
			'twitterbot',
			'linkedinbot',
			'pinterestbot',
			'slackbot',
			'telegrambot',
			'whatsapp',
			'ahrefsbot',
			'semrushbot',
			'mj12bot',
			'screaming frog',
		);

		foreach ( $bots as $bot ) {
			if ( strpos( $user_agent, $bot ) !== false ) {
				return true;
			}
		}

		return false;
	}
}
