<?php
/**
 * The [loom21_buy_button] shortcode and the block's front end: both print a <loom21-buy-button> element and load
 * the bundled script on that page only.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the <loom21-buy-button> element.
 */
final class Loom21_BB_Render {

	/**
	 * Registers the shortcode.
	 */
	public static function init() {
		add_shortcode( 'loom21_buy_button', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * [loom21_buy_button product="raw-honey-500g" label="Buy" quantity="1" show_price="yes" show_quantity="yes"
	 * price_display="both" theme="auto" accent="#0b7a3e" locale="en"]. Anything left out takes the settings.
	 *
	 * @param array|string $atts The shortcode's attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'product'       => '',
				'label'         => null,
				'quantity'      => null,
				'show_price'    => null,
				'show_quantity' => null,
				'price_display' => null,
				'theme'         => null,
				'accent'        => null,
				'locale'        => null,
			),
			is_array( $atts ) ? $atts : array(),
			'loom21_buy_button'
		);
		// In a block, so block themes' content width and spacing apply to it: an inline element sits outside the column.
		$html = self::element(
			array(
				'product'       => $atts['product'],
				'label'         => $atts['label'],
				'quantity'      => $atts['quantity'],
				'show_price'    => null === $atts['show_price'] ? null : self::yes( $atts['show_price'] ),
				'show_quantity' => null === $atts['show_quantity'] ? null : self::yes( $atts['show_quantity'] ),
				'price_display' => $atts['price_display'],
				'theme'         => $atts['theme'],
				'accent'        => $atts['accent'],
				'locale'        => $atts['locale'],
			)
		);
		return '' === $html || 0 === strpos( $html, '<p' ) ? $html : '<div class="loom21-buy-button-wrap">' . $html . '</div>';
	}

	/**
	 * The block's render callback. Block attributes left at "use the settings" are absent or empty.
	 *
	 * @param array $attributes The block's attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$a    = is_array( $attributes ) ? $attributes : array();
		$html = self::element(
			array(
				'product'       => $a['product'] ?? '',
				'label'         => $a['label'] ?? null,
				'quantity'      => $a['quantity'] ?? null,
				'show_price'    => self::tri( $a['showPrice'] ?? '' ),
				'show_quantity' => self::tri( $a['showQuantity'] ?? '' ),
				'price_display' => $a['priceDisplay'] ?? null,
				'theme'         => $a['theme'] ?? null,
				'accent'        => $a['accent'] ?? null,
				'locale'        => null,
			)
		);
		if ( '' === $html ) {
			return '';
		}
		// The button is inline, so "align center" needs text-align on the block (alignleft/alignright float it already).
		$extra = 'center' === ( $a['align'] ?? '' ) ? array( 'style' => 'text-align:center' ) : array();
		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes( $extra ), $html );
	}

	/**
	 * The element, or '' (a notice for editors) when there's no key or product.
	 *
	 * @param array<string, mixed> $opts This button's options; null or '' means the settings' value.
	 * @return string
	 */
	public static function element( array $opts ) {
		$settings = Loom21_BB_Settings::get();
		$product  = Loom21_BB_Settings::product( $opts['product'] ?? '' );

		if ( '' === $settings['key'] ) {
			return self::notice( __( 'Loom21 Buy button: add your publishable key in Settings → Loom21 Buy button.', 'loom21-buy-button' ) );
		}
		if ( '' === $product ) {
			return self::notice( __( 'Loom21 Buy button: choose a product (its slug from the product\'s Storefront tab in Loom21).', 'loom21-buy-button' ) );
		}

		$attrs = array(
			'key'     => $settings['key'],
			'product' => $product,
		);

		$label = self::given( $opts['label'] ?? null ) ? Loom21_BB_Settings::label( $opts['label'] ) : $settings['label'];
		if ( '' !== $label ) {
			$attrs['label'] = $label;
		}

		if ( self::given( $opts['quantity'] ?? null ) ) {
			$quantity = absint( $opts['quantity'] );
			if ( $quantity > 1 ) {
				$attrs['quantity'] = (string) min( $quantity, 999 );
			}
		}

		$show_price    = is_bool( $opts['show_price'] ?? null ) ? $opts['show_price'] : (bool) $settings['show_price'];
		$show_quantity = is_bool( $opts['show_quantity'] ?? null ) ? $opts['show_quantity'] : (bool) $settings['show_quantity'];
		if ( ! $show_price ) {
			$attrs['show-price'] = 'false';
		}
		if ( ! $show_quantity ) {
			$attrs['show-quantity'] = 'false';
		}

		$price_display = self::given( $opts['price_display'] ?? null )
			? Loom21_BB_Settings::choice( $opts['price_display'], array( 'both', 'fiat', 'sats' ), $settings['price_display'] )
			: $settings['price_display'];
		if ( 'both' !== $price_display ) {
			$attrs['price-display'] = $price_display;
		}

		$theme = self::given( $opts['theme'] ?? null )
			? Loom21_BB_Settings::choice( $opts['theme'], array( 'auto', 'light', 'dark' ), $settings['theme'] )
			: $settings['theme'];
		if ( 'auto' !== $theme ) {
			$attrs['theme'] = $theme;
		}

		$accent = self::given( $opts['accent'] ?? null ) && Loom21_BB_Settings::valid_accent( trim( (string) $opts['accent'] ) )
			? trim( (string) $opts['accent'] )
			: $settings['accent'];
		if ( '' !== $accent ) {
			$attrs['accent'] = $accent;
		}

		if ( self::given( $opts['locale'] ?? null ) ) {
			$locale = Loom21_BB_Settings::choice( $opts['locale'], array( 'en', 'bg' ), '' );
			if ( '' !== $locale ) {
				$attrs['locale'] = $locale;
			}
		}

		if ( '' !== $settings['api_base'] ) {
			$attrs['api-base'] = $settings['api_base'];
		}

		wp_enqueue_script( 'loom21-buy-button' );

		$html = '<loom21-buy-button';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return $html . '></loom21-buy-button>';
	}

	/**
	 * Shown to people who can edit posts, so a misconfigured button isn't silently missing; visitors see nothing.
	 *
	 * @param string $text The notice.
	 * @return string
	 */
	private static function notice( $text ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="loom21-bb-notice" style="padding:8px 12px;border:1px dashed #c00;color:#c00;font-size:14px;">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Whether a value was given (not null and not '').
	 *
	 * @param mixed $value The value.
	 * @return bool
	 */
	private static function given( $value ) {
		return null !== $value && '' !== trim( (string) $value );
	}

	/**
	 * A shortcode yes/no: yes, true, 1, on.
	 *
	 * @param mixed $value The value.
	 * @return bool
	 */
	private static function yes( $value ) {
		return in_array( strtolower( trim( (string) $value ) ), array( 'yes', 'true', '1', 'on' ), true );
	}

	/**
	 * A block's "settings / show / hide" choice: null for the settings.
	 *
	 * @param mixed $value '', 'show' or 'hide'.
	 * @return bool|null
	 */
	private static function tri( $value ) {
		if ( 'show' === $value ) {
			return true;
		}
		return 'hide' === $value ? false : null;
	}
}
