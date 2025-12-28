<div class="wrap">
    <h1>Authenticate</h1>
    <?php settings_errors(); ?>
    
<?php

function qc_render_auth_admin_page() {
    if (isset($_POST['submit_keys'])) {
        // Save API keys
        update_option('google_client_id', sanitize_text_field($_POST['client_id']));
        update_option('google_client_secret', sanitize_text_field($_POST['client_secret']));
        echo '<div class="updated"><p>Keys updated successfully!</p></div>';
    }

    // Fetch saved values
    $client_id = get_option('google_client_id');
    $client_secret = get_option('google_client_secret');
    ?>
    <div class="qc_auth_form_main">
        <form method="post" class="auth_admin_form">

        <label for="client_id">Google Client ID:</label>
            <input type="text" name="client_id" id="client_id" value="<?php echo esc_attr($client_id); ?>" />

            <label for="client_secret">Google Client Secret:</label>
            <input type="text" name="client_secret" id="client_secret" value="<?php echo esc_attr($client_secret); ?>" />

            <input type="submit" name="submit_keys" value="Save API Keys" />

        </form>
    </div>
    <?php
}


qc_render_auth_admin_page();
?>
    <div class="qc_auth_redirect_url_main">
    <p>Click the link to add your Google Account:</p>
    <?php echo do_shortcode('[google_auth_button]'); ?>
    </div>
    
</div>





