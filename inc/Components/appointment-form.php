<?php
// Shortcode to display booking form
function qc_booking_form()
{
    ob_start();
    qc_render_booking_form();
    return ob_get_clean();
}
add_shortcode('qc_booking_form', 'qc_booking_form');

// Retrieve keys from Database
$google_client_id = get_option('google_client_id');
$google_client_secret = get_option('google_client_secret');

// Check if keys are set before defining constants
if (!defined('CLIENT_ID') && !empty($google_client_id)) {
    define('CLIENT_ID', $google_client_id);
}

if (!defined('CLIENT_SECRET') && !empty($google_client_secret)) {
    define('CLIENT_SECRET', $google_client_secret);
}

define('REDIRECT_URI', 'https://wheat-fly-697707.hostingersite.com/oauth-callback');
define('AUTHORIZATION_ENDPOINT', 'https://accounts.google.com/o/oauth2/v2/auth');
define('TOKEN_ENDPOINT', 'https://oauth2.googleapis.com/token');
define('CALENDAR_API_ENDPOINT', 'https://www.googleapis.com/calendar/v3/calendars/primary/events');

// 'access_type' => 'offline',  For refresh tokens
function start_google_auth() {

    // test, added this code, where ever CLIENT_ID is used
    if (!defined('CLIENT_ID') || !defined('CLIENT_SECRET')) {
        return; // Exit the function to avoid further execution if credentials are missing
    }

    $authUrl = AUTHORIZATION_ENDPOINT . '?' . http_build_query(array(
        'client_id' => CLIENT_ID,
        'redirect_uri' => REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'https://www.googleapis.com/auth/calendar',
        'access_type' => 'offline',
        'prompt' => 'consent'   // To force user to re-consent and get refresh token
    ));
    wp_redirect($authUrl);
    exit;
}

// Handle OAuth callback and exchange authorization code for access token 
function handle_oauth_callback() {

    // test, added this code, where ever CLIENT_ID is used
    if (!defined('CLIENT_ID') || !defined('CLIENT_SECRET')) {
        return; // Exit the function to avoid further execution if credentials are missing
    }

    if (is_page('oauth-callback') && isset($_GET['code'])) {
        $code = $_GET['code'];

        // Exchange the authorization code for an access token
        $response = wp_remote_post(TOKEN_ENDPOINT, array(
            'body' => array(
                'code' => $code,
                'client_id' => CLIENT_ID,
                'client_secret' => CLIENT_SECRET,
                'redirect_uri' => REDIRECT_URI,
                'grant_type' => 'authorization_code'
            )
        ));
        $data = json_decode(wp_remote_retrieve_body($response), true);

        // $expiry_time_check = get_option('google_access_token_expiry') ?? '';

        if (isset($data['access_token'])) {
            $access_token = $data['access_token'];
            $refresh_token = $data['refresh_token'] ?? '';

            $expires_in = $data['expires_in']; // seconds the token is valid
            $current_time = time(); // current timestamp
            $expiry_time = $current_time + $expires_in; // calculate expiry time

            // store tokens in the database table---- 
            if (isset($access_token) && isset($refresh_token)) {
                update_option('google_access_token', $access_token);
                update_option('google_refresh_token', $refresh_token);

                update_option('google_access_token_expiry_duration', $expires_in);
                update_option('google_access_token_expiry', $expiry_time);  // store token expiry time
                update_option('google_access_token_created', $current_time); // store when token was created (optional)
            }

            ob_start();
            
            // Display user-friendly error message
            echo '<div class="success-message" style="padding: 20px; background-color: #e5f9e1; color: #066c00;">';
            echo '<strong>Success:</strong> Authentication successful';
            echo '</div>';
            
            // Capture and clean the buffer
            $output = ob_get_clean();
            
            // Output the buffer content
            echo $output;
        }

         else {
            ob_start();
            
            // Display user-friendly error message
            echo '<div class="error-message" style="padding: 20px; background-color: #f8d7da; color: #721c24;">';
            echo '<strong>Error:</strong> Failed to obtain access token. Please try again later.';
            echo '</div>';
        
            // Capture and clean the buffer
            $output = ob_get_clean();
            
            // Output the buffer content
            echo $output;
        }
    }
    }

add_action('template_redirect', 'handle_oauth_callback');

// Refreshing tokens, below
function refresh_access_token() {

    // test, added this code, where ever CLIENT_ID is used
    if (!defined('CLIENT_ID') || !defined('CLIENT_SECRET')) {
        return; // Exit the function to avoid further execution if credentials are missing
    }

    $refreshToken = get_option('google_refresh_token');
    $client_id = CLIENT_ID;
    $client_secret = CLIENT_SECRET;

    $response = wp_remote_post(TOKEN_ENDPOINT, [
        'body' => [
            'grant_type' => 'refresh_token',
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refreshToken,
        ],
    ]);

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (isset($data['access_token']) && isset($data['expires_in'])) {
        // Update the access token
        update_option('google_access_token', $data['access_token']);
        
        // Calculate and update the new expiry time
        $expires_in = $data['expires_in'];
        $current_time = time();
        $expiry_time = $current_time + $expires_in;

        update_option('google_access_token_expiry_duration', $expires_in);
        update_option('google_access_token_expiry', $expiry_time);  // store token expiry time
        update_option('google_access_token_created', $current_time); // store when token was created (optional)
        }

    $accessToken = get_option('google_access_token');

}


function ensure_valid_access_token() {

    $expiry_time = get_option('google_access_token_expiry');

    $buffer_time = 300; // 5 minutes in seconds
    $current_time = time();
    
    if ($current_time >= ($expiry_time - $buffer_time)) {
        // Token is within 5 minutes of expiry, refresh it
        refresh_access_token();
        
    }
}
// Refreshing tokens, above

// Create Google Meet event
function createGoogleMeetEvent($summary, $description, $startDateTime, $endDateTime, $regionTimezone, $attendeesEmails) {
    ensure_valid_access_token();
    $accessToken = get_option('google_access_token');
    $refreshToken = get_option('google_refresh_token');

// Attendees email
    // Ensure $attendees is an array of email addresses
    if (!is_array($attendeesEmails)) {
        $attendeesEmails = array($attendeesEmails);
    }

    // Map $attendees to the required format for Google Calendar API
    $attendeesArray = array_map(function($email) {
        return array('email' => $email);
    }, $attendeesEmails);


    $response = wp_remote_post(CALENDAR_API_ENDPOINT . '?conferenceDataVersion=1', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json'
        ),
        'body' => json_encode(array(
            'summary' => $summary,
            'description' => $description,
            'start' => array(
                'dateTime' => $startDateTime,
                'timeZone' => $regionTimezone,
            ),
            'end' => array(
                'dateTime' => $endDateTime,
                'timeZone' => $regionTimezone,
            ),
            'conferenceData' => array(
                'createRequest' => array(
                    'requestId' => uniqid(),
                    'conferenceSolutionKey' => array(
                        'type' => 'hangoutsMeet',
                    ),
                ),
            ),
            // people who will get invited, get invitation
            'attendees' => $attendeesArray,
            'reminders' => array(
                'useDefault' => TRUE,
            ),
        )),
    ));
    
    $body = json_decode(wp_remote_retrieve_body($response), true);
    return $body['hangoutLink'] ?? 'Error creating event'; // Return Google Meet link or error
}

// Handle form submission
function qc_handle_form_submission()
{
    // nonce varification
    if (! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'qc_form_nonce')) {
        wp_send_json_error('Invalid request.');
        return;
    }

    if (isset($_POST['form_data'])) {
        parse_str($_POST['form_data'], $form_data);
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';

        $name = sanitize_text_field($form_data['qc-name']);
        $email = sanitize_email($form_data['qc-email']);

        // Validate name
        if (empty($name)) {
            wp_send_json_error(['field' => 'qc-name', 'message' => 'Name is required.']);
        }

        // Validate email
        if (empty($email)) {
            wp_send_json_error(['field' => 'qc-email', 'message' => 'Email is required.']);
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            wp_send_json_error(['field' => 'qc-email', 'message' => 'Please enter a valid email address.']);
        }


        $message = sanitize_textarea_field($form_data['qc-message']);
        $appointment_date = sanitize_text_field($form_data['qc-date']);
        $time_slot = sanitize_text_field($form_data['qc-time-slot']);


        // Convert the time slot to 24-hour format before saving
        $appointment_time = date("H:i", strtotime($time_slot)); // Converts "5:30pm" to "17:30"

        $time_slot_duration = sanitize_text_field($form_data['qc-interval']);

        $region = sanitize_text_field($form_data['qc-region']); // The selected timezone

        // Insert appointment into the database
        $wpdb->insert(
            $table_name,
            array(
                'name' => $name,
                'email' => $email,
                'message' => $message,
                'appointment_date' => $appointment_date,
                'appointment_time' => $appointment_time,
                'time_slot_duration' => $time_slot_duration,
                'region' => $region
            )
        );

        // Assuming $appointment->region is something like "Asia/Karachi - GMT+05:00"
        $fullRegion = $region;

        // Split the string at the " - " delimiter and take the first part remove gmt..
        $regionName = explode(' - ', $fullRegion)[0];

        // Get the admin email address
        $admin_email = get_option('admin_email');

        $attendeesEmails = array($email, $admin_email);

        // Extract the numeric value from the time_slot_duration string
        if (preg_match('/(\d+)min/', $time_slot_duration, $matches)) {
            $durationMinutes = (int)$matches[1];
        } else {
            error_log('Invalid time slot duration format: ' . $time_slot_duration);
            return 'Invalid time slot duration';
        }

        // Convert appointment_date and appointment_time to DateTime object
        $startDateTime = new DateTime($appointment_date . 'T' . $appointment_time, new DateTimeZone($regionName));

        // Create the interval using the numeric value
        $interval = new DateInterval('PT' . $durationMinutes . 'M');
        $endDateTime = clone $startDateTime;
        $endDateTime->add($interval);

        // Format the start and end datetime as strings with seconds
        $startDateTimeFormatted = $startDateTime->format('Y-m-d\TH:i:s');
        $endDateTimeFormatted = $endDateTime->format('Y-m-d\TH:i:s');

        // Call the function with formatted datetime strings
        $meetLink = createGoogleMeetEvent(
            'Hashlogics Meeting with ' . $name,
            'Discuss project details and next steps',
            $startDateTimeFormatted,
            $endDateTimeFormatted,
            $regionName,
            $attendeesEmails
        );

    wp_send_json_success('Appointment booked successfully.');
    } else {
        wp_send_json_error('Invalid request.');
    }
}

add_action('wp_ajax_qc_handle_form_submission', 'qc_handle_form_submission');
add_action('wp_ajax_nopriv_qc_handle_form_submission', 'qc_handle_form_submission');


// Add shortcode for Google Calendar authorization button
function google_auth_button() {
    ob_start();
    ?>
    <a href="<?php echo esc_url(home_url('?start-google-auth=true')); ?>">Authorize Google Calendar</a>
    <?php
    return ob_get_clean();
}
add_shortcode('google_auth_button', 'google_auth_button');


// Hook the function to a specific action or create a custom endpoint
add_action('init', function() {
    if (isset($_GET['start-google-auth'])) {
        start_google_auth();
    }
});

// ---------------------------------------------------

// Render the booking form
function qc_render_booking_form()
{
?>
    <form id="qc-booking-form" method="post">
        <div class="qc-form-wrap">

            <div class="qc-col-left qc-col-left-mobile flex-basis-1">
                <?php
                $plugin_url = plugin_dir_url(__DIR__ . '/../../../'); // Go up to the main plugin directory
                // Build the URL to the image
                $image_hashlogics_appointment = $plugin_url . 'assets/img/hashlogics-appointment-form-icon.png';
                $image_clock_icon = $plugin_url . 'assets/img/clock-icon.png';
                $image_google_meet_icon = $plugin_url . 'assets/img/google-meet-icon.png';
                $image_globe_icon = $plugin_url . 'assets/img/globe-icon.png';
                $image_caret_left = $plugin_url . 'assets/img/caret-left.png';
                $image_caret_right = $plugin_url . 'assets/img/caret-right.png';
                $image_caret_down = $plugin_url . 'assets/img/caret-down.png';
                ?>

                <div class="qc-left-description">
                    <img src="<?php echo esc_url($image_hashlogics_appointment); ?>" alt="Hashlogics appointment">
                    <p class="qc-left-name">Ehtsham Asghar</p>
                    <h4 class="qc-left-title">Chat with hashlogics</h4>
                    <p class="qc-left-textdesc">We'd love to hear from you! Whether you have a question about our services, need support, or just want to get in touch, our team is here to help. Fill out the form below, and we'll get back to you as soon as possible.</p>
                </div>

                <div class="qc-interval-main">
                    <div class="image-clock">
                        <img src="<?php echo esc_url($image_clock_icon); ?>" alt="Clock">
                    </div>
                    <div id="qc-interval-options">
                        <button type="button" class="qc-interval-option" data-value="15min">15 mins</button>
                        <button type="button" class="qc-interval-option" data-value="30min">30 mins</button>
                    </div>
                    <input type="hidden" id="qc-interval" name="qc-interval" required>
                </div>

                <div class="qc-left-google-meet">
                    <img src="<?php echo esc_url($image_google_meet_icon); ?>" alt="Google Meet">
                    <span>Google Meet</span>
                </div>

                <!-- Region dropdown----------- -->
                <div class="qc-region-main">
                    <img src="<?php echo esc_url($image_globe_icon); ?>" alt="Google Meet">
                    <div id="qc-region-wrapper" class="qc-region-wrapper">
                        <!-- <div id="qc-region-display" class="qc-region-display" data-placeholder="Asia/Karachi">Asia/Karachi</div> -->
                        <div id="qc-region-display" class="qc-region-display"></div>

                        <div id="qc-region-options" class="qc-region-options">

                        </div>
                    </div>

                    <input type="hidden" id="qc-region" name="qc-region" required>
                    <style>

                        #qc-region-display::after {
                            content: "";
                            display: inline-block;
                            width: 16px;
                            height: 16px;
                            margin-left: 12px;
                            background-image: url('<?php echo  esc_url($image_caret_down) ?>');
                            background-repeat: no-repeat;
                            vertical-align: middle;
                            margin-top: 8px;
                        }
                    </style>
                </div>

                <!-- Schedule a call Button -->
                <div class="qc-left-schedule-a-call">
                    <button type="button" class="qc-left-schedule-a-call-btn" data-value="">Schedule a call</button>
                </div>

            </div>

            <div class="qc-calender-main qc-col-middle qc-col-middle-mobile flex-basis-point-12">
                <div id="qc-calendar"></div>
                <input type="hidden" id="qc-date" name="qc-date" required>

            </div>

            <div class="qc-user-details qc-col-right-step2 qc-col-right-step2-mobile">
                <div>
                    <label for="qc-name">Your Name</label>
                    <input type="text" id="qc-name" name="qc-name" placeholder="Type here" required>
                </div>
                <div>
                    <label for="qc-email">Email Address</label>
                    <input type="email" id="qc-email" name="qc-email" placeholder="Type here" required>
                </div>
                <div>
                    <label for="qc-message">Message</label>
                    <textarea id="qc-message" name="qc-message" placeholder="Type here"></textarea>
                </div>

                <div class="qc-submit-button">
                    <button type="button" id="qc-back-button">Back</button>
                    <button type="button" id="qc-back-button-mobile2">Back</button>
                    <button type="submit" name="qc-submit" id="qc-submit">Confirm</button>
                </div>

            </div>


            <div class="qc-col-right qc-col-right-mobile flex-basis-1">
                <div class="qc-selected-date-main">
                    <div class="qc-selected-date">

                    </div>
                </div>

                <div class="qc-time-slots-main">

                    <div id="qc-time-slot-options">
                        <!-- Time slots will be populated here -->
                    </div>

                    <input type="hidden" id="qc-time-slot" name="qc-time-slot" required>

                </div>
                <!-- mobile submit, confirm , go back buttons -->
                <div class="qc-submit-buttons-mobile1">
                    <button type="button" id="qc-back-button-mobile1">Back</button>
                    <button type="button" id="qc-confirm-mobile1">Confirm</button>
                </div>
            </div>

        </div>

    </form>
<?php
    $plugin_url = plugin_dir_url(__DIR__ . '/../../../'); 
    // Build the URL to the image
    $image_alert_icon = $plugin_url . 'assets/img/alerts-icon.png';

?>

<div class="qc-alerts-container" id="qc-alerts-container">
         <div id="qc-alerts-main"> 
         <img src="<?php echo esc_url($image_alert_icon); ?>" alt="alert">

         <span id="qc-alerts-message"></span>

         </div>
    <!-- </div> -->
</div>
    <!-- To add form submitted data to hidden input field] -->
    <input type="hidden" id="qc-form-data" name="qc-form-data">
    

<!-- slots values disabled days -->
 <!-- Hidden input fields for storing the values -->
<input type="hidden" id="disabledoff-times-30min" name="disabledoff-times-30min">
<input type="hidden" id="disabledoff-times-15min" name="disabledoff-times-15min">


<!-- appointment-form-js1.js -->

    <?php
    function qc_get_off_dates() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_off_dates';
        $results = $wpdb->get_results("SELECT date, repeat_event FROM $table_name", ARRAY_A);
    
        // Format the results as a string with date and repeat_event
        $off_dates = array_map(function ($item) {
            return $item['date'] . ':' . $item['repeat_event'];
        }, $results);
    
        return $off_dates;
    }
   
    ?>
    <!-- dates from off dates table, same: -->
    <input type="hidden" id="qc-off-dates" name="qc-off-dates" value="<?php echo esc_attr(implode(',', qc_get_off_dates())); ?>">

    <!-- For disabling Time slots -->
    <?php
    function qc_get_wp_qc_appointments_data()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_appointments';

        //    only where status='pending'
        $results = $wpdb->get_results(
            "SELECT appointment_date, appointment_time, time_slot_duration, region 
            FROM $table_name 
            WHERE status = 'pending'", 
            ARRAY_A
        );
        
        return $results;
    }

    // Get the appointment data
    $appointments_data = qc_get_wp_qc_appointments_data();

    // Encode the data to JSON
    $appointments_json = json_encode($appointments_data);
    ?>

    <input type="hidden" id="qc-appointments-data" name="qc-appointments-data">

    <!-- Hideen field for selected date -->
    <!-- <input type="" id="qc-calender-selected-date" name="qc-calender-selected-date" value=""> -->

    <?php
    function qc_get_off_days()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qc_off_days';

        // Retrieve existing settings
        $results = $wpdb->get_col("SELECT day FROM $table_name");

        return $results;
    }
    ?>

    <input type="hidden" id="qc-days-off-data" name="qc-days-off-data" value="<?php echo esc_attr(implode(',', qc_get_off_days())); ?>">
    
    <input type="hidden" id="qc-current-date-api-or-moment" name="qc-current-date-api-or-moment">

    <style>
        .ui-datepicker-prev span {
            background-image: url(<?php echo esc_url($image_caret_left); ?>) !important;
            background-position: 0px 0px !important;
            margin-top: -0.25em !important;
        }

        .ui-datepicker-next span {
            background-image: url(<?php echo esc_url($image_caret_right); ?>) !important;
            background-position: 0px 0px !important;
            margin-top: -0.25em !important;
        }
    </style>
    <!-- bookmark9 -->
<!-- } -->

<!-- appointment-form-js2.js -->

<!-- Custom dropdown script------------------------->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Location API--------------------------------------------------
    // Set the default timezone
    var userTimeZone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    // to check moment if (navigator.geolocation && 5 > 10) {
    if (navigator.geolocation) {
    // Try to get the user's current position
    navigator.geolocation.getCurrentPosition(function(position) {
        var lat = position.coords.latitude;
        var lon = position.coords.longitude;

        // Call function to get timezone based on latitude and longitude
        var apiKey = 'RFFZWUP627KP'; // Replace with your TimeZoneDB API key
        var timezoneUrl = `http://api.timezonedb.com/v2.1/get-time-zone?key=${apiKey}&format=json&by=position&lat=${lat}&lng=${lon}`;

        jQuery.get(timezoneUrl).done(function(data) {
            // to check moment if (data.status === 'OK' && 5 > 10) {
            if (data.status === 'OK') {
                var timezoneValue = data.zoneName;
                var gmtOffsetSeconds = data.gmtOffset;
                var formattedOffset = formatGmtOffset(gmtOffsetSeconds);

                // Update userTimeZone with the API result
                userTimeZone = timezoneValue;
            } else {
                console.log("Error retrieving timezone information: " + data.status);
            }

    // Dropdown display
    // Get timezone names from Moment.js
    var timezones = moment.tz.names();
    var regionOptionsDiv = document.getElementById('qc-region-options');
    var regionDisplay = document.getElementById('qc-region-display');
    var regionInput = document.getElementById('qc-region');

    // Iterate over timezones and create dropdown options
    timezones.forEach(function(tz) {
        var offset = moment.tz(tz).format('Z'); // Get timezone offset
        var formattedOffset = offset.startsWith('+') ? `GMT${offset}` : `GMT${offset}`;

        // Extract the last part of the timezone after the last "/"
        var cityName = tz.split('/').pop(); // Get the last part after "/"

        // Label with actual HTML tags
        var label = `${tz}<span id="region-dropdown-selected-extra"> ${formattedOffset}) ${cityName} ${offset}</span>`;

        var div = document.createElement('div');
        div.className = 'qc-region-option';
        div.setAttribute('data-value', `${tz} - ${formattedOffset}`);
        div.innerHTML = label; // Use innerHTML to include HTML tags

        // Check if the timezone matches the user's current timezone
        if (tz === userTimeZone) {
            div.classList.add('selected');
            regionDisplay.innerHTML = label; // Ensure HTML tags are rendered correctly
            regionInput.value = `${tz} - ${formattedOffset}`; // Set the value of the input

// test b1 current date disable slots func
// bookmark2---------------
const timezone = regionInput.value.split(' - ')[0];

    // Get the current date in the extracted timezone using moment-timezone
    // const currentDate = moment.tz(timezone).format('YYYY-MM-DD HH:mm:ss');
    const api_currentDate = moment.tz(timezone).format('YYYY-MM-DD HH:mm:ss');

    // Output the current date in the specified timezone
    // console.log(`Current date in ${timezone}: ${api_currentDate}`);

    // Store the currentDate in the hidden input field
    document.getElementById('qc-current-date-api-or-moment').value = api_currentDate;

// /test b1 current date disable slots func

// test b1 current date disable slots func
userSelectedDate = document.getElementById('qc-date').value;
 // Function to generate time slots
const offDaysString = document.getElementById('qc-days-off-data').value.trim(); // Get the value and trim any extra whitespace

// Check if offDaysString is empty, if so set userOffDays to an empty array
const userOffDays = offDaysString ? offDaysString.split(',').map(Number) : [];
 
 // Function to map the off days from user format (0=Monday, 6=Sunday) to Moment.js format (0=Sunday, 6=Saturday)
 const mappedOffDays = userOffDays.map(day => {
     return (day + 1) % 7; // Shift by one, so 5 becomes 6 (Saturday), and 6 becomes 0 (Sunday)
 });
 
//  console.log('Mapped Off Days:', mappedOffDays);
 

// Off dates Functionality
const adminOffDatesVal = document.getElementById('qc-off-dates').value.trim();

// Split the string by commas to separate each date-value pair
const adminOffDatesArr = adminOffDatesVal ? adminOffDatesVal.split(',').map(pair => pair.split(':')[0]) : [];


if(!userSelectedDate && (mappedOffDays || adminOffDatesArr)){
  
 function generateTimeSlots(startTime, endTime, durationMinutes) {
     const slots = [];
     let currentTime = startTime.clone(); // Clone to avoid modifying original startTime
     const end = endTime.clone(); // Clone to avoid modifying original endTime
     const timeSlotDuration = moment.duration(durationMinutes, 'minutes');
 
     while (currentTime.isBefore(end)) {
         const slotStart = currentTime.clone().format('YYYY-MM-DD');
         const slotEnd = currentTime.clone().format('HH:mm:ss');
         
         const dayOfWeek = moment(slotStart).day(); // 0 = Sunday, 6 = Saturday
 
         // Check if the current dayOfWeek is in the mappedOffDays array
        //  if (mappedOffDays.includes(dayOfWeek)) {
            if ((mappedOffDays.length > 0 && mappedOffDays.includes(dayOfWeek)) || adminOffDatesArr.includes(slotStart)) {
             // Add the current time slot
             slots.push({
                 appointment_date: slotStart,
                 appointment_time: slotEnd,
                 time_slot_duration: `${durationMinutes}min`,
                 region: 'Asia/Karachi - +05:00',
                 day_of_week: dayOfWeek // Add the day of the week
             });
         }
 
         currentTime.add(timeSlotDuration); // Move to the next slot
     }
 
     return slots;
 }
 
 
 // Extract values from the hidden inputs
 const karachiTimezone = 'Asia/Karachi';
 
 // Convert the selected date to the start and end times (12:00 AM to 11:59 PM) in the user's timezone
 const userStartOfDay = moment.tz(api_currentDate, timezone).startOf('day');
 const userEndOfDay = moment.tz(api_currentDate, timezone).endOf('day');
 
 // Convert those times to Asia/Karachi
 const karachiStartOfDay = userStartOfDay.clone().tz(karachiTimezone);
 const karachiEndOfDay = userEndOfDay.clone().tz(karachiTimezone);
 
 // Generate time slots for 30-minute intervals
 const thirtyMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 30);
//  console.log('30-Minute Slots:', thirtyMinuteSlots);
 
 // Generate time slots for 15-minute intervals
 const fifteenMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 15);
//  console.log('15-Minute Slots:', fifteenMinuteSlots);

 // Test inner1, convert Back to Users timezone for diabling
 // Convert the generated slots back to the user's timezone
 function convertSlotsToUserTimezone(slots, userTimezone, karachiTimezone) {
     return slots.map(slot => {
         // Combine date and time
         const karachiDateTime = moment.tz(`${slot.appointment_date} ${slot.appointment_time}`, 'YYYY-MM-DD HH:mm:ss', karachiTimezone);
         
         // Convert to user's timezone
         const userDateTime = karachiDateTime.clone().tz(timezone);
         
         // Split back into date and time for the user
         return {
             appointment_date: userDateTime.format('YYYY-MM-DD'),
             appointment_time: userDateTime.format('HH:mm:ss'),
             time_slot_duration: slot.time_slot_duration,
             region: timezone,
             day_of_week: userDateTime.day() // Get the day of the week for the user's timezone
         };
     });
 }
 
 const thirtyMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(thirtyMinuteSlots, timezone, karachiTimezone);
//  console.log('30-Minute Slots in User Timezone:', thirtyMinuteSlotsInUserTimezone);
 
 const fifteenMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(fifteenMinuteSlots, timezone, karachiTimezone);
//  console.log('15-Minute Slots in User Timezone:', fifteenMinuteSlotsInUserTimezone);
 // /Test inner1, convert Back to Users timezone for diabling
 
 
 // Test inner2, Disabling Slots
 // Helper function to format time to HH:mm
 function formatTime(timeString) {
     return moment(timeString, 'HH:mm:ss').format('HH:mm');
 }
 
 // Extract appointment times from slots
 function extractAppointmentTimes(slots) {
     const timesSet = new Set();
     slots.forEach(slot => {
         const formattedTime = formatTime(slot.appointment_time);
         timesSet.add(formattedTime);
     });
     return timesSet;
 }
 
 
 // Extract appointment times
 const disabledoffTimes30min = extractAppointmentTimes(thirtyMinuteSlotsInUserTimezone);
 const disabledoffTimes15min = extractAppointmentTimes(fifteenMinuteSlotsInUserTimezone);
 
 
 // test, putting sets values in 2 hidden fields
 // Assuming you have hidden input fields with IDs 'disabledoff-times-30min' and 'disabledoff-times-15min'
 
 // Convert the Sets to comma-separated strings
 const disabledoffTimes30minString = Array.from(disabledoffTimes30min).join(',');
 const disabledoffTimes15minString = Array.from(disabledoffTimes15min).join(',');
 
 // Get the hidden input elements
 const hiddenInput30min = document.getElementById('disabledoff-times-30min');
 const hiddenInput15min = document.getElementById('disabledoff-times-15min');
 
 // Set the values of the hidden inputs
 if (hiddenInput30min) {
     hiddenInput30min.value = disabledoffTimes30minString;
 }
 if (hiddenInput15min) {
     hiddenInput15min.value = disabledoffTimes15minString;
 }

 
 // /test, putting sets values in 2 hidden fields
 
//  } else {
     const timeSlotButtons = document.querySelectorAll('.qc-time-slot-option');
     function convertTo24HourFormat(time12hr) {
                const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
                const match = time12hr.match(regex);

                if (match) {
                    let hours = parseInt(match[1], 10);
                    const minutes = match[2];
                    const period = match[3].toUpperCase();

                    if (period === 'PM' && hours !== 12) {
                        hours += 12;
                    } else if (period === 'AM' && hours === 12) {
                        hours = 0;
                    }

                    const hours24 = hours.toString().padStart(2, '0');
                    return `${hours24}:${minutes}`;
                }

                return time12hr; // Return original value if not in expected format
            }
            
            
 timeSlotButtons.forEach(function(button) {
 const dataValue = button.getAttribute('data-value');
 const dataValue24hr = convertTo24HourFormat(dataValue);
 
 if (disabledoffTimes30min.has(dataValue24hr)) {
  button.setAttribute('disabled', 'true');
 };
 
 });

 // /Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone
 
// });
}
// /test b1 current date disable slots func

}
regionOptionsDiv.appendChild(div);
});



// Other regions code
    const regionWrapper = document.getElementById('qc-region-wrapper');
    const regionOptions = document.getElementById('qc-region-options');

    // Toggle dropdown visibility
    regionDisplay.addEventListener('click', function() {
        regionOptions.style.display = regionOptions.style.display === 'block' ? 'none' : 'block';
    });

    // Select an option
    document.querySelectorAll('.qc-region-option').forEach(function(option) {
        option.addEventListener('click', function() {
            const selectedValue = this.getAttribute('data-value');
            const regionName = selectedValue.split(' - ')[0];

            regionDisplay.textContent = regionName;
            regionInput.value = selectedValue;
            regionOptions.style.display = 'none';
        });
    });

    // Close dropdown if clicking outside
    document.addEventListener('click', function(e) {
        if (!regionWrapper.contains(e.target)) {
            regionOptions.style.display = 'none';
        }
    });

    // Functionality to adjust width based to options text length - custom dropdown
    function adjustDisplayWidth() {
        const tempSpan = document.createElement('span');
        tempSpan.style.visibility = 'hidden';
        tempSpan.style.whiteSpace = 'nowrap';
        tempSpan.style.font = window.getComputedStyle(regionDisplay).font;
        tempSpan.textContent = regionDisplay.textContent;
        document.body.appendChild(tempSpan);

        regionDisplay.style.width = (tempSpan.offsetWidth + 20) + 'px';
        document.body.removeChild(tempSpan);
    }

    // Adjust width on selection change
    regionDisplay.addEventListener('change', adjustDisplayWidth);
// /other regions code
// /dropdown display

    // Process appointments data here - this one is for DOM loaded, need to add for on click option as well
    var appointmentsData = <?php echo $appointments_json; ?>;

    // Function to extract timezone from region string
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0]; // Extracting 'Africa/Accra' from 'Africa/Accra - GMT+00:00'
    }

    // Function to convert appointment data to user's timezone
    function convertAppointmentToUserTimeZone(appointment, userTimeZone) {
        var originalTimeZone = extractTimeZone(appointment.region);

        // Combine date and time into one string for conversion
        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);

        // Convert the original datetime to the user's timezone
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        // Update appointment details
        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`;
    }

    // Convert all appointments to the user's timezone
    appointmentsData.forEach(function(appointment) {
        convertAppointmentToUserTimeZone(appointment, userTimeZone);
    });

    // console.log("Updated appointmentsData", appointmentsData);

    // Update the hidden input field
    var appointmentsInput = document.getElementById('qc-appointments-data');
    appointmentsInput.value = JSON.stringify(appointmentsData);

// test, disable dates trigger selecting dropdown region, add to update one as well
// Function to update appointments data to user's timezone
function updateAppointmentsToUserTimeZone(userTimeZone) {
    var appointmentsData = <?php echo $appointments_json; ?>;

    // Function to extract timezone from region string
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0]; // Extracting 'Africa/Accra' from 'Africa/Accra - GMT+00:00'
    }

    // Function to convert appointment data to user's timezone
    function convertAppointmentToUserTimeZone(appointment, userTimeZone) {
        var originalTimeZone = extractTimeZone(appointment.region);

        // Combine date and time into one string for conversion
        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);

        // Convert the original datetime to the user's timezone
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        // Update appointment details
        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`;
    }

    // Convert all appointments to the user's timezone
    appointmentsData.forEach(function(appointment) {
        convertAppointmentToUserTimeZone(appointment, userTimeZone);
    });

    // Update the hidden input field
    var appointmentsInput = document.getElementById('qc-appointments-data');
    appointmentsInput.value = JSON.stringify(appointmentsData);
}

// bookmark4----------------
// Attach event listeners to elements with the class 'qc-region-option'
document.querySelectorAll('.qc-region-option').forEach(function(element) {
    element.addEventListener('click', function() {

        // Get the timezone from the clicked element's data-value attribute
        var selectedRegion = element.getAttribute('data-value');
        var userTimeZone = selectedRegion.split(" - ")[0]; // Extracting 'Africa/Accra' from 'Africa/Accra - GMT+00:00'

        // Update appointments data based on the selected timezone
        updateAppointmentsToUserTimeZone(userTimeZone);
    // });
// });

// test, disable slots functionality3, region based
function convertTo24HourFormat(time12hr) {
    const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
    const match = time12hr.match(regex);

    if (match) {
        let hours = parseInt(match[1], 10);
        const minutes = match[2];
        const period = match[3].toUpperCase();

        if (period === 'PM' && hours !== 12) {
            hours += 12;
        } else if (period === 'AM' && hours === 12) {
            hours = 0;
        }

        const hours24 = hours.toString().padStart(2, '0');
        return `${hours24}:${minutes}`;
    }

    return time12hr; // Return original value if not in expected format
}

// -----------------------------------------------------------

var dateStr = document.getElementById('qc-date').value ;
    // Get all buttons with the class 'qc-time-slot-option'
    const timeSlotButtons = document.querySelectorAll('.qc-time-slot-option');

    var timeSlotContainer = jQuery('#qc-time-slot-options');

    // Get and parse the Current Submitted appointments data
    var currentAppointmentsDataInput = document.getElementById('qc-form-data');
    var currentAppointmentsData = currentAppointmentsDataInput.value ? JSON.parse(currentAppointmentsDataInput.value) : [];

// bookmark8, do not directly concatinate, first convert to selected region time date here..
// also update the field with updated data qc-form-data)
// test, bookmark8
if (currentAppointmentsData.length > 0) {

updateAppointmentToSelectedTimeZone(userTimeZone);

function updateAppointmentToSelectedTimeZone(userTimeZone) {
    // Function to extract the timezone from the region string (e.g., 'Africa/Accra - GMT+00:00')
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0]; // Extract 'Africa/Accra' from 'Africa/Accra - GMT+00:00'
    }

    // Function to convert a single appointment to the user's selected timezone
    function convertAppointmentToSelectedTimeZone(appointment, userTimeZone) {
        // Extract the original time zone from the appointment's region
        var originalTimeZone = extractTimeZone(appointment.region);

        // Combine the appointment date and time into one string, and use the original time zone
        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);

        // Convert the original datetime to the user's selected timezone
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        // Update the appointment's date, time, and region with the new timezone data
        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`; // Add the timezone offset, e.g., 'GMT+00:00'
    }

    // Loop through each appointment and update it to the user's timezone
    currentAppointmentsData.forEach(function(appointment) {
        convertAppointmentToSelectedTimeZone(appointment, userTimeZone);
    });

    // Update the hidden input field with the new appointment data
    var appointmentsInput = document.getElementById('qc-form-data');
    appointmentsInput.value = JSON.stringify(currentAppointmentsData); // Use currentAppointmentsData here
}
}
// /test, bookmark8

    // Get and parse the existing appointments data
    var appointmentsDataInput = document.getElementById('qc-appointments-data');
    var appointmentsData = appointmentsDataInput.value ? JSON.parse(appointmentsDataInput.value) : [];

    // Check if there is data in currentAppointmentsData and append it to appointmentsData
    if (currentAppointmentsData.length > 0) {
        // Merge the current appointments data into the existing appointments data
        appointmentsData = appointmentsData.concat(currentAppointmentsData);

        // Remove duplicates if needed
        appointmentsData = appointmentsData.filter((value, index, self) =>
            index === self.findIndex((t) => (
                t.appointment_date === value.appointment_date &&
                t.appointment_time === value.appointment_time &&
                t.time_slot_duration === value.time_slot_duration
            ))
        );
    }

    // Now appointmentsData contains the updated data
    // Track which times need to be disabled
    const disabledTimes15min = new Set();
    const disabledTimes30min = new Set();
    const disabledTimes = new Set();

    const timeSlotsDuration = [];

    // Loop through appointments to collect times to disable
    appointmentsData.forEach(appointment => {
        if (appointment.appointment_date === dateStr) {

            if (appointment.time_slot_duration === "30min") {

                // Extract hours and minutes from appointment_time
                const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
                disabledTimes30min.add(appointmentTime24hr);

            } else if (appointment.time_slot_duration === "15min") {

                const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
                disabledTimes15min.add(appointmentTime24hr);

            }

            // Extract hours and minutes from appointment_time
            const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
            disabledTimes.add(appointmentTime24hr);

            timeSlotsDuration.push(appointment.time_slot_duration);

        }

    });

    // Add 15 minutes to each time in disabledTimes and add it to disabledTimes2[#test]
    // Create a new set to hold both original and 15-min added times
    const disabledTimes30min2 = new Set(disabledTimes30min);

    // Add 15 minutes to each time in `disabledTimes` and add it to `disabledTimes2`
    disabledTimes30min.forEach(time => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(':').map(Number);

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
        const updatedTime = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

        // Add the updated time to `disabledTimes2`
        disabledTimes30min2.add(updatedTime);
    });

    // Create a new set to store the modified times
    const disabledTimes15min2 = new Set();

    // Loop through each time in `disabledTimes15min`
    disabledTimes15min.forEach(time => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(':').map(Number);

        // Check if minutes are either 15 or 45
        if (minutes === 15 || minutes === 45) {
            // Subtract 15 minutes
            minutes -= 15;

        }

        // Format the updated time back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

        // Add the modified time to `disabledTimes15min2`
        disabledTimes15min2.add(updatedTime);
    });

    var interval = jQuery("#qc-interval").val();

    if (timeSlotsDuration.length != 0) {

        if (interval === "15min") {

            // alert(interval);
            timeSlotsDuration.forEach(timeSlotsDurationSingle => {
                // timeSlotContainer.empty();
                if (timeSlotsDurationSingle === "15min") {
                    timeSlotButtons.forEach(function(button) {

                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);

                        // const slot24hr = convertTo24HourFormat(slot);
                        if (disabledTimes15min.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes30min2.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');

                            }
                        }
                    });

                } else if (timeSlotsDurationSingle === "30min") {

                    timeSlotButtons.forEach(function(button) {

                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);

                        if (disabledTimes30min2.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes15min.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                }
            });

        } else {

            timeSlotsDuration.forEach(timeSlotsDurationSingle => {
                // timeSlotContainer.empty();
                if (timeSlotsDurationSingle === "15min") {
                    timeSlotButtons.forEach(function(button) {
                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);
                        if (disabledTimes15min2.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes30min.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                } else if (timeSlotsDurationSingle === "30min") {
                    timeSlotButtons.forEach(function(button) {
                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);
                        if (disabledTimes30min.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes15min2.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                }

            });
        }

    } else {
        timeSlotButtons.forEach(function(button) {
            const dataValue = button.getAttribute('data-value');
            const dataValue24hr = convertTo24HourFormat(dataValue);
            button.removeAttribute('disabled');
        });
    }
// /test, disable slots functionality3, region based

// TEST (CURRENT) *This is for api, moment has seperate, 
// Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone---

const offDaysString = document.getElementById('qc-days-off-data').value.trim(); // Get the value and trim any extra whitespace

// Check if offDaysString is empty, if so set userOffDays to an empty array
const userOffDays = offDaysString ? offDaysString.split(',').map(Number) : [];

// Function to map the off days from user format (0=Monday, 6=Sunday) to Moment.js format (0=Sunday, 6=Saturday)
const mappedOffDays = userOffDays.map(day => {
    return (day + 1) % 7; // Shift by one, so 5 becomes 6 (Saturday), and 6 becomes 0 (Sunday)
});

// console.log('Mapped Off Days:', mappedOffDays);

// Off dates Functionality
const adminOffDatesVal = document.getElementById('qc-off-dates').value.trim();

// Split the string by commas to separate each date-value pair
const adminOffDatesArr = adminOffDatesVal ? adminOffDatesVal.split(',').map(pair => pair.split(':')[0]) : [];

function generateTimeSlots(startTime, endTime, durationMinutes) {
    const slots = [];
    let currentTime = startTime.clone(); // Clone to avoid modifying original startTime
    const end = endTime.clone(); // Clone to avoid modifying original endTime
    const timeSlotDuration = moment.duration(durationMinutes, 'minutes');

    while (currentTime.isBefore(end)) {
        const slotStart = currentTime.clone().format('YYYY-MM-DD');
        const slotEnd = currentTime.clone().format('HH:mm:ss');
        
        const dayOfWeek = moment(slotStart).day(); // 0 = Sunday, 6 = Saturday

        // Check if the current dayOfWeek is in the mappedOffDays array
        // if (mappedOffDays.includes(dayOfWeek)) {
            if ((mappedOffDays.length > 0 && mappedOffDays.includes(dayOfWeek)) || adminOffDatesArr.includes(slotStart)) {
            // Add the current time slot
            slots.push({
                appointment_date: slotStart,
                appointment_time: slotEnd,
                time_slot_duration: `${durationMinutes}min`,
                region: 'Asia/Karachi - +05:00',
                day_of_week: dayOfWeek // Add the day of the week
            });
        }

        currentTime.add(timeSlotDuration); // Move to the next slot
    }

    return slots;
}

// Extract values from the hidden inputs
// bookmark2

// bookmark4
// below code is used twice, one inside geo api, second moment
const todayDateVal = document.getElementById('qc-current-date-api-or-moment').value;
const todayDate = todayDateVal.split(' ')[0]; // Splits at the space and takes the first part (date)

let datesInUse = todayDate;


const selectedDate = document.getElementById('qc-date').value;

if(selectedDate){
    datesInUse = selectedDate;
}

const userTimezone = document.getElementById('qc-region').value.split(' ')[0]; // User timezone
const karachiTimezone = 'Asia/Karachi';

// Convert the selected date to the start and end times (12:00 AM to 11:59 PM) in the user's timezone
const userStartOfDay = moment.tz(datesInUse, userTimezone).startOf('day');
const userEndOfDay = moment.tz(datesInUse, userTimezone).endOf('day');

// Convert those times to Asia/Karachi
const karachiStartOfDay = userStartOfDay.clone().tz(karachiTimezone);
const karachiEndOfDay = userEndOfDay.clone().tz(karachiTimezone);

// Generate time slots for 30-minute intervals
const thirtyMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 30);

// Generate time slots for 15-minute intervals
const fifteenMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 15);


// ---------------Test inner1, convert Back to Users timezone for diabling-------------------------
// Convert the generated slots back to the user's timezone
function convertSlotsToUserTimezone(slots, userTimezone, karachiTimezone) {
    return slots.map(slot => {
        // Combine date and time
        const karachiDateTime = moment.tz(`${slot.appointment_date} ${slot.appointment_time}`, 'YYYY-MM-DD HH:mm:ss', karachiTimezone);
        
        // Convert to user's timezone
        const userDateTime = karachiDateTime.clone().tz(userTimezone);
        
        // Split back into date and time for the user
        return {
            appointment_date: userDateTime.format('YYYY-MM-DD'),
            appointment_time: userDateTime.format('HH:mm:ss'),
            time_slot_duration: slot.time_slot_duration,
            region: userTimezone,
            day_of_week: userDateTime.day() // Get the day of the week for the user's timezone
        };
    });
}

const thirtyMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(thirtyMinuteSlots, userTimezone, karachiTimezone);

const fifteenMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(fifteenMinuteSlots, userTimezone, karachiTimezone);
// /Test inner1, convert Back to Users timezone for diabling


// Test inner2, Disabling Slots

// Helper function to format time to HH:mm
function formatTime(timeString) {
    return moment(timeString, 'HH:mm:ss').format('HH:mm');
}

// Extract appointment times from slots
function extractAppointmentTimes(slots) {
    const timesSet = new Set();
    slots.forEach(slot => {
        const formattedTime = formatTime(slot.appointment_time);
        timesSet.add(formattedTime);
    });
    return timesSet;
}

// Extract appointment times
const disabledoffTimes30min = extractAppointmentTimes(thirtyMinuteSlotsInUserTimezone);
const disabledoffTimes15min = extractAppointmentTimes(fifteenMinuteSlotsInUserTimezone);


// test, putting sets values in 2 hidden fields
// Assuming you have hidden input fields with IDs 'disabledoff-times-30min' and 'disabledoff-times-15min'

// Convert the Sets to comma-separated strings
const disabledoffTimes30minString = Array.from(disabledoffTimes30min).join(',');
const disabledoffTimes15minString = Array.from(disabledoffTimes15min).join(',');

// Get the hidden input elements
const hiddenInput30min = document.getElementById('disabledoff-times-30min');
const hiddenInput15min = document.getElementById('disabledoff-times-15min');

// Set the values of the hidden inputs
if (hiddenInput30min) {
    hiddenInput30min.value = disabledoffTimes30minString;
}
if (hiddenInput15min) {
    hiddenInput15min.value = disabledoffTimes15minString;
}


// /test, putting sets values in 2 hidden fields


if (interval === "15min") {

timeSlotButtons.forEach(function(button) {
const dataValue = button.getAttribute('data-value');
const dataValue24hr = convertTo24HourFormat(dataValue);

if (disabledoffTimes15min.has(dataValue24hr)) {
 button.setAttribute('disabled', 'true');

};

});

} else {

timeSlotButtons.forEach(function(button) {
const dataValue = button.getAttribute('data-value');
const dataValue24hr = convertTo24HourFormat(dataValue);

if (disabledoffTimes30min.has(dataValue24hr)) {
 button.setAttribute('disabled', 'true');

};

});

}

// /Test inner2, Disabling Slots

// /Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone
// /TEST *This is for api, moment has same below

});
});
// test, disable dates trigger selecting dropdown region, add to update one as well

});

    }, function(error) {
        // Handle errors, e.g., user denied geolocation access
        console.error("Error getting location: " + error.message);
        // console.log("Using fallback timezone: " + userTimeZone);
        // Process appointments data with the default userTimeZone
        updateAppointmentsData(userTimeZone);
    });
} else {
    // Handle case where geolocation is not supported
    console.log("Geolocation is not supported by this browser.");
    // console.log("Using fallback timezone: " + userTimeZone);

    // Process appointments data with the default userTimeZone
    updateAppointmentsData(userTimeZone);
}
// bookmark4
// Function to update appointments data
function updateAppointmentsData(userTimeZone) {
    // moment block
    // Dropdown display
    // Get timezone names from Moment.js
    var timezones = moment.tz.names();
    var regionOptionsDiv = document.getElementById('qc-region-options');
    var regionDisplay = document.getElementById('qc-region-display');
    var regionInput = document.getElementById('qc-region');

    // Iterate over timezones and create dropdown options
    timezones.forEach(function(tz) {
        var offset = moment.tz(tz).format('Z'); // Get timezone offset
        var formattedOffset = offset.startsWith('+') ? `GMT${offset}` : `GMT${offset}`;

        // Extract the last part of the timezone after the last "/"
        var cityName = tz.split('/').pop(); // Get the last part after "/"

        // Label with actual HTML tags
        var label = `${tz}<span id="region-dropdown-selected-extra"> ${formattedOffset}) ${cityName} ${offset}</span>`;

        var div = document.createElement('div');
        div.className = 'qc-region-option';
        div.setAttribute('data-value', `${tz} - ${formattedOffset}`);
        div.innerHTML = label; // Use innerHTML to include HTML tags

        // Check if the timezone matches the user's current timezone
        if (tz === userTimeZone) {
            div.classList.add('selected');
            regionDisplay.innerHTML = label; // Ensure HTML tags are rendered correctly
            regionInput.value = `${tz} - ${formattedOffset}`; // Set the value of the input


// test, c1, moment based user timezone current date disable slots 

const timezone = regionInput.value.split(' - ')[0];

    // Get the current date in the extracted timezone using moment-timezone
    const moment_currentDate = moment.tz(timezone).format('YYYY-MM-DD HH:mm:ss');

    // Output the current date in the specified timezone
    // console.log(`Current date in ${timezone}: ${moment_currentDate}`);

    // Store the currentDate in the hidden input field
    document.getElementById('qc-current-date-api-or-moment').value = moment_currentDate;

// /test b1 current date disable slots func

// test b1 current date disable slots func
const userSelectedDate = document.getElementById('qc-date').value;
 // Function to generate time slots
const offDaysString = document.getElementById('qc-days-off-data').value.trim(); // Get the value and trim any extra whitespace

// Check if offDaysString is empty, if so set userOffDays to an empty array
const userOffDays = offDaysString ? offDaysString.split(',').map(Number) : [];

 // Function to map the off days from user format (0=Monday, 6=Sunday) to Moment.js format (0=Sunday, 6=Saturday)
 const mappedOffDays = userOffDays.map(day => {
     return (day + 1) % 7; // Shift by one, so 5 becomes 6 (Saturday), and 6 becomes 0 (Sunday)
 });
 
 

// Off dates Functionality
const adminOffDatesVal = document.getElementById('qc-off-dates').value.trim();

// Split the string by commas to separate each date-value pair
const adminOffDatesArr = adminOffDatesVal ? adminOffDatesVal.split(',').map(pair => pair.split(':')[0]) : [];



if(!userSelectedDate && (mappedOffDays || adminOffDatesArr)){

 function generateTimeSlots(startTime, endTime, durationMinutes) {
     const slots = [];
     let currentTime = startTime.clone(); // Clone to avoid modifying original startTime
     const end = endTime.clone(); // Clone to avoid modifying original endTime
     const timeSlotDuration = moment.duration(durationMinutes, 'minutes');
 
     while (currentTime.isBefore(end)) {
         const slotStart = currentTime.clone().format('YYYY-MM-DD');
         const slotEnd = currentTime.clone().format('HH:mm:ss');
         
         const dayOfWeek = moment(slotStart).day(); // 0 = Sunday, 6 = Saturday
 
         // Check if the current dayOfWeek is in the mappedOffDays array
        //  if (mappedOffDays.includes(dayOfWeek)) {
            if ((mappedOffDays.length > 0 && mappedOffDays.includes(dayOfWeek)) || adminOffDatesArr.includes(slotStart)) {
             // Add the current time slot
             slots.push({
                 appointment_date: slotStart,
                 appointment_time: slotEnd,
                 time_slot_duration: `${durationMinutes}min`,
                 region: 'Asia/Karachi - +05:00',
                 day_of_week: dayOfWeek // Add the day of the week
             });
         }
 
         currentTime.add(timeSlotDuration); // Move to the next slot
     }
 
     return slots;
 }
 
 
 
 // Extract values from the hidden inputs
const karachiTimezone = 'Asia/Karachi';

 // Convert the selected date to the start and end times (12:00 AM to 11:59 PM) in the user's timezone
 const userStartOfDay = moment.tz(moment_currentDate, timezone).startOf('day');
 const userEndOfDay = moment.tz(moment_currentDate, timezone).endOf('day');
 
 // Convert those times to Asia/Karachi
 const karachiStartOfDay = userStartOfDay.clone().tz(karachiTimezone);
 const karachiEndOfDay = userEndOfDay.clone().tz(karachiTimezone);
 
 // Generate time slots for 30-minute intervals
 const thirtyMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 30);
 
 // Generate time slots for 15-minute intervals
 const fifteenMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 15);

 // Test inner1, convert Back to Users timezone for diabling
 // Convert the generated slots back to the user's timezone
 function convertSlotsToUserTimezone(slots, userTimezone, karachiTimezone) {
     return slots.map(slot => {
         // Combine date and time
         const karachiDateTime = moment.tz(`${slot.appointment_date} ${slot.appointment_time}`, 'YYYY-MM-DD HH:mm:ss', karachiTimezone);
         
         // Convert to user's timezone
         const userDateTime = karachiDateTime.clone().tz(timezone);
         
         // Split back into date and time for the user
         return {
             appointment_date: userDateTime.format('YYYY-MM-DD'),
             appointment_time: userDateTime.format('HH:mm:ss'),
             time_slot_duration: slot.time_slot_duration,
             region: timezone,
             day_of_week: userDateTime.day() // Get the day of the week for the user's timezone
         };
     });
 }
 
 const thirtyMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(thirtyMinuteSlots, timezone, karachiTimezone);
 
 const fifteenMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(fifteenMinuteSlots, timezone, karachiTimezone);
 // /Test inner1, convert Back to Users timezone for diabling
 // /Test inner2, Disabling Slots
 
 
 // Helper function to format time to HH:mm
 function formatTime(timeString) {
     return moment(timeString, 'HH:mm:ss').format('HH:mm');
 }
 
 // Extract appointment times from slots
 function extractAppointmentTimes(slots) {
     const timesSet = new Set();
     slots.forEach(slot => {
         const formattedTime = formatTime(slot.appointment_time);
         timesSet.add(formattedTime);
     });
     return timesSet;
 }
 
 // Extract appointment times
 const disabledoffTimes30min = extractAppointmentTimes(thirtyMinuteSlotsInUserTimezone);
 const disabledoffTimes15min = extractAppointmentTimes(fifteenMinuteSlotsInUserTimezone);
 
 
 // test, putting sets values in 2 hidden fields
 // Assuming you have hidden input fields with IDs 'disabledoff-times-30min' and 'disabledoff-times-15min'
 
 // Convert the Sets to comma-separated strings
 const disabledoffTimes30minString = Array.from(disabledoffTimes30min).join(',');
 const disabledoffTimes15minString = Array.from(disabledoffTimes15min).join(',');
 
 // Get the hidden input elements
 const hiddenInput30min = document.getElementById('disabledoff-times-30min');
 const hiddenInput15min = document.getElementById('disabledoff-times-15min');
 
 // Set the values of the hidden inputs
 if (hiddenInput30min) {
     hiddenInput30min.value = disabledoffTimes30minString;
 }
 if (hiddenInput15min) {
     hiddenInput15min.value = disabledoffTimes15minString;
 }

 // /test, putting sets values in 2 hidden fields
 
//  } else {
const timeSlotButtons = document.querySelectorAll('.qc-time-slot-option');
function convertTo24HourFormat(time12hr) {
    const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
    const match = time12hr.match(regex);

    if (match) {
        let hours = parseInt(match[1], 10);
        const minutes = match[2];
        const period = match[3].toUpperCase();

        if (period === 'PM' && hours !== 12) {
            hours += 12;
        } else if (period === 'AM' && hours === 12) {
            hours = 0;
        }

        const hours24 = hours.toString().padStart(2, '0');
        return `${hours24}:${minutes}`;
    }

    return time12hr; // Return original value if not in expected format
}
            
   
 timeSlotButtons.forEach(function(button) {
 const dataValue = button.getAttribute('data-value');
 const dataValue24hr = convertTo24HourFormat(dataValue);
 
 if (disabledoffTimes30min.has(dataValue24hr)) {
  button.setAttribute('disabled', 'true');
 };
 
 });

 // /Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone
 
// });
}
// /test c1 current date disable slots func

// test, c1, moment based user timezone current date disable slots 

}
    regionOptionsDiv.appendChild(div);
});

    // Other regions code
    const regionWrapper = document.getElementById('qc-region-wrapper');
    const regionOptions = document.getElementById('qc-region-options');

    // Toggle dropdown visibility
    regionDisplay.addEventListener('click', function() {
        regionOptions.style.display = regionOptions.style.display === 'block' ? 'none' : 'block';
    });

    // Select an option
    document.querySelectorAll('.qc-region-option').forEach(function(option) {
        option.addEventListener('click', function() {
            const selectedValue = this.getAttribute('data-value');
            // regionDisplay.textContent = this.textContent;
            const regionName = selectedValue.split(' - ')[0];

            regionDisplay.textContent = regionName;
            regionInput.value = selectedValue;
            regionOptions.style.display = 'none';
        });
    });

    // Close dropdown if clicking outside
    document.addEventListener('click', function(e) {
        if (!regionWrapper.contains(e.target)) {
            regionOptions.style.display = 'none';
        }
    });

    // Functionality to adjust width based to options text length - custom dropdown
    function adjustDisplayWidth() {
        const tempSpan = document.createElement('span');
        tempSpan.style.visibility = 'hidden';
        tempSpan.style.whiteSpace = 'nowrap';
        tempSpan.style.font = window.getComputedStyle(regionDisplay).font;
        tempSpan.textContent = regionDisplay.textContent;
        document.body.appendChild(tempSpan);

        regionDisplay.style.width = (tempSpan.offsetWidth + 20) + 'px';
        document.body.removeChild(tempSpan);
    }

    // Adjust width on selection change
    regionDisplay.addEventListener('change', adjustDisplayWidth);
// other regions code
// dropdown display

    var appointmentsData = <?php echo $appointments_json; ?>;

    // Function to extract timezone from region string
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0];
    }

    // Function to convert appointment data to user's timezone
    function convertAppointmentToUserTimeZone(appointment, userTimeZone) {
        var originalTimeZone = extractTimeZone(appointment.region);

        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`;
    }

    appointmentsData.forEach(function(appointment) {
        convertAppointmentToUserTimeZone(appointment, userTimeZone);
    });

    var appointmentsInput = document.getElementById('qc-appointments-data');
    appointmentsInput.value = JSON.stringify(appointmentsData);

// Test, disable dates trigger selecting dropdown region, add to update one as well
// Function to update appointments data to user's timezone
function updateAppointmentsToUserTimeZone(userTimeZone) {
    var appointmentsData = <?php echo $appointments_json; ?>;

    // Function to extract timezone from region string
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0]; // Extracting 'Africa/Accra' from 'Africa/Accra - GMT+00:00'
    }

    // Function to convert appointment data to user's timezone
    function convertAppointmentToUserTimeZone(appointment, userTimeZone) {
        var originalTimeZone = extractTimeZone(appointment.region);

        // Combine date and time into one string for conversion
        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);

        // Convert the original datetime to the user's timezone
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        // Update appointment details
        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`;
    }

    // Convert all appointments to the user's timezone
    appointmentsData.forEach(function(appointment) {
        convertAppointmentToUserTimeZone(appointment, userTimeZone);
    });


    // Update the hidden input field
    var appointmentsInput = document.getElementById('qc-appointments-data');
    appointmentsInput.value = JSON.stringify(appointmentsData);
}

// bookmark4
// Attach event listeners to elements with the class 'qc-region-option'
document.querySelectorAll('.qc-region-option').forEach(function(element) {
    element.addEventListener('click', function() {
        // alert("hello");
        // Get the timezone from the clicked element's data-value attribute
        var selectedRegion = element.getAttribute('data-value');
        var userTimeZone = selectedRegion.split(" - ")[0]; // Extracting 'Africa/Accra' from 'Africa/Accra - GMT+00:00'

        // Update appointments data based on the selected timezone
        updateAppointmentsToUserTimeZone(userTimeZone);
    // });
// });

// test, disable slots functionality3, region based
// taken from on date change, some changes

function convertTo24HourFormat(time12hr) {
    const regex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
    const match = time12hr.match(regex);

    if (match) {
        let hours = parseInt(match[1], 10);
        const minutes = match[2];
        const period = match[3].toUpperCase();

        if (period === 'PM' && hours !== 12) {
            hours += 12;
        } else if (period === 'AM' && hours === 12) {
            hours = 0;
        }

        const hours24 = hours.toString().padStart(2, '0');
        return `${hours24}:${minutes}`;
    }

    return time12hr; // Return original value if not in expected format
}

// -----------------------------

var dateStr = document.getElementById('qc-date').value ;
// Get all buttons with the class 'qc-time-slot-option'
const timeSlotButtons = document.querySelectorAll('.qc-time-slot-option');

var timeSlotContainer = jQuery('#qc-time-slot-options');

// Get and parse the Current Submitted appointments data
var currentAppointmentsDataInput = document.getElementById('qc-form-data');
var currentAppointmentsData = currentAppointmentsDataInput.value ? JSON.parse(currentAppointmentsDataInput.value) : [];

// bookmark8, do not directly concatinate, first convert to selected region time date here
// also update the field with updated data qc-form-data)
// test, bookmark8
if (currentAppointmentsData.length > 0) {

updateAppointmentToSelectedTimeZone(userTimeZone);

function updateAppointmentToSelectedTimeZone(userTimeZone) {
    // Function to extract the timezone from the region string (e.g., 'Africa/Accra - GMT+00:00')
    function extractTimeZone(regionString) {
        return regionString.split(" - ")[0]; // Extract 'Africa/Accra' from 'Africa/Accra - GMT+00:00'
    }

    // Function to convert a single appointment to the user's selected timezone
    function convertAppointmentToSelectedTimeZone(appointment, userTimeZone) {
        // Extract the original time zone from the appointment's region
        var originalTimeZone = extractTimeZone(appointment.region);

        // Combine the appointment date and time into one string, and use the original time zone
        var originalDateTime = moment.tz(`${appointment.appointment_date} ${appointment.appointment_time}`, originalTimeZone);

        // Convert the original datetime to the user's selected timezone
        var convertedDateTime = originalDateTime.clone().tz(userTimeZone);

        // Update the appointment's date, time, and region with the new timezone data
        appointment.appointment_date = convertedDateTime.format('YYYY-MM-DD');
        appointment.appointment_time = convertedDateTime.format('HH:mm:ss');
        appointment.region = `${userTimeZone} - ${convertedDateTime.format('Z')}`; // Add the timezone offset, e.g., 'GMT+00:00'
    }

    // Loop through each appointment and update it to the user's timezone
    currentAppointmentsData.forEach(function(appointment) {
        convertAppointmentToSelectedTimeZone(appointment, userTimeZone);
    });

    // Update the hidden input field with the new appointment data
    var appointmentsInput = document.getElementById('qc-form-data');
    appointmentsInput.value = JSON.stringify(currentAppointmentsData); // Use currentAppointmentsData here

}
}
// /test, bookmark8

    // Get and parse the existing appointments data
    var appointmentsDataInput = document.getElementById('qc-appointments-data');
    var appointmentsData = appointmentsDataInput.value ? JSON.parse(appointmentsDataInput.value) : [];

    // Check if there is data in currentAppointmentsData and append it to appointmentsData
    if (currentAppointmentsData.length > 0) {
        // Merge the current appointments data into the existing appointments data
        appointmentsData = appointmentsData.concat(currentAppointmentsData);

        // Remove duplicates if needed
        appointmentsData = appointmentsData.filter((value, index, self) =>
            index === self.findIndex((t) => (
                t.appointment_date === value.appointment_date &&
                t.appointment_time === value.appointment_time &&
                t.time_slot_duration === value.time_slot_duration
            ))
        );
    }

    // Now appointmentsData contains the updated data
    // Track which times need to be disabled
    const disabledTimes15min = new Set();
    const disabledTimes30min = new Set();
    const disabledTimes = new Set();

    const timeSlotsDuration = [];

    // Loop through appointments to collect times to disable
    appointmentsData.forEach(appointment => {
        if (appointment.appointment_date === dateStr) {

            if (appointment.time_slot_duration === "30min") {

                // Extract hours and minutes from appointment_time
                const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
                disabledTimes30min.add(appointmentTime24hr);

            } else if (appointment.time_slot_duration === "15min") {

                const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
                disabledTimes15min.add(appointmentTime24hr);

            }

            // Extract hours and minutes from appointment_time
            const appointmentTime24hr = appointment.appointment_time.split(':').slice(0, 2).join(':');
            disabledTimes.add(appointmentTime24hr);

            timeSlotsDuration.push(appointment.time_slot_duration);
        }

    });

    // Add 15 minutes to each time in disabledTimes and add it to disabledTimes2[#test]
    // Create a new set to hold both original and 15-min added times
    const disabledTimes30min2 = new Set(disabledTimes30min);

    // Add 15 minutes to each time in `disabledTimes` and add it to `disabledTimes2`
    disabledTimes30min.forEach(time => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(':').map(Number);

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
        const updatedTime = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

        // Add the updated time to `disabledTimes2`
        disabledTimes30min2.add(updatedTime);
    });

    // Create a new set to store the modified times
    const disabledTimes15min2 = new Set();

    // Loop through each time in `disabledTimes15min`
    disabledTimes15min.forEach(time => {
        // Split the time into hours and minutes
        let [hours, minutes] = time.split(':').map(Number);

        // Check if minutes are either 15 or 45
        if (minutes === 15 || minutes === 45) {
            // Subtract 15 minutes
            minutes -= 15;

        }

        // Format the updated time back to 'HH:mm'
        const updatedTime = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

        // Add the modified time to `disabledTimes15min2`
        disabledTimes15min2.add(updatedTime);
    });

    var interval = jQuery("#qc-interval").val();

    if (timeSlotsDuration.length != 0) {

        if (interval === "15min") {

            // alert(interval);
            timeSlotsDuration.forEach(timeSlotsDurationSingle => {
                // timeSlotContainer.empty();
                if (timeSlotsDurationSingle === "15min") {
                    timeSlotButtons.forEach(function(button) {
                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);
                        if (disabledTimes15min.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes30min2.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                } else if (timeSlotsDurationSingle === "30min") {
                    timeSlotButtons.forEach(function(button) {

                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);

                        if (disabledTimes30min2.has(dataValue24hr)) {

                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes15min.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                }
            });

        } else {
            timeSlotsDuration.forEach(timeSlotsDurationSingle => {
                if (timeSlotsDurationSingle === "15min") {
                    timeSlotButtons.forEach(function(button) {
                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);
                        if (disabledTimes15min2.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes30min.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');
                            }
                        }
                    });

                } else if (timeSlotsDurationSingle === "30min") {
                    // console.log(timeSlotsDurationSingle);
                    timeSlotButtons.forEach(function(button) {
                        const dataValue = button.getAttribute('data-value');
                        const dataValue24hr = convertTo24HourFormat(dataValue);
                        if (disabledTimes30min.has(dataValue24hr)) {
                            button.setAttribute('disabled', 'true');
                        } else {
                            if (!disabledTimes15min2.has(dataValue24hr)) {
                                button.removeAttribute('disabled');
                            } else {
                                button.setAttribute('disabled', 'true');

                            }
                        }
                    });
                }

            });
        }

    } else {
        // timeSlotContainer.empty();
        timeSlotButtons.forEach(function(button) {

            const dataValue = button.getAttribute('data-value');
            const dataValue24hr = convertTo24HourFormat(dataValue);

            button.removeAttribute('disabled');

        });
    }

// bookmark4

// /test, disable slots functionality3, region based

//  TEST, Region triggered Disbale days/Days Part-b If geo api not allowed ie MOMENT

// Test, Functionality to Off Days and Dates TimeSlots acco to user Asia/Karachi, translated to users timezone
// Test, Extra code, no need, functions already defnined above WORKING HERE AS WELL, In  geo api LIVE block
const offDaysString = document.getElementById('qc-days-off-data').value.trim(); // Get the value and trim any extra whitespace

// Check if offDaysString is empty, if so set userOffDays to an empty array
const userOffDays = offDaysString ? offDaysString.split(',').map(Number) : [];

// Function to map the off days from user format (0=Monday, 6=Sunday) to Moment.js format (0=Sunday, 6=Saturday)
const mappedOffDays = userOffDays.map(day => {
    return (day + 1) % 7; // Shift by one, so 5 becomes 6 (Saturday), and 6 becomes 0 (Sunday)
});


// Off dates Functionality
const adminOffDatesVal = document.getElementById('qc-off-dates').value.trim();

// Split the string by commas to separate each date-value pair
const adminOffDatesArr = adminOffDatesVal ? adminOffDatesVal.split(',').map(pair => pair.split(':')[0]) : [];

function generateTimeSlots(startTime, endTime, durationMinutes) {
    const slots = [];
    let currentTime = startTime.clone(); // Clone to avoid modifying original startTime
    const end = endTime.clone(); // Clone to avoid modifying original endTime
    const timeSlotDuration = moment.duration(durationMinutes, 'minutes');

    while (currentTime.isBefore(end)) {
        const slotStart = currentTime.clone().format('YYYY-MM-DD');
        const slotEnd = currentTime.clone().format('HH:mm:ss');
        
        const dayOfWeek = moment(slotStart).day(); // 0 = Sunday, 6 = Saturday

        // Check if the current dayOfWeek is in the mappedOffDays array
        // if (mappedOffDays.includes(dayOfWeek)) {
            if ((mappedOffDays.length > 0 && mappedOffDays.includes(dayOfWeek)) || adminOffDatesArr.includes(slotStart)) {
            // Add the current time slot
            slots.push({
                appointment_date: slotStart,
                appointment_time: slotEnd,
                time_slot_duration: `${durationMinutes}min`,
                region: 'Asia/Karachi - +05:00',
                day_of_week: dayOfWeek // Add the day of the week
            });
        }

        currentTime.add(timeSlotDuration); // Move to the next slot
    }

    return slots;
}

// Extract values from the hidden inputs
const todayDateVal = document.getElementById('qc-current-date-api-or-moment').value;
const todayDate = todayDateVal.split(' ')[0]; // Splits at the space and takes the first part (date)

let datesInUse = todayDate;

const selectedDate = document.getElementById('qc-date').value;

if(selectedDate){
    datesInUse = selectedDate;
    // console.log("user Selected Date in use", datesInUse); 
}
// const selectedDate = document.getElementById('qc-date').value;
const userTimezone = document.getElementById('qc-region').value.split(' ')[0]; // User timezone
const karachiTimezone = 'Asia/Karachi';

// Convert the selected date to the start and end times (12:00 AM to 11:59 PM) in the user's timezone
const userStartOfDay = moment.tz(datesInUse, userTimezone).startOf('day');
const userEndOfDay = moment.tz(datesInUse, userTimezone).endOf('day');

// Convert those times to Asia/Karachi
const karachiStartOfDay = userStartOfDay.clone().tz(karachiTimezone);
const karachiEndOfDay = userEndOfDay.clone().tz(karachiTimezone);

// Generate time slots for 30-minute intervals
const thirtyMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 30);

// Generate time slots for 15-minute intervals
const fifteenMinuteSlots = generateTimeSlots(karachiStartOfDay, karachiEndOfDay, 15);

// Test inner1, convert Back to Users timezone for diabling
// Convert the generated slots back to the user's timezone
function convertSlotsToUserTimezone(slots, userTimezone, karachiTimezone) {
    return slots.map(slot => {
        // Combine date and time
        const karachiDateTime = moment.tz(`${slot.appointment_date} ${slot.appointment_time}`, 'YYYY-MM-DD HH:mm:ss', karachiTimezone);
        
        // Convert to user's timezone
        const userDateTime = karachiDateTime.clone().tz(userTimezone);
        
        // Split back into date and time for the user
        return {
            appointment_date: userDateTime.format('YYYY-MM-DD'),
            appointment_time: userDateTime.format('HH:mm:ss'),
            time_slot_duration: slot.time_slot_duration,
            region: userTimezone,
            day_of_week: userDateTime.day() // Get the day of the week for the user's timezone
        };
    });
}

const thirtyMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(thirtyMinuteSlots, userTimezone, karachiTimezone);

const fifteenMinuteSlotsInUserTimezone = convertSlotsToUserTimezone(fifteenMinuteSlots, userTimezone, karachiTimezone);
// /Test inner1, convert Back to Users timezone for diabling

// /Test, Extra code, no need, functions already defnined above WORKING HERE AS WELL, In  geo api LIVE block-----------------------------------------


// Test inner2, Disabling Slots

// Helper function to format time to HH:mm
function formatTime(timeString) {
    return moment(timeString, 'HH:mm:ss').format('HH:mm');
}

// Extract appointment times from slots
function extractAppointmentTimes(slots) {
    const timesSet = new Set();
    slots.forEach(slot => {
        const formattedTime = formatTime(slot.appointment_time);
        timesSet.add(formattedTime);
    });
    return timesSet;
}

// Extract appointment times
const disabledoffTimes30min = extractAppointmentTimes(thirtyMinuteSlotsInUserTimezone);
const disabledoffTimes15min = extractAppointmentTimes(fifteenMinuteSlotsInUserTimezone);


// test, putting sets values in 2 hidden fields
// Assuming you have hidden input fields with IDs 'disabledoff-times-30min' and 'disabledoff-times-15min'

// Convert the Sets to comma-separated strings
const disabledoffTimes30minString = Array.from(disabledoffTimes30min).join(',');
const disabledoffTimes15minString = Array.from(disabledoffTimes15min).join(',');

// Get the hidden input elements
const hiddenInput30min = document.getElementById('disabledoff-times-30min');
const hiddenInput15min = document.getElementById('disabledoff-times-15min');

// Set the values of the hidden inputs
if (hiddenInput30min) {
    hiddenInput30min.value = disabledoffTimes30minString;
}
if (hiddenInput15min) {
    hiddenInput15min.value = disabledoffTimes15minString;
}

// /test, putting sets values in 2 hidden fields

// /Test2, Extra code, no need, functions already defnined above WORKING HERE AS WELL, In  geo api LIVE block-----------------------------------------

if (interval === "15min") {

    timeSlotButtons.forEach(function(button) {
const dataValue = button.getAttribute('data-value');
const dataValue24hr = convertTo24HourFormat(dataValue);


if (disabledoffTimes15min.has(dataValue24hr)) {
 button.setAttribute('disabled', 'true');

};

});

} else {

timeSlotButtons.forEach(function(button) {
const dataValue = button.getAttribute('data-value');
const dataValue24hr = convertTo24HourFormat(dataValue);

if (disabledoffTimes30min.has(dataValue24hr)) {
 button.setAttribute('disabled', 'true');

};

});

}

// /Test2, Extra code, no need, functions already defnined above WORKING HERE AS WELL, In  geo api LIVE block-----------------------------------------

// /TEST Region triggered Disbale days/Days Part-b If geo api not allowed ie MOMENT

});
});
// /test, disable dates trigger selecting dropdown region, add to update one as well

}

// Function to format GMT offset
function formatGmtOffset(gmtOffsetSeconds) {
    var totalMinutes = gmtOffsetSeconds / 60;
    var hours = Math.floor(totalMinutes / 60);
    var minutes = Math.abs(totalMinutes % 60);
    var sign = hours < 0 ? '-' : '+';
    hours = Math.abs(hours).toString().padStart(2, '0');
    minutes = minutes.toString().padStart(2, '0');
    return sign + hours + ':' + minutes;
}

// /Location API

    });
</script>

<?php
}
?>