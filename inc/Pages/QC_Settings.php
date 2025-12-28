<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Pages;

use Inc\Api\QC_Settings_Api;
use Inc\Base\QC_Base_Controller;
use Inc\Api\Callbacks\QC_Admin_Callbacks;

class QC_Settings extends QC_Base_Controller
{
    public $settings;
    public $callbacks;
    public $addnew_callbacks;
    public $subpages = [];

    public $custom_post_types = [];

    public function register(){

$this->settings = new QC_Settings_Api();
$this->callbacks = new QC_Admin_Callbacks();

$this->setSubPages();

$this->settings->addSubPages($this->subpages)->register();

}

// #Add functionality, so that when url change after  edit id url changer, or if some other menu item clicked
    public function setSubPages()
    {
        $this->subpages = [
            [
                'parent_slug' => 'qc_appointments',
                'page_title' => 'Settings',
                'menu_title' => 'Settings',
                'capability' => 'manage_options',
                'menu_slug' => 'qc_settings',
                'callback' => array($this->callbacks, 'adminSettings')
            ]
        ];
    }

}
