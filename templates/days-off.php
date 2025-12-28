<?php
global $wpdb;
$table_name = $wpdb->prefix . 'qc_off_days';

// Handle form submission
$response = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_disable_days') {
    // Check nonce for security
    if (!isset($_POST['my_custom_action_nonce_field']) || !wp_verify_nonce($_POST['my_custom_action_nonce_field'], 'my_custom_action_nonce')) {
        $response = ['error' => 'Nonce verification failed'];
    } else {
        // Sanitize and process input data
        $disable_days = isset($_POST['disable_days']) ? array_map('intval', $_POST['disable_days']) : [];

        // Clear existing settings
        $wpdb->query("TRUNCATE TABLE $table_name");

        // Insert new settings
        foreach ($disable_days as $day) {
            $wpdb->insert($table_name, ['day' => $day]);
        }

        // Set response based on success
        if ($wpdb->last_error) {
            $response = ['error' => 'Database operation failed'];
        } else {
            $response = ['success' => 'Settings saved successfully'];
        }
    }
}
?>

<div class="wrap">
    <?php
    // Display response messages
    if ($response) {
        if (isset($response['error'])) {
            echo '<div class="notice notice-error"><p>' . esc_html($response['error']) . '</p></div>';
        }
        if (isset($response['success'])) {
            echo '<div class="notice notice-success"><p>' . esc_html($response['success']) . '</p></div>';
        }
    }
    ?>

    <h1><?php _e('Disable Days Settings', 'your-textdomain'); ?></h1>

    <form method="post" action="">
        <?php wp_nonce_field('my_custom_action_nonce', 'my_custom_action_nonce_field'); ?>

        <div class="day-toggle-list">
            <?php
            $days = [
                0 => 'Monday',
                1 => 'Tuesday',
                2 => 'Wednesday',
                3 => 'Thursday',
                4 => 'Friday',
                5 => 'Saturday',
                6 => 'Sunday'
            ];

            // Retrieve existing settings
            $disabled_days = $wpdb->get_col("SELECT day FROM $table_name");

            foreach ($days as $value => $label) {
                $checked = in_array($value, $disabled_days) ? 'checked' : '';
                echo '<div class="day-toggle">';
                echo '<label>';
                echo '<input type="checkbox" name="disable_days[]" value="' . esc_attr($value) . '" ' . $checked . '> ' . esc_html($label);
                echo '</label>';
                echo '</div>';
            }
            ?>
        </div>

        <input type="submit" value="Save Settings" class="button button-primary">
        <input type="hidden" name="action" value="save_disable_days">
    </form>
</div>
