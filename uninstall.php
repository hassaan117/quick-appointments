<?php
/**
 * Trigger this file on Plugin uninstall
 *
 * @package  QuickAppointments
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

// Clear database stored data [do not drop, keep data]
// global $wpdb;
// $table_name = $wpdb->prefix . 'qc_appointments';
// $wpdb->query("DROP TABLE IF EXISTS $table_name");