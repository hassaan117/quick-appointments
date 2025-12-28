document.addEventListener("DOMContentLoaded", function () {
  // Function to remove error messages when user starts typing
  function clearErrorMessage(inputElement) {
    inputElement.on("input", function () {
      jQuery(this).next(".error-message").remove();
    });
  }
  // Function to show the alert message
  function showAlerts(message) {
    jQuery("#qc-alerts-message").text(message);
    jQuery("#qc-alerts-main").css("display", "flex");
  }

  // Attach clearErrorMessage to name and email fields
  clearErrorMessage(jQuery("#qc-name"));
  clearErrorMessage(jQuery("#qc-email"));

  // Form submission handling
  jQuery("#qc-booking-form").on("submit", function (event) {
    event.preventDefault();

    // Remove any previous error messages
    jQuery(".error-message").remove();

    // Prepare form data
    var formData = jQuery(this).serialize();

    // Send AJAX request
    jQuery.ajax({
      url: qcAjaxFormObj.ajax_url,
      type: "POST",
      dataType: "json",
      data: {
        action: "qc_handle_form_submission",
        form_data: formData,
        nonce: qcAjaxFormObj.nonce,
      },
      success: function (response) {
        if (response.success) {
          // Handle success, e.g., display a success message or redirect
          // alert(response.data);
          showAlerts(response.data); // Show success message

          // empty input fields after form submition here,
          //  also empty time slot, so that same time slot cant be booked twice
          jQuery("#qc-name, #qc-email, #qc-message").val("");

          // disable the selected timeslot after form SubmitEvent, for ajax
          var selectedButton = document.querySelector(
            ".qc-time-slot-option.selected"
          );

          if (selectedButton) {
            selectedButton.disabled = true;
          }
        } else {
          // Handle errors
          var errorField = response.data.field;
          var errorMessage = response.data.message;

          if (errorField) {
            var fieldElement = jQuery("#" + errorField);
            fieldElement.after(
              '<div class="error-message" style="color: red;">' +
                errorMessage +
                "</div>"
            );
          } else {
            // General error message (not field-specific)
            // alert(errorMessage);
            showAlerts(errorMessage); // Show success message
          }
        }
      },
      error: function () {
        alert("An error occurred. Please try again.");
      },
    });
  });
});
