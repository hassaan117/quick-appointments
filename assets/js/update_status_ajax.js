document.addEventListener("DOMContentLoaded", function () {
  jQuery(document).ready(function ($) {
    // Listen for change event on the status dropdown
    jQuery(".status-dropdown").on("change", function () {
      var status = jQuery(this).val();
      var appointmentId = jQuery(this).data("id");
      var nonce = qcUpdateStatus.nonce;

      jQuery.ajax({
        type: "POST",
        url: qcUpdateStatus.ajax_url,
        data: {
          action: "update_status",
          nonce: nonce,
          appointment_id: appointmentId,
          status: status,
        },
        success: function (response) {
          if (response.success) {
            alert("Status updated successfully!");
          } else {
            alert("Failed to update status.");
          }
        },
      });
    });
  });
});
