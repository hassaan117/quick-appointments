<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

class QC_Activate {

    public static function activate() {
        self::qc_create_appointments_table();
        self::qc_create_off_dates_table();
        self::create_qc_off_days_table();

        flush_rewrite_rules();
    }


    public static function qc_create_appointments_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';
        $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        message text NOT NULL,
        appointment_date date NOT NULL,
        appointment_time time NOT NULL,
        time_slot_duration enum('30min', '15min') NOT NULL,
        region varchar(255) NOT NULL,
        status enum('pending', 'cancelled', 'completed') DEFAULT 'pending' NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

// table for holidays/pff dates, dbDelta($sql) handling everything including, create table if not exists
    public static function qc_create_off_dates_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_off_dates';
        $charset_collate = $wpdb->get_charset_collate();
    
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            date date NOT NULL,
            repeat_event tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id)
        ) $charset_collate;";
    
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    // table for off days
    public static function create_qc_off_days_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_off_days';
    
        $charset_collate = $wpdb->get_charset_collate();
    
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            day tinyint(2) NOT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";
    
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }

}