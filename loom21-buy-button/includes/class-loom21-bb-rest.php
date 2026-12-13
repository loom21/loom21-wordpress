<?php
/**
 * REST routes for the block editor: the connection status and the product picker. Only for people who can edit
 * posts; they read published products through the server, so the editor needs no Allowed websites entry.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's REST routes (namespace loom21-buy-button/v1).
 */
final class Loom21_BB_Rest {

	const NS = 'loom21-buy-button/v1';

	/**
	 * Registers the routes.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * The routes.
	 */
	public static function routes() {
		$can_edit = static function () {
			return current_user_can( 'edit_posts' );
		};

		register_rest_route(
			self::NS,
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $can_edit,
				'callback'            => static function () {
					$status                = Loom21_BB_Api::status();
					$status['settingsUrl'] = admin_url( 'options-general.php?page=' . Loom21_BB_Admin::PAGE );
					return rest_ensure_response( $status );
				},
			)
		);

		register_rest_route(
			self::NS,
			'/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $can_edit,
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static function ( $q ) {
							$q = trim( sanitize_text_field( (string) $q ) );
							return function_exists( 'mb_substr' ) ? mb_substr( $q, 0, 100 ) : substr( $q, 0, 100 );
						},
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					return self::answer( Loom21_BB_Api::products( (string) $request['q'] ) );
				},
			)
		);

		register_rest_route(
			self::NS,
			'/products/(?P<product>[A-Za-z0-9][A-Za-z0-9_-]{0,159})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => $can_edit,
				'callback'            => static function ( WP_REST_Request $request ) {
					return self::answer( Loom21_BB_Api::product( (string) $request['product'] ) );
				},
			)
		);
	}

	/**
	 * The API's answer, or its error as a REST error with the API's code (the editor words it).
	 *
	 * @param mixed $result An answer or a WP_Error.
	 * @return WP_REST_Response|WP_Error
	 */
	private static function answer( $result ) {
		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && ! empty( $data['status'] ) && (int) $data['status'] < 500 ? (int) $data['status'] : 502;
			if ( 'no_key' === $result->get_error_code() ) {
				$status = 409;
			}
			return new WP_Error( 'loom21_' . $result->get_error_code(), $result->get_error_code(), array( 'status' => $status ) );
		}
		return rest_ensure_response( $result );
	}
}
