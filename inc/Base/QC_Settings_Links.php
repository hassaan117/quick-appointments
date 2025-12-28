<?php
/**
 * @package  QuickAppointments
 */
namespace Inc\Base;

use Inc\Base\BaseController;

class QC_Settings_Links extends QC_Base_Controller {

    public function register() {
        add_filter("plugin_action_links_$this->plugin", array($this, 'settings_links'));
    }

    public function settings_links($links) {
        $setting_link = '<a href="admin.php?page=qc_settings">Settings</a>';
        $meeting_link = '<a href="admin.php?page=qc_authenticate">Meeting_Link</a>';  
        array_push($links, $setting_link, $meeting_link);
        return $links;
    }
}
