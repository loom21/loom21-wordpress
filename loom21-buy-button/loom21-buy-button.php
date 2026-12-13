<?php
/**
 * Plugin Name:       Loom21 Buy Button
 * Plugin URI:        https://github.com/loom21/loom21-wordpress
 * Description:       Sell a Loom21 product on any page or post: a Buy button with Lightning, on-chain Bitcoin and card checkout. The order, the stock and the invoice are in Loom21.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Loom21
 * Author URI:        https://loom21.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       loom21-buy-button
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LOOM21_BB_VERSION', '1.0.0' );
// The Buy button release bundled in assets/ (https://github.com/loom21/loom21-buy-button/releases).
define( 'LOOM21_BB_SCRIPT_VERSION', '1.0.1' );
define( 'LOOM21_BB_FILE', __FILE__ );
define( 'LOOM21_BB_DIR', plugin_dir_path( __FILE__ ) );
define( 'LOOM21_BB_URL', plugin_dir_url( __FILE__ ) );

require_once LOOM21_BB_DIR . 'includes/class-loom21-bb-settings.php';
require_once LOOM21_BB_DIR . 'includes/class-loom21-bb-api.php';
require_once LOOM21_BB_DIR . 'includes/class-loom21-bb-render.php';
require_once LOOM21_BB_DIR . 'includes/class-loom21-bb-rest.php';
require_once LOOM21_BB_DIR . 'includes/class-loom21-bb-admin.php';

Loom21_BB_Render::init();
Loom21_BB_Rest::init();
Loom21_BB_Admin::init();

add_action(
	'init',
	static function () {
		wp_register_script(
			'loom21-buy-button',
			LOOM21_BB_URL . 'assets/buy-button.js',
			array(),
			LOOM21_BB_SCRIPT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		register_block_type(
			LOOM21_BB_DIR . 'blocks/buy-button',
			array( 'render_callback' => array( 'Loom21_BB_Render', 'render_block' ) )
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . Loom21_BB_Admin::PAGE ) ),
				esc_html__( 'Settings', 'loom21-buy-button' )
			)
		);
		return $links;
	}
);
