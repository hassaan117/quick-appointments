document.addEventListener("DOMContentLoaded", function () {
  document
    .getElementById("qc-booking-form")
    .addEventListener("submit", function (event) {
      var qcDateValue = document.getElementById("qc-date").value;
      if (!qcDateValue) {
        alert("Please select a date.");
        event.preventDefault(); // Prevent the form from submitting
      }
    });
});
