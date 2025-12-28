<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

class QC_Show_Off_Dates_Ajax_Handler {

    public function register(){
        // Add AJAX handler
        add_action('wp_ajax_qc_fetch_off_dates', [$this, 'qc_fetch_off_dates']);
        add_action('wp_ajax_nopriv_qc_fetch_off_dates', [$this, 'qc_fetch_off_dates']);
    }


    // Add this method to QC_Off_Dates_Ajax_Handler.php
    public function qc_fetch_off_dates() {
    // Verify nonce for security
    if (!check_ajax_referer('qc_show_off_dates_nonce', '_ajax_nonce', false)) {
        wp_send_json_error('Nonce verification failed');
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'qc_off_dates';

    try {
        // Fetch all stored dates
        $stored_dates = $wpdb->get_col("SELECT date FROM $table_name");

        // Send success response with dates
        wp_send_json_success($stored_dates);
    } catch (Exception $e) {
        // Log error and return a JSON error response
        // error_log('Error fetching off dates: ' . $e->getMessage());
        wp_send_json_error('Failed to fetch dates');
    }
}

}