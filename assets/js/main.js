// Removing alert message on interval selection
jQuery(document).ready(function ($) {
  // Ensure the DOM is fully loaded before attaching the click event
  jQuery(".qc-interval-option").on("click", function () {
    // Empty the content of the <span> with id "qc-alerts-message"
    if (
      jQuery("#qc-alerts-message").text() === "Please select Meeting duration."
    ) {
      // Empty the content of the <p> if it matches the specified text
      jQuery("#qc-alerts-message").empty();
      jQuery("#qc-alerts-main").css("display", "");
    }
  });
});
