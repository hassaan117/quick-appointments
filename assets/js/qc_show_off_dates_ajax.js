document.addEventListener("DOMContentLoaded", function () {
  let storedDates = []; // Variable to store fetched dates

  // Function to fetch stored dates
  function fetchStoredDates() {
    jQuery.ajax({
      url: qcAjaxShowOffDatesObj.ajax_url,
      method: "POST",
      data: {
        action: "qc_fetch_off_dates",
        _ajax_nonce: qcAjaxShowOffDatesObj.nonce_show,
      },
      success: function (response) {
        if (response.success) {
          // console.log("Stored dates:", response.data);
          storedDates = response.data; // Store the fetched data
          highlightDates(storedDates); // Highlight dates initially
        } else {
          console.error("Failed to fetch dates:", response.data);
        }
      },
      error: function (error) {
        console.error("Error fetching dates:", error);
      },
    });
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

  // Fetch dates on page load
  fetchStoredDates();

  // Event delegation for year title clicks
  const calendarElement = document.querySelector(".calendar");

  // Check if the calendar element exists before adding the event listener
  if (calendarElement) {
    calendarElement.addEventListener("yearChanged", function (event) {
      // Use a timeout to delay the highlight function to ensure the DOM is fully updated
      setTimeout(function () {
        highlightDates(storedDates);
        // repeatedHighlightDates(storedRepeatingDates);
      }, 0);
    });
  }
});
