<?php
/**
 * Server-side calls to the Loom21 Storefront API, for the settings page and the block editor only.
 * Visitors' browsers call the API themselves, through the Buy button script.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A small client for the Storefront API's read endpoints.
 */
final class Loom21_BB_Api {

	const STATUS_TRANSIENT = 'loom21_bb_status';

	/**
	 * This site's origin (scheme, host and port), the address the storefront's Allowed websites must list.
	 *
	 * @return string
	 */
	public static function site_origin() {
		$parts  = wp_parse_url( home_url() );
		$origin = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' );
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . $parts['port'];
		}
		return $origin;
	}

	/**
	 * Checks the key against the API, as this site's pages will call it (with this site's Origin), so a site missing
	 * from Allowed websites shows here rather than as a broken button. Cached 5 minutes; cleared when the key changes.
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array{ok: bool, code: string, store: string, checkoutAvailable: bool, origin: string}
	 */
	public static function status( $fresh = false ) {
		$origin = self::site_origin();
		$result = array(
			'ok'                => false,
			'code'              => '',
			'store'             => '',
			'checkoutAvailable' => false,
			'origin'            => $origin,
		);
		if ( '' === Loom21_BB_Settings::key() ) {
			$result['code'] = 'no_key';
			return $result;
		}
		if ( ! $fresh ) {
			$cached = get_transient( self::STATUS_TRANSIENT );
			if ( is_array( $cached ) && ( $cached['origin'] ?? '' ) === $origin ) {
				return $cached;
			}
		}

		$response = self::get( '/store', array(), $origin );
		if ( is_wp_error( $response ) ) {
			$result['code'] = $response->get_error_code();
		} else {
			$result['ok']                = true;
			$result['store']             = isset( $response['name'] ) ? (string) $response['name'] : '';
			$result['checkoutAvailable'] = ! empty( $response['checkoutAvailable'] );
		}
		// An unreachable API isn't kept: the next page load tries again.
		if ( 'unreachable' !== $result['code'] ) {
			set_transient( self::STATUS_TRANSIENT, $result, 5 * MINUTE_IN_SECONDS );
		}
		return $result;
	}

	/**
	 * Published products for the block editor's picker: at most 20, by name.
	 *
	 * @param string $query Words to search for; '' lists the newest.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public static function products( $query ) {
		$args = array(
			'pageSize' => 20,
			'sort'     => '' === $query ? 'newest' : 'name',
		);
		if ( '' !== $query ) {
			$args['q'] = $query;
		}
		$response = self::get( '/products', $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$items = isset( $response['items'] ) && is_array( $response['items'] ) ? $response['items'] : array();
		return array_values( array_map( array( __CLASS__, 'summary' ), $items ) );
	}

	/**
	 * One product, by slug or id, for the editor's card.
	 *
	 * @param string $product The slug or id.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function product( $product ) {
		$response = self::get( '/products/' . rawurlencode( $product ) );
		return is_wp_error( $response ) ? $response : self::summary( $response );
	}

	/**
	 * The fields the editor uses, and nothing else.
	 *
	 * @param mixed $p A product from the API.
	 * @return array<string, mixed>
	 */
	private static function summary( $p ) {
		$p     = is_array( $p ) ? $p : array();
		$image = null;
		if ( isset( $p['image']['thumb'] ) ) {
			$image = $p['image']['thumb'];
		} elseif ( isset( $p['images'][0]['thumb'] ) ) {
			$image = $p['images'][0]['thumb'];
		}
		return array(
			'id'        => isset( $p['id'] ) ? (int) $p['id'] : 0,
			'slug'      => isset( $p['slug'] ) ? (string) $p['slug'] : '',
			'name'      => isset( $p['name'] ) ? (string) $p['name'] : '',
			'price'     => isset( $p['price'] ) ? (float) $p['price'] : null,
			'currency'  => isset( $p['currency'] ) ? (string) $p['currency'] : '',
			'isService' => ! empty( $p['isService'] ),
			'available' => isset( $p['availability']['status'] ) ? 'out_of_stock' !== $p['availability']['status'] : true,
			'image'     => is_string( $image ) && preg_match( '#^https?://#', $image ) ? $image : null,
		);
	}

	/**
	 * A GET to the API. Errors are WP_Errors with the API's problem code (invalid_key, origin_not_allowed, not_found,
	 * rate_limited, …), or unreachable.
	 *
	 * @param string      $path   The path under /storefront/v1.
	 * @param array       $query  Query arguments.
	 * @param string|null $origin An Origin header, to check Allowed websites; none is a server-to-server call.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function get( $path, array $query = array(), $origin = null ) {
		$key = Loom21_BB_Settings::key();
		if ( '' === $key ) {
			return new WP_Error( 'no_key', __( 'No publishable key is set.', 'loom21-buy-button' ) );
		}
		$url     = add_query_arg( array_map( 'rawurlencode', $query ), Loom21_BB_Settings::api_base() . $path );
		$headers = array(
			'Loom21-Publishable-Key' => $key,
			'Accept'                 => 'application/json',
		);
		if ( null !== $origin ) {
			$headers['Origin'] = $origin;
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => $headers,
				'user-agent'  => 'Loom21BuyButtonWordPress/' . LOOM21_BB_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'unreachable', $response->get_error_message() );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $status >= 200 && $status < 300 && is_array( $body ) ) {
			return $body;
		}
		$code = is_array( $body ) && isset( $body['code'] ) && is_string( $body['code'] ) ? $body['code'] : '';
		if ( '' === $code ) {
			$code = $status >= 500 || 0 === $status ? 'unreachable' : 'http_' . $status;
		}
		return new WP_Error( sanitize_key( $code ), '', array( 'status' => $status ) );
	}
}
