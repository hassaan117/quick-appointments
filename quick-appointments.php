<?php
/**
 * @package  QuickAppointments
 */
/*
Plugin Name: Quick Appointments
Description: A quick and easy way to book appointments.
Version: 1.0.0
Author: Hashlogics
Author URI: http://hashlogics.com
License: GPLv2 or later
Text Domain: quick-appointments
*/

/**
 * If this file is called directly, abort!
 */
defined('ABSPATH') or die();

// Require once the Composer Autoload
if (file_exists(dirname(__FILE__) . '/vendor/autoload.php')) {
    require_once dirname(__FILE__) . '/vendor/autoload.php';
}

/**
 * The code that runs during plugin activation
 */
function activate_qc_plugin() {
    Inc\Base\QC_Activate::activate();
}
register_activation_hook(__FILE__, 'activate_qc_plugin');

/**
 * The code that runs during plugin deactivation
 */
function deactivate_qc_plugin() {
    Inc\Base\QC_Deactivate::deactivate();
}
register_deactivation_hook(__FILE__, 'deactivate_qc_plugin');

/**
 * Initialize all the core classes of the plugin
 */
if (class_exists('Inc\\Init')) {
    Inc\Init::registerServices();
}

include(plugin_dir_path(__FILE__) . 'inc/Components/appointment-form.php');


