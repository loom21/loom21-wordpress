<?php
/**
 * Removes the plugin's settings when it is deleted. Blocks and shortcodes in posts stay; they print nothing without it.
 *
 * @package Loom21BuyButton
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'loom21_buy_button' );
delete_transient( 'loom21_bb_status' );
