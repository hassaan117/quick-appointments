<?php
/**
 * @package  QuickAppointments
 */

namespace Inc\Base;

class QC_Deactivate {

    public static function deactivate() {
        flush_rewrite_rules();
    }
}