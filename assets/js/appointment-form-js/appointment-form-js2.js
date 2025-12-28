document.addEventListener("DOMContentLoaded", function () {
  // Function to convert 12-hour format to 24-hour format
  function convertTo24HourFormat(time12hr) {
    const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
    const match = time12hr.match(regex);

    if (match) {
      let hours = parseInt(match[1], 10);
      const minutes = match[2];
      const period = match[3].toUpperCase();

      if (period === "PM" && hours !== 12) {
        hours += 12;
      } else if (period === "AM" && hours === 12) {
        hours = 0;
      }

      const hours24 = hours.toString().padStart(2, "0");
      return `${hours24}:${minutes}`;
    }

    return time12hr; // Return original value if not in expected format
  }

  // Flatpicker-calender test
  flatpickr("#qc-calendar", {
    inline: true, // Display the calendar inline without an input field
    altInput: true,
    locale: {
      firstDayOfWeek: 1, // start week on Monday [#test]
    },
    altFormat: "F j, Y",
    dateFormat: "Y-m-d", // The format saved to the input
    minDate: "today", // Disable past dates

    onChange: function (selectedDates, dateStr, instance) {
      document.getElementById("qc-date").value = dateStr;
      document.querySelector(".qc-selected-date").innerHTML =
        " <strong>" +
        instance.formatDate(selectedDates[0], "D") +
        "</strong> " +
        instance.formatDate(selectedDates[0], "d");

      // Dont change above--------------------------------------------------

      // Get all buttons with the class 'qc-time-slot-option'
      const timeSlotButtons = document.querySelectorAll(".qc-time-slot-option");

      var timeSlotContainer = jQuery("#qc-time-slot-options");

      // Get and parse the Current Submitted appointments data
      var currentAppointmentsDataInput =
        document.getElementById("qc-form-data");
      var currentAppointmentsData = currentAppointmentsDataInput.value
        ? JSON.parse(currentAppointmentsDataInput.value)
        : [];

      // Get and parse the existing appointments data
      var appointmentsDataInput = document.getElementById(
        "qc-appointments-data"
      );
      var appointmentsData = appointmentsDataInput.value
        ? JSON.parse(appointmentsDataInput.value)
        : [];

      // Check if there is data in currentAppointmentsData and append it to appointmentsData
      if (currentAppointmentsData.length > 0) {
        // Merge the current appointments data into the existing appointments data
        appointmentsData = appointmentsData.concat(currentAppointmentsData);

        // Remove duplicates if needed
        appointmentsData = appointmentsData.filter(
          (value, index, self) =>
            index ===
            self.findIndex(
              (t) =>
                t.appointment_date === value.appointment_date &&
                t.appointment_time === value.appointment_time &&
                t.time_slot_duration === value.time_slot_duration
            )
        );
      }

      // Now appointmentsData contains the updated data

      // Track which times need to be disabled
      const disabledTimes15min = new Set();
      const disabledTimes30min = new Set();
      const disabledTimes = new Set();

      const timeSlotsDuration = [];

      // Loop through appointments to collect times to disable
      appointmentsData.forEach((appointment) => {
        if (appointment.appointment_date === dateStr) {
          if (appointment.time_slot_duration === "30min") {
            // Extract hours and minutes from appointment_time
            const appointmentTime24hr = appointment.appointment_time
              .split(":")
              .slice(0, 2)
              .join(":");
            disabledTimes30min.add(appointmentTime24hr);
          } else if (appointment.time_slot_duration === "15min") {
            const appointmentTime24hr = appointment.appointment_time
              .split(":")
              .slice(0, 2)
              .join(":");
            disabledTimes15min.add(appointmentTime24hr);
          }

          // Extract hours and minutes from appointment_time
          const appointmentTime24hr = appointment.appointment_time
            .split(":")
            .slice(0, 2)
            .join(":");
          disabledTimes.add(appointmentTime24hr);

          timeSlotsDuration.push(appointment.time_slot_duration);
        }
      });

      // Create a new set to hold both original and 15-min added times
      const disabledTimes30min2 = new Set(disabledTimes30min);

      // Add 15 minutes to each time in `disabledTimes` and add it to `disabledTimes2`
      disabledTimes30min.forEach((time) => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(":").map(Number);

        // Add 15 minutes
        minutes += 15;

        // Handle minute overflow (e.g., 60 minutes -> 1 hour)
        if (minutes >= 60) {
          minutes -= 60; // Reduce minutes by 60
          hours += 1; // Increase hour by 1
        }

        // Handle hour overflow (e.g., 24 hours -> 00 hours)
        if (hours >= 24) {
          hours = 0;
        }

        // Format hours and minutes back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, "0")}:${minutes
          .toString()
          .padStart(2, "0")}`;

        // Add the updated time to `disabledTimes2`
        disabledTimes30min2.add(updatedTime);
      });
      // Example set of times in `disabledTimes15min`

      // Create a new set to store the modified times
      const disabledTimes15min2 = new Set();

      // Loop through each time in `disabledTimes15min`
      disabledTimes15min.forEach((time) => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(":").map(Number);

        // Check if minutes are either 15 or 45
        if (minutes === 15 || minutes === 45) {
          // Subtract 15 minutes
          minutes -= 15;
        }

        // Format the updated time back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, "0")}:${minutes
          .toString()
          .padStart(2, "0")}`;

        // Add the modified time to `disabledTimes15min2`
        disabledTimes15min2.add(updatedTime);
      });

      var interval = jQuery("#qc-interval").val();
      // console.log(interval);

      if (timeSlotsDuration.length != 0) {
        if (interval === "15min") {
          timeSlotsDuration.forEach((timeSlotsDurationSingle) => {
            // timeSlotContainer.empty();
            if (timeSlotsDurationSingle === "15min") {
              // console.log(timeSlotsDurationSingle);
              timeSlotButtons.forEach(function (button) {
                const dataValue = button.getAttribute("data-value");
                const dataValue24hr = convertTo24HourFormat(dataValue);

                if (disabledTimes15min.has(dataValue24hr)) {
                  button.setAttribute("disabled", "true");
                } else {
                  if (!disabledTimes30min2.has(dataValue24hr)) {
                    button.removeAttribute("disabled");
                  } else {
                    button.setAttribute("disabled", "true");
                  }
                }
              });
            } else if (timeSlotsDurationSingle === "30min") {
              timeSlotButtons.forEach(function (button) {
                const dataValue = button.getAttribute("data-value");
                const dataValue24hr = convertTo24HourFormat(dataValue);
                // const slot24hr = convertTo24HourFormat(slot);

                if (disabledTimes30min2.has(dataValue24hr)) {
                  button.setAttribute("disabled", "true");
                } else {
                  if (!disabledTimes15min.has(dataValue24hr)) {
                    button.removeAttribute("disabled");
                  } else {
                    button.setAttribute("disabled", "true");
                  }
                }
              });
            }
          });
        } else {
          timeSlotsDuration.forEach((timeSlotsDurationSingle) => {
            if (timeSlotsDurationSingle === "15min") {
              timeSlotButtons.forEach(function (button) {
                const dataValue = button.getAttribute("data-value");
                const dataValue24hr = convertTo24HourFormat(dataValue);
                if (disabledTimes15min2.has(dataValue24hr)) {
                  button.setAttribute("disabled", "true");
                } else {
                  if (!disabledTimes30min.has(dataValue24hr)) {
                    button.removeAttribute("disabled");
                  } else {
                    button.setAttribute("disabled", "true");
                  }
                }
              });
            } else if (timeSlotsDurationSingle === "30min") {
              timeSlotButtons.forEach(function (button) {
                const dataValue = button.getAttribute("data-value");
                const dataValue24hr = convertTo24HourFormat(dataValue);
                if (disabledTimes30min.has(dataValue24hr)) {
                  button.setAttribute("disabled", "true");
                } else {
                  if (!disabledTimes15min2.has(dataValue24hr)) {
                    button.removeAttribute("disabled");
                  } else {
                    button.setAttribute("disabled", "true");
                  }
                }
              });
            }
          });
        }
      } else {
        // timeSlotContainer.empty();
        timeSlotButtons.forEach(function (button) {
          const dataValue = button.getAttribute("data-value");
          const dataValue24hr = convertTo24HourFormat(dataValue);
          button.removeAttribute("disabled");
        });
      }

      // Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone
      // bookmark1------------

      const offDaysString = document
        .getElementById("qc-days-off-data")
        .value.trim(); // Get the value and trim any extra whitespace

      // Check if offDaysString is empty, if so set userOffDays to an empty array
      const userOffDays = offDaysString
        ? offDaysString.split(",").map(Number)
        : [];

      // console.log("userOffDays userOffDays:", userOffDays);

      // Function to map the off days from user format (0=Monday, 6=Sunday) to Moment.js format (0=Sunday, 6=Saturday)
      const mappedOffDays = userOffDays.map((day) => {
        return (day + 1) % 7; // Shift by one, so 5 becomes 6 (Saturday), and 6 becomes 0 (Sunday)
      });

      // console.log("Mapped Off Days:", mappedOffDays);

      // Off dates Functionality
      const adminOffDatesVal = document
        .getElementById("qc-off-dates")
        .value.trim();

      // Split the string by commas to separate each date-value pair
      const adminOffDatesArr = adminOffDatesVal
        ? adminOffDatesVal.split(",").map((pair) => pair.split(":")[0])
        : [];

      function generateTimeSlots(startTime, endTime, durationMinutes) {
        const slots = [];
        let currentTime = startTime.clone(); // Clone to avoid modifying original startTime
        const end = endTime.clone(); // Clone to avoid modifying original endTime
        const timeSlotDuration = moment.duration(durationMinutes, "minutes");

        while (currentTime.isBefore(end)) {
          const slotStart = currentTime.clone().format("YYYY-MM-DD");
          const slotEnd = currentTime.clone().format("HH:mm:ss");

          const dayOfWeek = moment(slotStart).day(); // 0 = Sunday, 6 = Saturday

          // Check if the current dayOfWeek is in the mappedOffDays array, add condition for dates off as well in if()
          if (
            (mappedOffDays.length > 0 && mappedOffDays.includes(dayOfWeek)) ||
            adminOffDatesArr.includes(slotStart)
          ) {
            // Add the current time slot
            slots.push({
              appointment_date: slotStart,
              appointment_time: slotEnd,
              time_slot_duration: `${durationMinutes}min`,
              region: "Asia/Karachi - +05:00",
              day_of_week: dayOfWeek, // Add the day of the week
            });
            // console.log('slotStart:', slotStart);
          }

          currentTime.add(timeSlotDuration); // Move to the next slot
        }

        return slots;
      }

      // Extract values from the hidden inputs
      const selectedDate = document.getElementById("qc-date").value;
      const userTimezone = document
        .getElementById("qc-region")
        .value.split(" ")[0]; // User timezone
      const karachiTimezone = "Asia/Karachi";

      // Convert the selected date to the start and end times (12:00 AM to 11:59 PM) in the user's timezone
      const userStartOfDay = moment
        .tz(selectedDate, userTimezone)
        .startOf("day");
      const userEndOfDay = moment.tz(selectedDate, userTimezone).endOf("day");

      // Convert those times to Asia/Karachi
      const karachiStartOfDay = userStartOfDay.clone().tz(karachiTimezone);
      const karachiEndOfDay = userEndOfDay.clone().tz(karachiTimezone);

      // Generate time slots for 30-minute intervals
      const thirtyMinuteSlots = generateTimeSlots(
        karachiStartOfDay,
        karachiEndOfDay,
        30
      );
      // console.log("30-Minute Slots:", thirtyMinuteSlots);

      // Generate time slots for 15-minute intervals
      const fifteenMinuteSlots = generateTimeSlots(
        karachiStartOfDay,
        karachiEndOfDay,
        15
      );
      // console.log("15-Minute Slots:", fifteenMinuteSlots);

      // ---------------Test inner1, convert Back to Users timezone for diabling-------------------------
      // Convert the generated slots back to the user's timezone
      function convertSlotsToUserTimezone(
        slots,
        userTimezone,
        karachiTimezone
      ) {
        return slots.map((slot) => {
          // Combine date and time
          const karachiDateTime = moment.tz(
            `${slot.appointment_date} ${slot.appointment_time}`,
            "YYYY-MM-DD HH:mm:ss",
            karachiTimezone
          );

          // Convert to user's timezone
          const userDateTime = karachiDateTime.clone().tz(userTimezone);

          // Split back into date and time for the user
          return {
            appointment_date: userDateTime.format("YYYY-MM-DD"),
            appointment_time: userDateTime.format("HH:mm:ss"),
            time_slot_duration: slot.time_slot_duration,
            region: userTimezone,
            day_of_week: userDateTime.day(), // Get the day of the week for the user's timezone
          };
        });
      }

      const thirtyMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(
        thirtyMinuteSlots,
        userTimezone,
        karachiTimezone
      );

      const fifteenMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(
        fifteenMinuteSlots,
        userTimezone,
        karachiTimezone
      );
      // ---------------/Test inner1, convert Back to Users timezone for diabling-------------------------

      // --------------Test inner2, Disabling Slots----------------------------------------------------------------
      // Helper function to format time to HH:mm
      function formatTime(timeString) {
        return moment(timeString, "HH:mm:ss").format("HH:mm");
      }

      // Extract appointment times from slots
      function extractAppointmentTimes(slots) {
        const timesSet = new Set();
        slots.forEach((slot) => {
          const formattedTime = formatTime(slot.appointment_time);
          timesSet.add(formattedTime);
        });
        return timesSet;
      }

      // Extract appointment times
      const disabledoffTimes30min = extractAppointmentTimes(
        thirtyMinuteSlotsInUserTimezone
      );
      const disabledoffTimes15min = extractAppointmentTimes(
        fifteenMinuteSlotsInUserTimezone
      );

      // Output the results
      // console.log("disabledoffTimes30min Set:", disabledoffTimes30min);
      // console.log("disabledoffTimes15min Set:", disabledoffTimes15min);

      // ----------------------test, putting sets values in 2 hidden fields----------------------------
      // Assuming you have hidden input fields with IDs 'disabledoff-times-30min' and 'disabledoff-times-15min'

      // Convert the Sets to comma-separated strings
      const disabledoffTimes30minString = Array.from(
        disabledoffTimes30min
      ).join(",");
      const disabledoffTimes15minString = Array.from(
        disabledoffTimes15min
      ).join(",");

      // Get the hidden input elements
      const hiddenInput30min = document.getElementById(
        "disabledoff-times-30min"
      );
      const hiddenInput15min = document.getElementById(
        "disabledoff-times-15min"
      );

      // Set the values of the hidden inputs
      if (hiddenInput30min) {
        hiddenInput30min.value = disabledoffTimes30minString;
      }
      if (hiddenInput15min) {
        hiddenInput15min.value = disabledoffTimes15minString;
      }

      // ----------------------/test, putting sets values in 2 hidden fields----------------------------

      if (interval === "15min") {
        timeSlotButtons.forEach(function (button) {
          const dataValue = button.getAttribute("data-value");
          const dataValue24hr = convertTo24HourFormat(dataValue);

          // console.log(dataValue24hr);

          // console.log(button);

          if (disabledoffTimes15min.has(dataValue24hr)) {
            button.setAttribute("disabled", "true");
          }
        });
      } else {
        timeSlotButtons.forEach(function (button) {
          const dataValue = button.getAttribute("data-value");
          const dataValue24hr = convertTo24HourFormat(dataValue);

          // button.setAttribute('disabled', 'true');

          if (disabledoffTimes30min.has(dataValue24hr)) {
            button.setAttribute("disabled", "true");
          }
        });
      }

      // Test inner2, Disabling Slots

      // Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone---

      // Empty alert message
      // jQuery("#qc-alerts-message").empty();
      if (
        jQuery("#qc-alerts-message").text() === "Please select a meeting date."
      ) {
        // Empty the content of the <span> if it matches the specified text
        jQuery("#qc-alerts-message").empty();
        jQuery("#qc-alerts-main").css("display", "");
      }
    },
    // disable: [
    //     disableRepeatingDates,
    //     ...nonRepeatingDates,
    //     disableDays,
    // ],
  });

  // Function to format date as "13 <strong>Tue</strong>"
  function formatDate(date) {
    const day = new Intl.DateTimeFormat("en-US", {
      day: "2-digit",
    }).format(date);
    const weekday = new Intl.DateTimeFormat("en-US", {
      weekday: "short",
    }).format(date);
    return " <strong>" + weekday + " </strong>" + day; // Use <strong> for bold text
  }

  // Set the default date to today
  function setDefaultDate() {
    const today = new Date();
    const formattedDate = formatDate(today);
    // document.querySelector('.qc-selected-date').innerText = formattedDate;
    document.querySelector(".qc-selected-date").innerHTML = formattedDate;
  }

  // Set the default date on page load
  setDefaultDate();
  // Handle interval selection
  jQuery(".qc-interval-option").on("click", function () {
    jQuery(".qc-interval-option").removeClass("selected");
    jQuery(this).addClass("selected");
    jQuery("#qc-interval").val(jQuery(this).data("value")).trigger("change");
  });

  // Test Off dates/Day to #qc-interval change First [moved down so escape timeSlotContainer.empty();]

  // Update time slots based on selected interval
  jQuery("#qc-interval")
    .on("change", function () {
      var interval = jQuery(this).val();
      var timeSlotContainer = jQuery("#qc-time-slot-options");
      // Clear previous options
      timeSlotContainer.empty();
      var slots = [];
      var startTime = 0; // Start time for slots (e.g., 9 AM)
      var endTime = 24; // End time for slots (e.g., 6 PM)
      var slotDuration = interval === "15min" ? 15 : 30;
      var currentTime = startTime * 60; // Convert start time to minutes

      while (currentTime + slotDuration <= endTime * 60) {
        var startHour = Math.floor(currentTime / 60);
        var startMinute = currentTime % 60;

        // Convert to 12-hour format and add AM/PM
        var period = startHour >= 12 ? "pm" : "am";
        startHour = startHour % 12 || 12; // Convert 0 hour to 12 for midnight/noon

        var startFormatted =
          startHour +
          ":" +
          (startMinute < 10 ? "0" : "") +
          startMinute +
          period;

        slots.push(startFormatted);

        // Move to the next slot
        currentTime += slotDuration;
      }

      // bookmark8................
      const currentSelectedDate = document.getElementById("qc-date").value;

      // Get and parse the Current Submitted appointments data
      var currentAppointmentsDataInput =
        document.getElementById("qc-form-data");
      var currentAppointmentsData = currentAppointmentsDataInput.value
        ? JSON.parse(currentAppointmentsDataInput.value)
        : [];

      // Get and parse the existing appointments data
      var appointmentsDataInput = document.getElementById(
        "qc-appointments-data"
      );
      var appointmentsData = appointmentsDataInput.value
        ? JSON.parse(appointmentsDataInput.value)
        : [];

      // Check if there is data in currentAppointmentsData and append it to appointmentsData
      if (currentAppointmentsData.length > 0) {
        // Merge the current appointments data into the existing appointments data
        appointmentsData = appointmentsData.concat(currentAppointmentsData);

        // Remove duplicates if needed
        appointmentsData = appointmentsData.filter(
          (value, index, self) =>
            index ===
            self.findIndex(
              (t) =>
                t.appointment_date === value.appointment_date &&
                t.appointment_time === value.appointment_time &&
                t.time_slot_duration === value.time_slot_duration
            )
        );
      }

      // Now appointmentsData contains the updated data
      // console.log("Updated appointmentsData on time slot click:", appointmentsData);

      // Track which times need to be disabled
      const disabledTimes15min = new Set();
      const disabledTimes30min = new Set();
      const disabledTimes = new Set();

      const timeSlotsDuration = [];

      // Loop through appointments to collect times to disable
      appointmentsData.forEach((appointment) => {
        if (appointment.appointment_date === currentSelectedDate) {
          if (appointment.time_slot_duration === "30min") {
            // Extract hours and minutes from appointment_time
            const appointmentTime24hr = appointment.appointment_time
              .split(":")
              .slice(0, 2)
              .join(":");
            disabledTimes30min.add(appointmentTime24hr);
          } else if (appointment.time_slot_duration === "15min") {
            const appointmentTime24hr = appointment.appointment_time
              .split(":")
              .slice(0, 2)
              .join(":");
            disabledTimes15min.add(appointmentTime24hr);
          }

          // Extract hours and minutes from appointment_time
          const appointmentTime24hr = appointment.appointment_time
            .split(":")
            .slice(0, 2)
            .join(":");
          disabledTimes.add(appointmentTime24hr);
          timeSlotsDuration.push(appointment.time_slot_duration);
        }
      });

      // Create a new set to hold both original and 15-min added times
      const disabledTimes30min2 = new Set(disabledTimes30min);

      // Add 15 minutes to each time in `disabledTimes` and add it to `disabledTimes2`
      disabledTimes30min.forEach((time) => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(":").map(Number);

        // Add 15 minutes
        minutes += 15;

        // Handle minute overflow (e.g., 60 minutes -> 1 hour)
        if (minutes >= 60) {
          minutes -= 60; // Reduce minutes by 60
          hours += 1; // Increase hour by 1
        }

        // Handle hour overflow (e.g., 24 hours -> 00 hours)
        if (hours >= 24) {
          hours = 0;
        }

        // Format hours and minutes back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, "0")}:${minutes
          .toString()
          .padStart(2, "0")}`;

        // Add the updated time to `disabledTimes2`
        disabledTimes30min2.add(updatedTime);
      });

      // Create a new set to store the modified times
      const disabledTimes15min2 = new Set();

      // Loop through each time in `disabledTimes15min`
      disabledTimes15min.forEach((time) => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(":").map(Number);

        // Check if minutes are either 15 or 45
        if (minutes === 15 || minutes === 45) {
          // Subtract 15 minutes
          minutes -= 15;
        }

        // Format the updated time back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, "0")}:${minutes
          .toString()
          .padStart(2, "0")}`;

        // Add the modified time to `disabledTimes15min2`
        disabledTimes15min2.add(updatedTime);
      });

      // Test Off dates/Day to #qc-interval change First
      if (interval === "15min") {
        if (currentSelectedDate && timeSlotsDuration.length > 0) {
          // alert(interval);
          timeSlotsDuration.forEach((timeSlotsDurationSingle) => {
            timeSlotContainer.empty();
            if (timeSlotsDurationSingle === "15min") {
              slots.forEach(function (slot) {
                const slot24hr = convertTo24HourFormat(slot);
                if (disabledTimes15min.has(slot24hr)) {
                  timeSlotContainer.append(
                    '<button type="button" class="qc-time-slot-option" data-value="' +
                      slot +
                      '" disabled>' +
                      slot +
                      "</button>"
                  );
                } else {
                  if (!disabledTimes30min2.has(slot24hr)) {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '">' +
                        slot +
                        "</button>"
                    );
                  } else {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '" disabled>' +
                        slot +
                        "</button>"
                    );
                  }
                }
              });
            } else if (timeSlotsDurationSingle === "30min") {
              slots.forEach(function (slot) {
                const slot24hr = convertTo24HourFormat(slot);
                if (disabledTimes30min2.has(slot24hr)) {
                  timeSlotContainer.append(
                    '<button type="button" class="qc-time-slot-option" data-value="' +
                      slot +
                      '" disabled>' +
                      slot +
                      "</button>"
                  );
                } else {
                  if (!disabledTimes15min.has(slot24hr)) {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '">' +
                        slot +
                        "</button>"
                    );
                  } else {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '" disabled>' +
                        slot +
                        "</button>"
                    );
                  }
                }
              });
            }
          });
        } else {
          // Clear the existing content of the container
          timeSlotContainer.empty();

          // Loop through the slots array and append the buttons
          slots.forEach(function (slot) {
            timeSlotContainer.append(
              '<button type="button" class="qc-time-slot-option" data-value="' +
                slot +
                '">' +
                slot +
                "</button>"
            );
          });
        }
      }

      // if 30min then as it, if 15min create a function to change value by subtracting 15 1:15 to 1:00
      else if (interval === "30min") {
        if (currentSelectedDate && timeSlotsDuration.length > 0) {
          timeSlotsDuration.forEach((timeSlotsDurationSingle) => {
            timeSlotContainer.empty();
            if (timeSlotsDurationSingle === "15min") {
              // console.log(timeSlotsDurationSingle);

              slots.forEach(function (slot) {
                const slot24hr = convertTo24HourFormat(slot);
                if (disabledTimes15min2.has(slot24hr)) {
                  timeSlotContainer.append(
                    '<button type="button" class="qc-time-slot-option" data-value="' +
                      slot +
                      '" disabled>' +
                      slot +
                      "</button>"
                  );
                } else {
                  if (!disabledTimes30min.has(slot24hr)) {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '">' +
                        slot +
                        "</button>"
                    );
                  } else {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '" disabled>' +
                        slot +
                        "</button>"
                    );
                  }
                }
              });
            } else if (timeSlotsDurationSingle === "30min") {
              slots.forEach(function (slot) {
                const slot24hr = convertTo24HourFormat(slot);
                if (disabledTimes30min.has(slot24hr)) {
                  timeSlotContainer.append(
                    '<button type="button" class="qc-time-slot-option" data-value="' +
                      slot +
                      '" disabled>' +
                      slot +
                      "</button>"
                  );
                } else {
                  if (!disabledTimes15min2.has(slot24hr)) {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '">' +
                        slot +
                        "</button>"
                    );
                  } else {
                    timeSlotContainer.append(
                      '<button type="button" class="qc-time-slot-option" data-value="' +
                        slot +
                        '" disabled>' +
                        slot +
                        "</button>"
                    );
                  }
                }
              });
            }
          });
        } else {
          // Clear the existing content of the container
          timeSlotContainer.empty();
          // Loop through the slots array and append the buttons
          slots.forEach(function (slot) {
            timeSlotContainer.append(
              '<button type="button" class="qc-time-slot-option" data-value="' +
                slot +
                '">' +
                slot +
                "</button>"
            );
          });
        }
      } else {
        slots.forEach(function (slot) {
          timeSlotContainer.append(
            '<button type="button" class="qc-time-slot-option" data-value="' +
              slot +
              '">' +
              slot +
              "</button>"
          );
        });
      }
      // Interval Trigger end

      // Steps and Transition Animations (Desktop)-----------------------------------------------------
      if (window.innerWidth >= 768) {
        // Handle time slot selection + Alerts
        jQuery(".qc-time-slot-option").on("click", function () {
          var qcRegionValue = document.getElementById("qc-region").value;
          var qcDateValue = document.getElementById("qc-date").value;
          var qcIntervalValue = jQuery("#qc-interval").val(); // Get the selected interval

          // Function to show the popup with a custom message
          function showAlerts(message) {
            jQuery("#qc-alerts-message").text(message);
            jQuery("#qc-alerts-main").css("display", "flex");
          }
          if (!qcDateValue) {
            showAlerts("Please select a meeting date.");
            return;
          }
          if (!qcRegionValue) {
            showAlerts("Please select a region.");
            return;
          }
          if (!qcIntervalValue) {
            showAlerts("Please select Meeting duration.");
            return;
          }

          jQuery(".qc-time-slot-option").removeClass("selected");
          jQuery(this).addClass("selected");
          jQuery("#qc-time-slot").val(jQuery(this).data("value"));

          // for mobile view
          jQuery(".qc-left-schedule-a-call").attr(
            "style",
            "display: none !important;"
          );

          jQuery(".qc-col-left").addClass("qc-col-left-display-only-mobile");

          setTimeout(function () {
            // Slide in and fade in the .qc-col-right-step2
            jQuery(".qc-col-right-step2").removeClass(
              "qc-col-right-step2-slide-out"
            );

            jQuery(".qc-col-right-step2").addClass(
              "qc-col-right-step2-slide-in"
            );

            jQuery(".qc-col-right-step2").addClass("displayContainerFlex");

            jQuery(".qc-col-right-step2")
              .css("opacity", "")
              .attr("style", "opacity: 1 !important;");
            jQuery(".qc-col-right-step2").addClass("flex-basis-538");

            jQuery(".qc-col-left").removeClass("flex-basis-1");
            jQuery(".qc-col-left").addClass("flex-basis-618");

            // Slide out and fade out the .qc-col-middle
            jQuery(".qc-col-middle").removeClass("qc-col-middle-slide-in");

            jQuery(".qc-col-middle").addClass("qc-col-middle-slide-out");

            jQuery(".qc-col-right").hide();

            setTimeout(function () {
              jQuery(".qc-col-middle").hide();
            }, 200);
          }, 100); // Delay of 100 milliseconds
        });
      }

      // Close the popup when the close button is clicked
      jQuery(".qc-popup-close").on("click", function () {
        jQuery("#qc-popup").fadeOut();
      });
    })
    .trigger("change"); // Trigger change to populate initial time slots

  // Function to format and display the selected date
  function updateSelectedDate(dateText) {
    var date = new Date(dateText);
    var options = {
      weekday: "short",
      day: "2-digit",
    };
    var formattedDate = date.toLocaleDateString("en-US", options);
    jQuery(".qc-selected-date").text(formattedDate);
  }

  // Back button functionality - #transition testing
  jQuery("#qc-back-button").on("click", function () {
    setTimeout(function () {
      jQuery(".qc-col-right-step2").removeClass("qc-col-right-step2-slide-in");
      jQuery(".qc-col-right-step2").addClass("qc-col-right-step2-slide-out");
      jQuery(".qc-col-right-step2")
        .css("opacity", "")
        .attr("style", "opacity: 0 !important;"); // Fade in with !important
      jQuery(".qc-col-right-step2").removeClass("displayContainerFlex");
      jQuery(".qc-col-middle").removeClass("qc-col-middle-slide-out");
      jQuery(".qc-col-middle").addClass("qc-col-middle-slide-in");
      jQuery(".qc-col-middle, .qc-col-right").show();

      jQuery(".qc-col-middle")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");
      jQuery(".qc-col-right")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");

      jQuery(".qc-col-left").removeClass("flex-basis-618");
      jQuery(".qc-col-left").addClass("flex-basis-1");
    }, 100); // Delay of 500 milliseconds
  });

  // Test Off dates/Day to #qc-interval change First here

  // FOR Interval Change, CURRENT DATE disable day, date according to user location func

  var qcDaysOffData = jQuery("#qc-days-off-data");

  // Check if the input has a value
  if (qcDaysOffData.val()) {
    // console.log("The input has a value:", qcDaysOffData.val());

    // Add event listener for changes to the #qc-date element
    jQuery("#qc-interval").on("change", function () {
      // Get the updated value of #qc-date
      const currentSelectedDate = document.getElementById("qc-date").value;
      const todayUserDate = document.getElementById(
        "qc-current-date-api-or-moment"
      ).value;

      const interval = document.getElementById("qc-interval").value;

      // const userRegionVal = document.getElementById('qc-region').value;
      // const userTimezone = document.getElementById('qc-region').value.split(' ')[0];
      // bookmark3--------------

      if (currentSelectedDate || todayUserDate) {
        // Handle the selected date
        // console.log(
        //   "Date selected by the user--------------------",
        //   currentSelectedDate
        // );
        // console.log("currentInterval--------------------", interval);

        // Fetch values from the hidden input fields
        const times30min = document.getElementById(
          "disabledoff-times-30min"
        ).value;
        const times15min = document.getElementById(
          "disabledoff-times-15min"
        ).value;

        if (times30min && times15min) {
          // Split the strings by comma and trim any spaces
          const slots30minArray = times30min
            .split(",")
            .map((slot) => slot.trim());
          const slots15minArray = times15min
            .split(",")
            .map((slot) => slot.trim());

          // Convert the arrays into Sets
          const slots30minSet = new Set(slots30minArray);
          const slots15minSet = new Set(slots15minArray);

          // }

          function convertTo24HourFormat(time12hr) {
            const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
            const match = time12hr.match(regex);

            if (match) {
              let hours = parseInt(match[1], 10);
              const minutes = match[2];
              const period = match[3].toUpperCase();

              if (period === "PM" && hours !== 12) {
                hours += 12;
              } else if (period === "AM" && hours === 12) {
                hours = 0;
              }

              const hours24 = hours.toString().padStart(2, "0");
              return `${hours24}:${minutes}`;
            }

            return time12hr; // Return original value if not in expected format
          }

          const timeSlotButtons = document.querySelectorAll(
            ".qc-time-slot-option"
          );

          if (interval === "15min") {
            timeSlotButtons.forEach(function (button) {
              const dataValue = button.getAttribute("data-value");
              const dataValue24hr = convertTo24HourFormat(dataValue);

              // console.log('slots15minSet inner============:', slots15minSet);

              if (slots15minSet.has(dataValue24hr)) {
                // alert(dataValue24hr);
                button.setAttribute("disabled", "true");

                // console.log('slots15minSet inner inner============:', slots15minSet);
              }
            });
          } else if (interval === "30min") {
            timeSlotButtons.forEach(function (button) {
              const dataValue = button.getAttribute("data-value");
              const dataValue24hr = convertTo24HourFormat(dataValue);

              if (slots30minSet.has(dataValue24hr)) {
                button.setAttribute("disabled", "true");
                //  console.log('slots30minSet inner inner============:', slots30minSet);
              }
            });
          }
        }
      } else {
        // bookmark9------
        console.log("No date selected");
      }

      // else moved from here
    });
  } else {
    // bookmark9------
    // Handle the case where #qc-days-off-data does not have a value
    console.log("No value in #qc-days-off-data.");
  }
  // /FOR Interval Change, CURRENT DATE disable day, date according to user location func

  // /Test Off dates/Day to #qc-interval change First

  // Mobile view Buttons Click Events------------------------------------
  // Schedule a Call button/Mobile view
  if (window.innerWidth <= 767) {
    // Show the middle and right columns with slide-up effect
    jQuery(".qc-left-schedule-a-call-btn").on("click", function () {
      var qcIntervalValue = jQuery("#qc-interval").val();
      var qcRegionValue = document.getElementById("qc-region").value;

      function showAlerts(message) {
        jQuery("#qc-alerts-message").text(message);
        jQuery("#qc-alerts-main").css("display", "flex");
      }

      if (!qcIntervalValue) {
        showAlerts("Please select Meeting duration.");
        return;
      }
      if (!qcRegionValue) {
        showAlerts("Please select a region.");
        return;
      }
      // Hide the left column (keeping this as it is)
      jQuery(".qc-col-left-mobile").hide();

      // Show middle and right columns with a slide-up effect
      jQuery(".qc-col-middle-mobile, .qc-col-right-mobile").css(
        "display",
        "flex"
      );

      // Add the class to trigger the slide-up animation
      setTimeout(function () {
        // Slight delay to ensure display: flex is applied before animation
        jQuery(".qc-col-middle-mobile").addClass("slide-up");
        jQuery(".qc-col-right-mobile").addClass("slide-up");
      }, 10); // Tiny delay for a smooth transition
    });

    // Back button functionality to reverse the animations
    jQuery("#qc-back-button-mobile1").on("click", function () {
      // Slide-down the middle and right columns (reversing the slide-up effect)
      jQuery(".qc-col-middle-mobile")
        .removeClass("slide-up")
        .addClass("slide-down");
      jQuery(".qc-col-right-mobile")
        .removeClass("slide-up")
        .addClass("slide-down");

      jQuery(".qc-col-left-mobile").removeClass("slide-up");

      // After the slide-down animation completes (1 second matching the animation duration)
      setTimeout(function () {
        // Hide the middle and right columns
        jQuery(".qc-col-middle-mobile, .qc-col-right-mobile")
          .hide()
          .removeClass("slide-down");

        // Smoothly show the left column
        jQuery(".qc-col-left-mobile").fadeIn(500);
        jQuery(".qc-left-schedule-a-call").attr(
          "style",
          "display: block !important;"
        );
      }, 500); // 1000ms matches the CSS animation duration
    });

    jQuery(document).on("click", ".qc-time-slot-option", function () {
      if (
        jQuery("#qc-alerts-message").text() === "Please select a Time slot."
      ) {
        jQuery("#qc-alerts-message").empty();
        jQuery("#qc-alerts-main").css("display", "");
      }

      // Retrieve values inside the click handler to ensure they are up-to-date
      var qcDateValue = document.getElementById("qc-date").value;
      var qcIntervalValue = jQuery("#qc-interval").val();
      var qcRegionValue = document.getElementById("qc-region").value;

      function showAlerts(message) {
        jQuery("#qc-alerts-message").text(message);
        jQuery("#qc-alerts-main").css("display", "flex");
      }

      if (!qcDateValue) {
        showAlerts("Please select a meeting date.");
        return;
      }

      if (!qcIntervalValue) {
        showAlerts("Please select Meeting duration.");
        return;
      }
      if (!qcRegionValue) {
        showAlerts("Please select a region.");
        return;
      }

      jQuery(".qc-time-slot-option").removeClass("selected");
      jQuery(this).addClass("selected");
      jQuery("#qc-time-slot").val(jQuery(this).data("value"));

      jQuery(".qc-col-right-step2-mobile").show();
      jQuery(".qc-col-right-step2-mobile").addClass("displayContainerFlex");
      jQuery(".qc-col-right-step2-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");

      jQuery(".qc-col-left-mobile").show();
      jQuery(".qc-left-schedule-a-call").attr(
        "style",
        "display: none !important;"
      );

      setTimeout(function () {
        // Slight delay to ensure display: flex is applied before animation
        jQuery(".qc-col-right-step2-mobile").addClass(
          "slide-down-col-right-step2"
        );

        jQuery(".qc-col-left-mobile").addClass("slide-up");
      }, 10);

      jQuery(".qc-col-middle-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 0 !important;");
      jQuery(".qc-col-right-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 0 !important;");
      document.querySelector(".qc-col-middle-mobile").style.display = "none";
      document.querySelector(".qc-col-right-mobile").style.display = "none";
    });

    jQuery("#qc-back-button-mobile2").on("click", function () {
      jQuery(".qc-col-right-step2-mobile").removeClass("displayContainerFlex");

      jQuery(".qc-col-left-mobile").removeClass(
        "qc-col-left-display-only-mobile"
      );

      jQuery(".qc-col-right-step2-mobile").hide();
      jQuery(".qc-col-left-mobile").hide();
      jQuery(".qc-col-middle-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");
      jQuery(".qc-col-right-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");
      document.querySelector(".qc-col-middle-mobile").style.display = "flex";
      document.querySelector(".qc-col-right-mobile").style.display = "flex";
    });

    jQuery("#qc-confirm-mobile1").on("click", function () {
      // Retrieve values inside the click handler to ensure they are up-to-date
      var qcDateValue = document.getElementById("qc-date").value;
      var qcIntervalValue = jQuery("#qc-interval").val();

      var qcTimeSlotValue = jQuery("#qc-time-slot").val(); // Extract the time slot value

      var qcRegionValue = document.getElementById("qc-region").value;

      function showAlerts(message) {
        jQuery("#qc-alerts-message").text(message);
        jQuery("#qc-alerts-main").css("display", "flex");
      }

      if (!qcDateValue) {
        showAlerts("Please select a meeting date.");
        return;
      }

      if (!qcTimeSlotValue) {
        showAlerts("Please select a Time slot.");
        return;
      }

      if (!qcIntervalValue) {
        showAlerts("Please select Meeting duration.");
        return;
      }
      if (!qcRegionValue) {
        showAlerts("Please select a region.");
        return;
      }

      jQuery(".qc-col-right-step2-mobile").show();
      jQuery(".qc-col-right-step2-mobile").addClass("displayContainerFlex");
      jQuery(".qc-col-right-step2-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 1 !important;");

      jQuery(".qc-col-left-mobile").show();
      jQuery(".qc-left-schedule-a-call").attr(
        "style",
        "display: none !important;"
      );

      // test, animation
      setTimeout(function () {
        // Slight delay to ensure display: flex is applied before animation
        jQuery(".qc-col-right-step2-mobile").addClass(
          "slide-down-col-right-step2"
        );

        jQuery(".qc-col-left-mobile").addClass("slide-up");
      }, 10);
      // /test, animation

      jQuery(".qc-col-middle-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 0 !important;");
      jQuery(".qc-col-right-mobile")
        .css("opacity", "")
        .attr("style", "opacity: 0 !important;");
      document.querySelector(".qc-col-middle-mobile").style.display = "none";
      document.querySelector(".qc-col-right-mobile").style.display = "none";
    });
  }
});
