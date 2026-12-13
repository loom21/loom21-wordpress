<?php
/**
 * The plugin's settings: one option, checked on save and read with defaults.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and checks the settings and a button's attributes.
 */
final class Loom21_BB_Settings {

	const OPTION = 'loom21_buy_button';

	const DEFAULT_API_BASE = 'https://app.loom21.com/storefront/v1';

	/**
	 * The settings with their defaults. Empty strings mean "the button's own default".
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'key'           => '',
			'label'         => '',
			'theme'         => 'auto',
			'accent'        => '',
			'price_display' => 'both',
			'show_price'    => true,
			'show_quantity' => true,
			'api_base'      => '',
		);
	}

	/**
	 * The stored settings over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * The publishable key, or '' when none is set.
	 *
	 * @return string
	 */
	public static function key() {
		return (string) self::get()['key'];
	}

	/**
	 * The Storefront API's address: the setting, else Loom21's.
	 *
	 * @return string
	 */
	public static function api_base() {
		$base = (string) self::get()['api_base'];
		return '' === $base ? self::DEFAULT_API_BASE : $base;
	}

	/**
	 * Sanitises the settings form (register_setting's callback).
	 *
	 * @param mixed $input The submitted values.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$old   = self::get();
		$out   = self::defaults();

		$key = isset( $input['key'] ) ? trim( sanitize_text_field( wp_unslash( $input['key'] ) ) ) : '';
		if ( '' === $key || self::valid_key( $key ) ) {
			$out['key'] = $key;
		} else {
			$out['key'] = $old['key'];
			add_settings_error( self::OPTION, 'key', __( 'That isn\'t a publishable key. It starts with l21_pk_: copy it from Loom21, Online store → your storefront → Developer.', 'loom21-buy-button' ) );
		}

		$out['label']         = isset( $input['label'] ) ? self::label( wp_unslash( $input['label'] ) ) : '';
		$out['theme']         = self::choice( $input['theme'] ?? '', array( 'auto', 'light', 'dark' ), 'auto' );
		$out['price_display'] = self::choice( $input['price_display'] ?? '', array( 'both', 'fiat', 'sats' ), 'both' );
		$out['show_price']    = ! empty( $input['show_price'] );
		$out['show_quantity'] = ! empty( $input['show_quantity'] );

		$accent = isset( $input['accent'] ) ? trim( (string) wp_unslash( $input['accent'] ) ) : '';
		if ( '' === $accent || self::valid_accent( $accent ) ) {
			$out['accent'] = $accent;
		} else {
			$out['accent'] = $old['accent'];
			add_settings_error( self::OPTION, 'accent', __( 'The colour must be a hex colour such as #0b7a3e.', 'loom21-buy-button' ) );
		}

		$api = isset( $input['api_base'] ) ? trim( (string) wp_unslash( $input['api_base'] ) ) : '';
		if ( '' === $api || self::DEFAULT_API_BASE === rtrim( $api, '/' ) ) {
			$out['api_base'] = '';
		} elseif ( self::valid_api_base( $api ) ) {
			$out['api_base'] = rtrim( esc_url_raw( $api ), '/' );
		} else {
			$out['api_base'] = $old['api_base'];
			add_settings_error( self::OPTION, 'api_base', __( 'The API address must be an https:// address (http:// only on a local or development site).', 'loom21-buy-button' ) );
		}

		if ( $out['key'] !== $old['key'] || $out['api_base'] !== $old['api_base'] ) {
			delete_transient( Loom21_BB_Api::STATUS_TRANSIENT );
		}
		return $out;
	}

	/**
	 * A publishable key: l21_pk_ then letters, digits and underscores.
	 *
	 * @param string $key The key.
	 * @return bool
	 */
	public static function valid_key( $key ) {
		return (bool) preg_match( '/^l21_pk_[A-Za-z0-9_]{4,120}$/', $key );
	}

	/**
	 * A hex colour (#rgb or #rrggbb).
	 *
	 * @param string $accent The colour.
	 * @return bool
	 */
	public static function valid_accent( $accent ) {
		return null !== sanitize_hex_color( $accent );
	}

	/**
	 * An https:// address, or http:// on a local or development site (for a Loom21 running on this machine).
	 *
	 * @param string $url The address.
	 * @return bool
	 */
	public static function valid_api_base( $url ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! empty( $parts['query'] ) || ! empty( $parts['user'] ) ) {
			return false;
		}
		if ( 'https' === $parts['scheme'] ) {
			return true;
		}
		return 'http' === $parts['scheme'] && in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	/**
	 * Button text: plain text, at most 40 characters.
	 *
	 * @param mixed $label The text.
	 * @return string
	 */
	public static function label( $label ) {
		$label = trim( sanitize_text_field( (string) $label ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 40 ) : substr( $label, 0, 40 );
	}

	/**
	 * A product slug or id, as the Storefront API takes it.
	 *
	 * @param mixed $product The slug or id.
	 * @return string '' when it isn't one.
	 */
	public static function product( $product ) {
		$product = trim( (string) $product );
		return preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]{0,159}$/', $product ) ? $product : '';
	}

	/**
	 * One of the allowed values, else the fallback.
	 *
	 * @param mixed    $value    The value.
	 * @param string[] $allowed  The allowed values.
	 * @param string   $fallback The fallback.
	 * @return string
	 */
	public static function choice( $value, array $allowed, $fallback ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
