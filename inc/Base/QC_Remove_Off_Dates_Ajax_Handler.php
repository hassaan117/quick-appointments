<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

class QC_Remove_Off_Dates_Ajax_Handler {

    public function register(){
        // Add AJAX handler
        add_action('wp_ajax_qc_remove_off_dates', [$this, 'qc_remove_off_dates']);
        add_action('wp_ajax_nopriv_qc_remove_off_dates', [$this, 'qc_remove_off_dates']); // For non-logged-in users
    }

    function qc_remove_off_dates() {
        // Verify nonce for security
        if (!check_ajax_referer('qc_remove_off_dates_nonce', '_ajax_nonce', false)) {
            wp_send_json_error('Nonce verification failed');
            return;
        }

        // Retrieve data from the AJAX request
        $start_date = sanitize_text_field($_POST['startDate']);
        $end_date = sanitize_text_field($_POST['endDate']);
        $repeat_event = intval($_POST['repeatEvent']);

        if (empty($start_date) || empty($end_date)) {
            wp_send_json_error('Invalid date range');
            return;
        }

        // Clean up the date strings to remove the timezone part
        $start_date_clean = preg_replace('/\s\(.+\)$/', '', $start_date);
        $end_date_clean = preg_replace('/\s\(.+\)$/', '', $end_date);

        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_off_dates';

        try {
            // Convert cleaned dates to DateTime objects for easier manipulation
            $start_date_obj = new \DateTime($start_date_clean);
            $end_date_obj = new \DateTime($end_date_clean);

            if ($start_date_obj > $end_date_obj) {
                wp_send_json_error('Start date is after end date');
                return;
            }

            // Array to store the removed dates
            $removed_dates = [];

            // Delete each date in the range
            while ($start_date_obj <= $end_date_obj) {
                $date = $start_date_obj->format('Y-m-d');

                $wpdb->delete(
                    $table_name,
                    array(
                        'date' => $date,
                        'repeat_event' => $repeat_event
                    )
                );

                // Add the removed date to the array
                $removed_dates[] = $date;

                // Move to the next day
                $start_date_obj->modify('+1 day');
            }

            // Send success response with the removed dates
            wp_send_json_success(array(
                'removed_dates' => $removed_dates,
                'repeat_event' => $repeat_event
            ));

        } catch (Exception $e) {
            // Log error and return a JSON error response
            // error_log('Error removing off dates: ' . $e->getMessage());
            wp_send_json_error('Failed to remove dates');
        }
    }
}
