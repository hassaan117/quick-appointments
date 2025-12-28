<div class="wrap">
    <h1>My Plugin</h1>
    <?php settings_errors(); ?>

    <ul class="nav nav-tabs" style="margin-top: 20px">
        <li class="active"><a href="#tab-1">Off Dates</a></li>
        <li><a href="#tab-2">Days Off</a></li>
        <!-- <li><a href="#tab-3">About</a></li> -->
    </ul>

    <div class="tab-content">
        <div id="tab-1" class="tab-pane active">

        <div>
    <h3>Off Dates</h3>
    <div data-provide="calendar" class="qc-js-calender"></div>

    <!-- Popup HTML -->
    <div id="disable-date-popup" class="disable-date-popup">
        <div class="popup-content">
            <h2>Select Date Options</h2>
            <label>
                <input type="checkbox" id="not-working-day" />
                We are not working on this day
            </label>
            <!-- <label>
                <input type="checkbox" id="repeat-every-year" />
                Repeat every year
            </label> -->
            <button id="popup-close-btn">Close</button>
        </div>
    </div>


</div>

        </div>

    <div id="tab-2" class="tab-pane">
    <h3>Days Off</h3>

            <!-- Include the content from days-off.php -->
            <?php include(plugin_dir_path(__FILE__) . 'days-off.php'); ?>


    </div>

    </div>
</div>





