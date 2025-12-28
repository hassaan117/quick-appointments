<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Pages;

use Inc\Api\QC_Settings_Api;
use Inc\Base\QC_Base_Controller;
use Inc\Api\Callbacks\QC_Admin_Callbacks;

class QC_Dashboard extends QC_Base_Controller
{
    public $pages = array();
    public $subpages = array();

    public $callbacks;
    public $dashboard_callbacks;
    public $settings;

    public function register()
    {
        $this->settings = new QC_Settings_Api();
        $this->callbacks = new QC_Admin_Callbacks();

        $this->setPages();

        $this->settings->addPages($this->pages)->withSubPages('Appointments')->register();

    }

    public function setPages()
    {
        $this->pages = [
            [
                'page_title' => 'Appointments',
                'menu_title' => 'Appointments',
                'capability' => 'manage_options',
                'menu_slug' => 'qc_appointments',
                'callback' => array($this->callbacks, 'adminDashboard'),
                'icon_url' => 'dashicons-calendar',
                'position' => 70
            ]
        ];
    }

}
