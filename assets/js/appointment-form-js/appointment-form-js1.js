// Function to convert 12-hour format to 24-hour format with seconds
function convertTo24HourFormat(time12hr) {
  // Regular expression to match 12-hour format with optional AM/PM
  const regex = /^(\d{1,2}):(\d{2})(?:\s*(AM|PM))?$/i;
  const match = time12hr.match(regex);

  if (match) {
    let hours = parseInt(match[1], 10);
    const minutes = match[2];
    const period = match[3] ? match[3].toUpperCase() : "";

    // Convert to 24-hour format
    if (period === "PM" && hours !== 12) {
      hours += 12;
    } else if (period === "AM" && hours === 12) {
      hours = 0;
    }

    // Format hours and minutes to be two digits
    const hours24 = hours.toString().padStart(2, "0");
    const minutes24 = minutes.padStart(2, "0");

    // Always include seconds
    return `${hours24}:${minutes24}:00`;
  }

  // Return the time in case it does not match the 12-hour format
  return `${time12hr}:00`;
}

document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("qc-booking-form");
  const formDataInput = document.getElementById("qc-form-data");

  form.addEventListener("submit", function (event) {
    event.preventDefault(); // Prevent the default form submission

    // Gather form data
    const formData = new FormData(form);

    // Extract relevant fields
    const appointmentDate = formData.get("qc-date");
    let appointmentTime = formData.get("qc-time-slot"); // Convert appointment time to 24-hour format
    appointmentTime = convertTo24HourFormat(appointmentTime);
    const timeSlotDuration = formData.get("qc-interval");

    // bookmark8.....change on region select new
    const regionVal = formData.get("qc-region");

    // Retrieve existing data from the hidden input field
    let existingData = formDataInput.value
      ? JSON.parse(formDataInput.value)
      : [];

    // Add the current form submission data to the array
    existingData.push({
      appointment_date: appointmentDate,
      appointment_time: appointmentTime,
      time_slot_duration: timeSlotDuration,

      // bookmark8.....change on region select new
      region: regionVal,
    });

    // Remove duplicates (optional, if you want to avoid repeated entries)
    existingData = existingData.filter(
      (value, index, self) =>
        index ===
        self.findIndex(
          (t) =>
            t.appointment_date === value.appointment_date &&
            t.appointment_time === value.appointment_time &&
            t.time_slot_duration === value.time_slot_duration &&
            // bookmark8.....change on region select new
            t.region === value.region
        )
    );

    // Convert the updated array to a JSON string
    const jsonString = JSON.stringify(existingData);

    // Set the value of the hidden input field
    formDataInput.value = jsonString;
  });
});
