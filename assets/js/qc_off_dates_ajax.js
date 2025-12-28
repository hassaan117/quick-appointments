document.addEventListener("DOMContentLoaded", function () {
  // Check if the calendar element exists on the page
  const calendarElement = document.querySelector(".qc-js-calender");

  if (calendarElement) {
    let selectedRange = null;

    let storedDates = []; // Variable to store dates globally
    let removedStoresDates = [];

    // Initialize the calendar with the correct options for range selection
    const calendar = new Calendar(calendarElement, {
      enableRangeSelection: true, // Enable range selection
      selectRange: function (e) {
        // Store the selected range
        selectedRange = {
          startDate: e.startDate,
          endDate: e.endDate,
        };
        // Open popup when range is selected
        openPopup();

        // Check if any selected date has the "highlighted-day" class
        const hasHighlightedDay = checkForHighlightedDays(
          selectedRange.startDate,
          selectedRange.endDate
        );

        // Automatically check or uncheck the "We are not working on this day" checkbox
        document.getElementById("not-working-day").checked = hasHighlightedDay;
      },
    });

    document
      .querySelector(".calendar")
      .addEventListener("yearChanged", function (e) {
        // console.log("New year selected: " + e.currentYear);

        // Delay the highlight functions to ensure the DOM is fully updated
        setTimeout(function () {
          // repeatingHighlightDates(storedDates);
          highlightDates(storedDates);
          removeHighlightDates(removedStoresDates);
        }, 0);
      });

    // Function to open the popup
    function openPopup() {
      document.getElementById("disable-date-popup").style.display = "flex";
    }

    // Function to close the popup
    document
      .getElementById("popup-close-btn")
      .addEventListener("click", function () {
        document.getElementById("disable-date-popup").style.display = "none";
      });

    // Handle the checkbox selection and send AJAX request
    document
      .getElementById("not-working-day")
      .addEventListener("change", function () {
        // Update the visibility/enabling of the "Repeat every year" checkbox
        // toggleRepeatEveryYear();

        // const repeatEvent = document.getElementById("repeat-every-year").checked
        //   ? 1
        //   : 0;

        if (this.checked && selectedRange) {
          // Send the selected range to the server via AJAX to save the dates
          jQuery.ajax({
            url: qcAjaxOffDatesObj.ajax_url,
            method: "POST",
            data: {
              action: "qc_save_off_dates",
              startDate: formatDate(selectedRange.startDate),
              endDate: formatDate(selectedRange.endDate),
              // repeatEvent: repeatEvent,
              _ajax_nonce: qcAjaxOffDatesObj.nonce_save,
            },
            success: function (response) {
              // console.log("Dates saved successfully:", response);
              // Highlight the newly added dates
              highlightDates(response.data);

              // storedDates = response.data;
              // Append new dates to the storedDates array
              storedDates = [...new Set([...storedDates, ...response.data])];
            },
            error: function (error) {
              console.error("Error saving dates:", error);
            },
          });
        } else if (!this.checked && selectedRange) {
          // Send the selected range to the server via AJAX to remove the dates
          jQuery.ajax({
            url: qcAjaxOffDatesObj.ajax_url,
            method: "POST",
            data: {
              action: "qc_remove_off_dates",
              startDate: formatDate(selectedRange.startDate),
              endDate: formatDate(selectedRange.endDate),
              // repeatEvent: repeatEvent,
              _ajax_nonce: qcAjaxOffDatesObj.nonce_remove,
            },
            success: function (response) {
              // Remove the highlight from the dates
              removeHighlightDates(response.data.removed_dates);

              // Update the storedDates array by filtering out the removed dates
              storedDates = storedDates.filter(
                (date) => !response.data.removed_dates.includes(date)
              );

              removedStoresDates = [
                ...new Set([
                  ...removedStoresDates,
                  ...response.data.removed_dates,
                ]),
              ];
            },
            error: function (error) {
              console.error("Error removing dates:", error);
            },
          });
        }
      });

    // Function to format dates as YYYY-MM-DD
    function formatDate(date) {
      const year = date.getFullYear();
      const month = String(date.getMonth() + 1).padStart(2, "0"); // Months are 0-based
      const day = String(date.getDate()).padStart(2, "0");
      return `${year}-${month}-${day}`;
    }

    // Adding year parameter as well for highlighting non repeating dates
    // Function to highlight dates on the calendar
    function highlightDates(dates) {
      // Get the current year from the calendar header that has only the class 'year-title'
      const currentYearElement = document.querySelector(
        ".calendar-header th.year-title:not(.year-neighbor):not(.year-neighbor2)"
      );
      const currentYear = currentYearElement
        ? currentYearElement.textContent
        : null;

      // Only proceed if we found the current year element
      if (!currentYear) return;

      // Loop through each date to highlight
      dates.forEach((date) => {
        const [year, month, day] = date.split("-");

        // Check if the year matches the current year
        if (year === currentYear) {
          const monthIndex = parseInt(month) - 1; // months are 0-indexed

          // Find all day elements in the current month
          const dayElements = document.querySelectorAll(
            `.month-container[data-month-id="${monthIndex}"] .day-content`
          );

          dayElements.forEach((element) => {
            const dayText = String(element.textContent).padStart(2, "0");
            if (dayText === day) {
              element.parentElement.classList.add("highlighted-day");
            }
          });
        }
      });
    }

    // Function to remove highlight from dates on the calendar
    function removeHighlightDates(dates) {
      dates.forEach((date) => {
        const [year, month, day] = date.split("-");
        const monthIndex = parseInt(month) - 1; // months are 0-indexed
        const dayElements = document.querySelectorAll(
          `.month-container[data-month-id="${monthIndex}"] .day-content`
        );

        dayElements.forEach((element) => {
          const dayText = String(element.textContent).padStart(2, "0");
          if (dayText === day) {
            element.parentElement.classList.remove("highlighted-day");
          }
        });
      });
    }

    // Function to check if any selected day has the "highlighted-day" class
    function checkForHighlightedDays(startDate, endDate) {
      const start = new Date(startDate);
      const end = new Date(endDate);
      let current = start;

      while (current <= end) {
        const dateStr = formatDate(current);
        const [year, month, day] = dateStr.split("-");
        const monthIndex = parseInt(month) - 1;
        const dayElements = document.querySelectorAll(
          `.month-container[data-month-id="${monthIndex}"] .day-content`
        );

        for (const element of dayElements) {
          const dayText = String(element.textContent).padStart(2, "0");
          if (
            dayText === day &&
            element.parentElement.classList.contains("highlighted-day")
          ) {
            return true;
          }
        }

        current.setDate(current.getDate() + 1);
      }

      return false;
    }
  }
});
