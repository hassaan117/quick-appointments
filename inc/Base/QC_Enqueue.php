<?php

/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

use Inc\Base\QC_Base_Controller;


class QC_Enqueue extends QC_Base_Controller
{

    public function register()
    {
        add_action( 'admin_enqueue_scripts', [$this, 'enqueue_admin'] );
        add_action('wp_enqueue_scripts', [$this, 'enqueue_front_end']);
    }

    function enqueue_admin()
    {
        // Enqueue js-year-calendar library
        wp_enqueue_style('js-year-calendar-style', 'https://unpkg.com/js-year-calendar@latest/dist/js-year-calendar.min.css');
        wp_enqueue_script('js-year-calendar-script', 'https://unpkg.com/js-year-calendar@latest/dist/js-year-calendar.min.js');

        // admin_styles
        wp_enqueue_style('admin_style', $this->plugin_url . 'assets/css/admin_style.css');
        wp_enqueue_script('admin_script', $this->plugin_url . 'assets/js/admin_scripts.js');

        // Other admin scripts and styles
        wp_enqueue_script('jquery');

        // Save off dates
        wp_enqueue_script('qc-off-dates', $this->plugin_url . 'assets/js/qc_off_dates_ajax.js', ['jquery'], null, true);
        wp_localize_script('qc-off-dates', 'qcAjaxOffDatesObj', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce_save' => wp_create_nonce('qc_off_dates_nonce'),
            'nonce_remove' => wp_create_nonce('qc_remove_off_dates_nonce'),
            'nonce_update_repeat_event' => wp_create_nonce('qc_off_dates_repeat_event_nonce'),

        ]);

        // fetch display off dates
        wp_enqueue_script('qc-show-off-dates-ajax', $this->plugin_url . 'assets/js/qc_show_off_dates_ajax.js', ['jquery'], null, true);
        wp_localize_script('qc-show-off-dates-ajax', 'qcAjaxShowOffDatesObj', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce_show'    => wp_create_nonce('qc_show_off_dates_nonce'),
        'nonce_repeating'    => wp_create_nonce('qc_show_repeating_off_dates_nonce'),
]);

// update Status handling ajax
    wp_enqueue_script('qc-update-status', $this->plugin_url . 'assets/js/update_status_ajax.js', ['jquery'], null, true);
    wp_localize_script('qc-update-status', 'qcUpdateStatus', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('qc_update_status_nonce'),
    ]);

    }

    function enqueue_front_end()
    {
        // Enqueue Moment.js
        wp_enqueue_script('moment-js', 'https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.30.1/moment.min.js', array(), null, true);
        
        // Enqueue Moment Timezone
        wp_enqueue_script('moment-timezone-js', 'https://momentjs.com/downloads/moment-timezone-with-data.js', array(), null, true);


        // Enqueue Flatpickr  [*test]
        wp_enqueue_style('flatpickr-style', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css');
        wp_enqueue_script('flatpickr-script', 'https://cdn.jsdelivr.net/npm/flatpickr', array('jquery'), null, true);
        // Enqueue Flatpickr [*test]


        // Localize script to include the AJAX URL QC FORM AJAX
        wp_enqueue_script('qc-form-ajax', $this->plugin_url . 'assets/js/qc_form_submit_ajax.js', ['jquery'], null, true);
        wp_localize_script('qc-form-ajax', 'qcAjaxFormObj', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('qc_form_nonce')
        ]);

        // main style and scripts
        wp_enqueue_style('mainstyle', $this->plugin_url . 'assets/css/style.css');
        wp_enqueue_script('mainscript', $this->plugin_url . 'assets/js/main.js');

        wp_enqueue_script('jquery');

        // other js files (appointment-form.php):
        wp_enqueue_script('appointment-form-js1', $this->plugin_url . 'assets/js/appointment-form-js/appointment-form-js1.js');
        wp_enqueue_script('appointment-form-js2', $this->plugin_url . 'assets/js/appointment-form-js/appointment-form-js2.js');
        // wp_enqueue_script('appointment-form-js3', $this->plugin_url . 'assets/js/appointment-form-js/appointment-form-js3.js');
    }
}


