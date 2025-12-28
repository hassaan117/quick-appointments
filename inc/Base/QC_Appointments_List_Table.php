<?php

namespace Inc\Base;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class QC_Appointments_List_Table extends \WP_List_Table
{

    public function __construct()
    {
        parent::__construct([
            'singular' => __('Appointment', 'quick-appointments'),
            'plural'   => __('Appointments', 'quick-appointments'),
            'ajax'     => false,
        ]);

        // Process bulk actions if needed
        $this->process_bulk_action();

        // for single delete--
        // Add the nonce field for security
        add_action('admin_enqueue_scripts', function () {
            wp_localize_script('jquery', 'quickAppointments', [
                'nonce' => wp_create_nonce('qc_delete_appointment_')
            ]);
        });

        $this->process_single_action();
    }

    public function get_columns()
    {
        return [
            'cb'          => '<input type="checkbox" />', // Checkbox column
            // 'id'          => __('ID', 'quick-appointments'),
            'name'        => __('Name', 'quick-appointments'),
            'email'       => __('Email', 'quick-appointments'),
            'message'     => __('Message', 'quick-appointments'),
            'appointment_date' => __('Date', 'quick-appointments'),
            'appointment_time' => __('Time', 'quick-appointments'),
            'region' => __('Region', 'quick-appointments'),
            'status'      => __('Status', 'quick-appointments'),
            'action'      => __('Action', 'quick-appointments'),
        ];
    }

    public function get_sortable_columns()
    {
        return [
            'name'              => ['name', false],
            'email'             => ['email', false],
            'appointment_date'  => ['appointment_date', false],
            'appointment_time'  => ['appointment_time', false],
            'region'  => ['region', false],
            'status'            => ['status', false],
        ];
    }

    protected function get_primary_column_name()
    {
        return 'name';
    }

    public function prepare_items()
    {
        $this->process_bulk_action(); // Add this line to ensure bulk actions are processed

        $columns = $this->get_columns();
        $hidden = []; // No columns are hidden
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = [$columns, $hidden, $sortable];

        $per_page = $this->get_items_per_page('appointments_per_page', 10);
        $current_page = $this->get_pagenum();
        $total_items = $this->record_count();

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ]);

        $this->items = $this->get_appointments($per_page, $current_page);
    }

    public function get_appointments($per_page = 10, $page_number = 1)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';

        $sql = "SELECT id, name, email, message, appointment_date, appointment_time, region, status FROM $table_name";

        if (!empty($_REQUEST['orderby'])) {
            $sql .= ' ORDER BY ' . esc_sql($_REQUEST['orderby']);
            $sql .= !empty($_REQUEST['order']) ? ' ' . esc_sql($_REQUEST['order']) : ' ASC';
        }

        $sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", $per_page, ($page_number - 1) * $per_page);

        return $wpdb->get_results($sql, ARRAY_A);
    }

    public function record_count()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';
        $sql = "SELECT COUNT(*) FROM $table_name";
        return $wpdb->get_var($sql);
    }

    public function column_default($item, $column_name)
    {
        switch ($column_name) {
            case 'id':
            case 'name':
            case 'email':
            case 'message':
            case 'appointment_date':
                return $item[$column_name];
            case 'appointment_time':
                // Convert 24-hour time format to 12-hour format with AM/PM
                return date('g:i a', strtotime($item[$column_name]));
            case 'region':
            case 'status':
                return $item[$column_name];
            default:
                return print_r($item, true); // Show the whole array for troubleshooting purposes
        }
    }
// status update test
public function column_status($item)
{
    $statuses = ['pending', 'cancelled', 'completed'];
    $current_status = esc_attr($item['status']);

    $options = '';
    foreach ($statuses as $status) {
        $selected = ($status === $current_status) ? 'selected' : '';
        $options .= "<option value='$status' $selected>" . ucfirst($status) . "</option>";
    }

    $status_dropdown = "
        <select data-id='{$item['id']}' class='status-dropdown'>
            $options
        </select>
    ";

    return $status_dropdown;
}

// status update test
    public function column_cb($item)
    {
        return sprintf(
            '<input type="checkbox" name="appointment[]" value="%s" />',
            $item['id']
        );
    }

    public function no_items()
    {
        _e('No appointments available.', 'quick-appointments');
    }

    public function get_bulk_actions()
    {
        return [
            'delete' => __('Delete', 'quick-appointments'),
            // Add more bulk actions if needed
        ];
    }

    public function process_bulk_action()
    {
        if ('delete' === $this->current_action()) {
            if (isset($_POST['appointment'])) {
                $appointments_to_delete = $_POST['appointment'];
                $this->delete_appointments($appointments_to_delete);
            }
        }
        // Handle other bulk actions if needed
    }

    public function process_single_action()
    {
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $nonce = isset($_GET['_wpnonce']) ? $_GET['_wpnonce'] : '';

            // Verify the nonce
            if (!wp_verify_nonce($nonce, 'qc_delete_appointment_')) {
                wp_die(__('Nonce verification failed', 'quick-appointments'));
            }

            // Perform deletion
            $this->delete_appointments([$id]);
        }
    }

    private function delete_appointments($appointments_to_delete)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';
        foreach ($appointments_to_delete as $appointment_id) {
            $wpdb->delete($table_name, ['id' => $appointment_id], ['%d']);
        }
    }

    public function column_action($item)
    {
        $delete_url = wp_nonce_url(
            add_query_arg(
                [
                    'page' => 'qc_appointments',
                    'action' => 'delete',
                    'id' => $item['id']
                ],
                admin_url('admin.php')
            ),
            'qc_delete_appointment_'
        );
    
        // Output only the delete action
        return sprintf(
            '<a href="%s" class="delete" onclick="return confirm(\'%s\');">%s</a>',
            $delete_url, // Delete URL with nonce
            __('You are about to permanently delete this appointment. Cancel to stop, OK to delete.', 'quick-appointments'), // Confirmation message
            __('Delete', 'quick-appointments') // Delete text
        );
    }
    
    public function column_name($item)
    {
        return $item['name'];
    }
}
