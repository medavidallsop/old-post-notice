<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) or exit;

/**
 * REST API endpoints for the React settings UI.
 *
 * @since 2.4.0
 */
class Rest_Api {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 * @since 2.4.0
	 */
	public const REST_NAMESPACE = 'old-post-notice/v1';

	/**
	 * Constructor.
	 *
	 * @since 2.4.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 * @since 2.4.0
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);
	}

	/**
	 * Check whether the current user can manage plugin settings.
	 *
	 * @return bool|WP_Error
	 * @since 2.4.0
	 */
	public function check_permission() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'opn_rest_forbidden',
				__( 'You do not have permission to manage Old Post Notice settings.', 'old-post-notice' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * GET /settings handler.
	 *
	 * @return WP_REST_Response
	 * @since 2.4.0
	 */
	public function get_settings(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'settings'         => Settings::get_settings(),
				'postTypes'        => Settings::get_post_types_for_ui(),
				'hasDisplayFilter' => has_filter( 'old_post_notice_should_display' ),
			),
			200
		);
	}

	/**
	 * POST /settings handler.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 * @since 2.4.0
	 */
	public function save_settings( WP_REST_Request $request ): WP_REST_Response {
		$params    = $request->get_json_params();
		$raw_input = isset( $params['settings'] ) && is_array( $params['settings'] )
			? $params['settings']
			: $params;

		$settings_handler = new Settings();
		$sanitized        = $settings_handler->sanitize_settings( $raw_input );

		update_option( Settings::OPTION_NAME, $sanitized );

		return new WP_REST_Response(
			array(
				'settings'         => Settings::get_settings(),
				'postTypes'        => Settings::get_post_types_for_ui(),
				'hasDisplayFilter' => has_filter( 'old_post_notice_should_display' ),
				'message'          => __( 'Settings saved.', 'old-post-notice' ),
			),
			200
		);
	}
}
