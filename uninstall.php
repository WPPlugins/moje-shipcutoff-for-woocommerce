<?php
/**
 * Clean uninstall for Moje ShipCutoff for WooCommerce.
 *
 * @package Moje_ShipCutoff
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'moje_sc_settings' );
