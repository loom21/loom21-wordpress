<?php
/**
 * Settings → Loom21 Buy button: the key, its live check, and the buttons' defaults.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings page.
 */
final class Loom21_BB_Admin {

	const PAGE = 'loom21-buy-button';

	/**
	 * Hooks the page in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The menu entry under Settings.
	 */
	public static function menu() {
		add_options_page(
			__( 'Loom21 Buy button', 'loom21-buy-button' ),
			__( 'Loom21 Buy button', 'loom21-buy-button' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * The option and its fields.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			Loom21_BB_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Loom21_BB_Settings', 'sanitize' ),
				'default'           => Loom21_BB_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'connection', __( 'Your storefront', 'loom21-buy-button' ), array( __CLASS__, 'connection_intro' ), self::PAGE );
		add_settings_field( 'key', __( 'Publishable key', 'loom21-buy-button' ), array( __CLASS__, 'field_key' ), self::PAGE, 'connection', array( 'label_for' => 'loom21-bb-key' ) );

		add_settings_section( 'button', __( 'Every button, unless the button says otherwise', 'loom21-buy-button' ), '__return_false', self::PAGE );
		add_settings_field( 'label', __( 'Button text', 'loom21-buy-button' ), array( __CLASS__, 'field_label' ), self::PAGE, 'button', array( 'label_for' => 'loom21-bb-label' ) );
		add_settings_field( 'accent', __( 'Colour', 'loom21-buy-button' ), array( __CLASS__, 'field_accent' ), self::PAGE, 'button', array( 'label_for' => 'loom21-bb-accent' ) );
		add_settings_field( 'theme', __( 'Checkout theme', 'loom21-buy-button' ), array( __CLASS__, 'field_theme' ), self::PAGE, 'button', array( 'label_for' => 'loom21-bb-theme' ) );
		add_settings_field( 'price_display', __( 'Prices in', 'loom21-buy-button' ), array( __CLASS__, 'field_price_display' ), self::PAGE, 'button', array( 'label_for' => 'loom21-bb-price-display' ) );
		add_settings_field( 'show', __( 'Show', 'loom21-buy-button' ), array( __CLASS__, 'field_show' ), self::PAGE, 'button' );

		add_settings_section( 'advanced', __( 'Advanced', 'loom21-buy-button' ), '__return_false', self::PAGE );
		add_settings_field( 'api_base', __( 'Storefront API address', 'loom21-buy-button' ), array( __CLASS__, 'field_api_base' ), self::PAGE, 'advanced', array( 'label_for' => 'loom21-bb-api-base' ) );
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Loom21 Buy button', 'loom21-buy-button' ); ?></h1>
			<p>
				<?php esc_html_e( 'Sell a Loom21 product on any page or post. Buyers pay with Lightning, on-chain Bitcoin or a card; the order, the stock and the invoice are in Loom21.', 'loom21-buy-button' ); ?>
			</p>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
			<?php self::usage(); ?>
		</div>
		<?php
	}

	/**
	 * Where the key comes from, and whether it works from this site.
	 */
	public static function connection_intro() {
		echo '<p>' . esc_html__( 'In Loom21, open Online store → your storefront → Developer. Copy the publishable key, and add this site to Allowed websites:', 'loom21-buy-button' ) . ' <code>' . esc_html( Loom21_BB_Api::site_origin() ) . '</code></p>';
		self::status_box();
	}

	/**
	 * The live check of the key and this site's origin.
	 */
	private static function status_box() {
		$fresh = isset( $_GET['loom21_check'], $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'loom21_check' );
		$s     = Loom21_BB_Api::status( $fresh );
		if ( 'no_key' === $s['code'] ) {
			return;
		}

		$class = 'notice-error';
		if ( $s['ok'] && $s['checkoutAvailable'] ) {
			$class = 'notice-success';
			/* translators: %s: the storefront's name. */
			$text = sprintf( __( 'Connected to %s. Buttons on this site can take orders.', 'loom21-buy-button' ), $s['store'] );
		} elseif ( $s['ok'] ) {
			$class = 'notice-warning';
			/* translators: %s: the storefront's name. */
			$text = sprintf( __( 'Connected to %s, but it isn\'t taking orders now: the storefront is turned off, or the account is paused. Buttons show "Currently unavailable".', 'loom21-buy-button' ), $s['store'] );
		} elseif ( 'origin_not_allowed' === $s['code'] ) {
			/* translators: %s: this site's address, e.g. https://shop.example.com. */
			$text = sprintf( __( 'The key works, but this site isn\'t in the storefront\'s Allowed websites. Add %s in Loom21 (Online store → your storefront → Developer); until then buttons show "Checkout is not available on this site". The address must match exactly, https:// and www. included.', 'loom21-buy-button' ), $s['origin'] );
		} elseif ( 'invalid_key' === $s['code'] ) {
			$text = __( 'Loom21 doesn\'t accept this key: it may have been rolled or revoked, or the storefront deleted. Copy the current key from the Developer tab.', 'loom21-buy-button' );
		} elseif ( 'rate_limited' === $s['code'] ) {
			$text = __( 'Loom21 asked to slow down. Check again in a minute.', 'loom21-buy-button' );
		} elseif ( 'unreachable' === $s['code'] ) {
			/* translators: %s: the API's address. */
			$text = sprintf( __( 'Couldn\'t reach Loom21 at %s. Check again in a moment.', 'loom21-buy-button' ), Loom21_BB_Settings::api_base() );
		} else {
			/* translators: %s: an error code from the API. */
			$text = sprintf( __( 'Loom21 answered with an error: %s.', 'loom21-buy-button' ), $s['code'] );
		}

		$check = wp_nonce_url( add_query_arg( array( 'page' => self::PAGE, 'loom21_check' => 1 ), admin_url( 'options-general.php' ) ), 'loom21_check' );
		printf(
			'<div class="notice inline %1$s"><p>%2$s <a href="%3$s">%4$s</a></p></div>',
			esc_attr( $class ),
			esc_html( $text ),
			esc_url( $check ),
			esc_html__( 'Check again', 'loom21-buy-button' )
		);
	}

	/**
	 * The key field.
	 */
	public static function field_key() {
		$s = Loom21_BB_Settings::get();
		printf(
			'<input type="text" id="loom21-bb-key" name="%1$s[key]" value="%2$s" class="regular-text code" placeholder="l21_pk_live_…" autocomplete="off" spellcheck="false">',
			esc_attr( Loom21_BB_Settings::OPTION ),
			esc_attr( $s['key'] )
		);
		echo '<p class="description">' . esc_html__( 'A publishable key is safe in a web page: it can only read your published products and open checkouts. Never paste a secret API key (l21_sk_…) here.', 'loom21-buy-button' ) . '</p>';
	}

	/**
	 * The button text field.
	 */
	public static function field_label() {
		$s = Loom21_BB_Settings::get();
		printf(
			'<input type="text" id="loom21-bb-label" name="%1$s[label]" value="%2$s" class="regular-text" maxlength="40" placeholder="%3$s">',
			esc_attr( Loom21_BB_Settings::OPTION ),
			esc_attr( $s['label'] ),
			esc_attr__( 'Buy now', 'loom21-buy-button' )
		);
		echo '<p class="description">' . esc_html__( 'Empty: "Buy now", or "Купи" on a Bulgarian page.', 'loom21-buy-button' ) . '</p>';
	}

	/**
	 * The colour field.
	 */
	public static function field_accent() {
		$s = Loom21_BB_Settings::get();
		printf(
			'<input type="text" id="loom21-bb-accent" name="%1$s[accent]" value="%2$s" class="code" style="width:8em" maxlength="7" placeholder="#6d28d9" pattern="#([0-9a-fA-F]{3}){1,2}">',
			esc_attr( Loom21_BB_Settings::OPTION ),
			esc_attr( $s['accent'] )
		);
		echo '<p class="description">' . esc_html__( 'A hex colour for the button. Empty: Loom21 purple. The text on it is black or white, whichever reads better.', 'loom21-buy-button' ) . '</p>';
	}

	/**
	 * The theme field.
	 */
	public static function field_theme() {
		self::select(
			'theme',
			'loom21-bb-theme',
			array(
				'auto'  => __( 'Follow the visitor\'s light or dark mode', 'loom21-buy-button' ),
				'light' => __( 'Light', 'loom21-buy-button' ),
				'dark'  => __( 'Dark', 'loom21-buy-button' ),
			)
		);
	}

	/**
	 * The price display field.
	 */
	public static function field_price_display() {
		self::select(
			'price_display',
			'loom21-bb-price-display',
			array(
				'both' => __( 'Your currency and sats', 'loom21-buy-button' ),
				'fiat' => __( 'Your currency only', 'loom21-buy-button' ),
				'sats' => __( 'Sats only', 'loom21-buy-button' ),
			)
		);
		echo '<p class="description">' . esc_html__( 'A shop set to show only Bitcoin prices, or to hide them, overrides this.', 'loom21-buy-button' ) . '</p>';
	}

	/**
	 * The show checkboxes.
	 */
	public static function field_show() {
		$s   = Loom21_BB_Settings::get();
		$opt = Loom21_BB_Settings::OPTION;
		printf(
			'<label><input type="checkbox" name="%1$s[show_price]" value="1" %2$s> %3$s</label><br>',
			esc_attr( $opt ),
			checked( $s['show_price'], true, false ),
			esc_html__( 'The price under the button', 'loom21-buy-button' )
		);
		printf(
			'<label><input type="checkbox" name="%1$s[show_quantity]" value="1" %2$s> %3$s</label>',
			esc_attr( $opt ),
			checked( $s['show_quantity'], true, false ),
			esc_html__( 'A quantity choice in the checkout', 'loom21-buy-button' )
		);
	}

	/**
	 * The API address field.
	 */
	public static function field_api_base() {
		$s = Loom21_BB_Settings::get();
		printf(
			'<input type="url" id="loom21-bb-api-base" name="%1$s[api_base]" value="%2$s" class="regular-text code" placeholder="%3$s">',
			esc_attr( Loom21_BB_Settings::OPTION ),
			esc_attr( $s['api_base'] ),
			esc_attr( Loom21_BB_Settings::DEFAULT_API_BASE )
		);
		echo '<p class="description">' . esc_html__( 'Leave empty. Only for a Loom21 test or development server.', 'loom21-buy-button' ) . '</p>';
	}

	/**
	 * How to add a button.
	 */
	private static function usage() {
		?>
		<h2><?php esc_html_e( 'Adding a button', 'loom21-buy-button' ); ?></h2>
		<p><?php esc_html_e( 'First publish the product in Loom21: Products, tick it, then Publish to storefront.', 'loom21-buy-button' ); ?></p>
		<p><?php esc_html_e( 'In the block editor, add the "Loom21 Buy button" block and pick the product. Anywhere else, use the shortcode with the product\'s slug (its Storefront tab in Loom21):', 'loom21-buy-button' ); ?></p>
		<p><code>[loom21_buy_button product="raw-honey-500g"]</code></p>
		<p><?php esc_html_e( 'Optional: label, quantity, show_price="no", show_quantity="no", price_display (both, fiat, sats), theme (auto, light, dark), accent="#0b7a3e", locale (en, bg).', 'loom21-buy-button' ); ?></p>
		<?php
	}

	/**
	 * A select bound to one setting.
	 *
	 * @param string                $name    The setting.
	 * @param string                $id      The element id.
	 * @param array<string, string> $choices Value => label.
	 */
	private static function select( $name, $id, array $choices ) {
		$s = Loom21_BB_Settings::get();
		printf( '<select id="%1$s" name="%2$s[%3$s]">', esc_attr( $id ), esc_attr( Loom21_BB_Settings::OPTION ), esc_attr( $name ) );
		foreach ( $choices as $value => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $s[ $name ], $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}
}
