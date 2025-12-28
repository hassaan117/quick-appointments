<?php

/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

class QC_Update_Status_Ajax_Handler
{

    public function register()
    {
        // Add AJAX handler
        add_action('wp_ajax_update_status', [$this, 'qc_update_status']);
        add_action('wp_ajax_nopriv_update_status', [$this, 'qc_update_status']); // For non-logged-in users

    }

    function qc_update_status()
    {
            check_ajax_referer('qc_update_status_nonce', 'nonce');
        
            if (!current_user_can('manage_options')) {
                wp_send_json_error('Insufficient permissions');
            }
        
            $appointment_id = intval($_POST['appointment_id']);
            $status = sanitize_text_field($_POST['status']);
        
            global $wpdb;
            $table_name = $wpdb->prefix . 'qc_appointments';
        
            $updated = $wpdb->update(
                $table_name,
                ['status' => $status],
                ['id' => $appointment_id],
                ['%s'],
                ['%d']
            );
        
            if ($updated !== false) {
                wp_send_json_success();
            } else {
                wp_send_json_error('Failed to update status');
            }
        
    }

}
