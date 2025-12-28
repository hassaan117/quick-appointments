<?php
use Inc\Base\QC_Appointments_List_Table;

$appointments_table = new QC_Appointments_List_Table();
$appointments_table->prepare_items();
?>

<div class="wrap qc_admin">

    <div class="qc_admin_head">
        <div class="qc_heading">
            <h1 class="wp-heading-inline"><?php _e('All Appointments', 'quick-appointments'); ?></h1>
        </div>
        <div class="qc_submit_inline">
            <!-- Add buttons or other actions here if needed -->
        </div>
    </div>

    <div class="qc_form_div">
        <form method="post">
            <!-- Include a nonce field for security if needed -->
            <?php wp_nonce_field('qc_delete_appointment_nonce'); ?>
            <input type="hidden" name="page" value="qc_appointments">
            <?php
            // Display the appointments table
            $appointments_table->display();
            ?>
        </form>
    </div>

</div>
