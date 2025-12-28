<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Api\Callbacks;

use Inc\Base\QC_Base_Controller;

class QC_Admin_Callbacks extends QC_Base_Controller
{

    public function adminDashboard()
    {
        return require_once("$this->plugin_path/templates/admin.php");
    }

    // Other template pages here...
    // settings page
    public function adminSettings()
    {
        return require_once("$this->plugin_path/templates/settings.php");
    }
    
    // authenticate page
    public function adminAuthenticate()
    {
        return require_once("$this->plugin_path/templates/authenticate.php");
    }
}






