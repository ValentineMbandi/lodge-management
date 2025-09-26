<?php
// Suppress PHP error output to prevent breaking JavaScript
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Database connection configuration
$dsn = 'mysql:host=localhost;dbname=lodgemanagement';
$username = 'root';
$password = '';

try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch all regions
    $regionStmt = $pdo->query("SELECT regionId, regionName, regionCreatedAt, regionUpdatedAt FROM region");
    $regions = $regionStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all locations
    $locationStmt = $pdo->query("SELECT locationUid, regionId, district FROM location");
    $locations = $locationStmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepare location data for JavaScript
    $locationData = [];
    foreach ($locations as $location) {
        $region = array_filter($regions, function ($r) use ($location) {
            return $r['regionId'] == $location['regionId'];
        });
        $region = reset($region);
        if ($region) {
            $locationData[] = [
                'locationUid' => $location['locationUid'],
                'label' => $region['regionName'] . ', ' . $location['district'],
                'value' => $location['locationUid']
            ];
        }
    }
    $locationDataJson = json_encode($locationData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $debugMessage = "Fetched " . count($locationData) . " locations.";
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $locationDataJson = json_encode([]);
    $debugMessage = "Database connection failed: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Sona Template">
    <meta name="keywords" content="Sona, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Sona | Template</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/flaticon.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .availability-message {
            text-align: center;
            padding: 20px;
            font-size: 18px;
            color: #ff0000;
        }

        .hp-room-item img {
            width: 100%;
            margin-top: 10px;
        }

        .hp-room-item .hr-text p {
            margin-bottom: 15px;
            font-size: 14px;
        }

        .location-input:focus,
        .date-input:focus,
        .select-option select:focus {
            border-color: #dfa974 !important;
            outline: none;
            box-shadow: 0 0 5px rgba(223, 169, 116, 0.5);
        }

        .ui-datepicker {
            background-color: #fff;
            border: 1px solid #dfa974;
            border-radius: 4px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .ui-datepicker-header {
            background: #dfa974;
            color: #fff;
            border: none;
            border-radius: 4px 4px 0 0;
        }

        .ui-datepicker-title {
            font-weight: bold;
        }

        .ui-datepicker-prev,
        .ui-datepicker-next {
            background: transparent;
            border: none;
            color: #fff;
        }

        .ui-datepicker-prev:hover,
        .ui-datepicker-next:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .ui-datepicker-calendar td a {
            color: #333;
        }

        .ui-datepicker-calendar td a:hover,
        .ui-datepicker-calendar .ui-state-highlight {
            background: #dfa974;
            color: #fff;
        }

        .ui-datepicker-calendar .ui-state-active {
            background: #dfa974;
            color: #fff;
            border: 1px solid #fff;
        }

        .ui-datepicker-current-day {
            background: #dfa974;
        }

        .room-details {
            margin-top: 10px;
        }

        .room-details h4 {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .room-details ul {
            list-style: none;
            padding: 0;
        }

        .room-details li {
            margin-bottom: 10px;
            padding: 5px;
            border: 1px solid #eee;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Offcanvas Menu Section Begin -->
    <div class="offcanvas-menu-overlay"></div>
    <div class="canvas-open">
        <i class="icon_menu"></i>
    </div>
    <div class="offcanvas-menu-wrapper">
        <div class="canvas-close">
            <i class="icon_close"></i>
        </div>
        <div class="search-icon search-switch">
            <i class="icon_search"></i>
        </div>
        <div class="header-configure-area">
            <div class="language-option">
                <img src="img/flag.jpg" alt="">
                <span>EN <i class="fa fa-angle-down"></i></span>
                <div class="flag-dropdown">
                    <ul>
                        <li><a href="#">Zi</a></li>
                        <li><a href="#">Fr</a></li>
                    </ul>
                </div>
            </div>
            <a href="#" class="bk-btn">Booking Now</a>
        </div>
        <nav class="mainmenu mobile-menu">
            <ul>
                <li class="active"><a href="./index.html">Home</a></li>
                <li><a href="./about-us.html">About Us</a></li>
                <li><a href="./pages.html">Pages</a>
                    <ul class="dropdown">
                        <li><a href="./room-details.html">Room Details</a></li>
                        <li><a href="#">Deluxe Room</a></li>
                        <li><a href="#">Family Room</a></li>
                        <li><a href="#">Premium Room</a></li>
                    </ul>
                </li>
                <li><a href="./blog.html">News</a></li>
                <li><a href="./signin.html">Signin</a></li>
            </ul>
        </nav>
        <div id="mobile-menu-wrap"></div>
        <div class="top-social">
            <a href="#"><i class="fa fa-facebook"></i></a>
            <a href="#"><i class="fa fa-twitter"></i></a>
            <a href="#"><i class="fa fa-tripadvisor"></i></a>
            <a href="#"><i class="fa fa-instagram"></i></a>
        </div>
        <ul class="top-widget">
            <li><i class="fa fa-phone"></i> (12) 345 67890</li>
            <li><i class="fa fa-envelope"></i> info.colorlib@gmail.com</li>
        </ul>
    </div>
    <!-- Offcanvas Menu Section End -->

    <!-- Header Section Begin -->
    <header class="header-section">
        <div class="top-nav">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6">
                        <ul class="tn-left">
                            <li><i class="fa fa-phone"></i> (12) 345 67890</li>
                            <li><i class="fa fa-envelope"></i> info.colorlib@gmail.com</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="tn-right">
                            <div class="top-social">
                                <a href="#"><i class="fa fa-facebook"></i></a>
                                <a href="#"><i class="fa fa-twitter"></i></a>
                                <a href="#"><i class="fa fa-tripadvisor"></i></a>
                                <a href="#"><i class="fa fa-instagram"></i></a>
                            </div>
                            <a href="#" class="bk-btn">Booking Now</a>
                            <div class="language-option">
                                <img src="img/flag.jpg" alt="">
                                <span>EN <i class="fa fa-angle-down"></i></span>
                                <div class="flag-dropdown">
                                    <ul>
                                        <li><a href="#">Zi</a></li>
                                        <li><a href="#">Fr</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="menu-item">
            <div class="container">
                <div class="row">
                    <div class="col-lg-2">
                        <div class="logo">
                            <a href="./index.html">
                                <img src="sonaklogo.jpg" alt="">
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-10">
                        <div class="nav-menu">
                            <nav class="mainmenu">
                                <ul>
                                    <li><a href="./signin.php">SIGNIN</a></li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- Header End -->

    <!-- Hero Section Begin -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="hero-text">
                        <h1>SONAK Lodge Booking</h1>
                        <p>Here are the best hotel booking sites, including recommendations for international
                            travel and for finding low-priced hotel rooms.</p>
                        <a href="#" class="primary-btn">Discover Now</a>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-5 offset-xl-2 offset-lg-1">
                    <div class="booking-form">
                        <h3>Booking Your Lodge</h3>
                        <form method="POST" action="submitselection.php" id="booking-form">

                            <div class="check-date">
                                <label for="date-in">Check In:</label>
                                <input type="text" class="date-input" id="date-in" name="checkIn" readonly required>
                                <i class="icon_calendar"></i>
                            </div>
                            <div class="check-date">
                                <label for="date-out">Check Out:</label>
                                <input type="text" class="date-input" id="date-out" name="checkOut" readonly required>
                                <i class="icon_calendar"></i>
                            </div>
                            <input type="hidden" id="locationUid" name="locationUid">
                            <div class="check-date">
                                <label for="location">Location:</label>
                                <input type="text" class="location-input" id="location" name="location" placeholder="Enter region or district">
                                <i class="fa fa-map-marker"></i>
                            </div>
                            <div class="select-option">
                                <label for="guest">Guests:</label>
                                <select id="guest" name="guests">
                                    <option value="1">1 Adult</option>
                                    <option value="2">2 Adults</option>
                                    <option value="3">3 Adults</option>
                                </select>
                            </div>
                            <button type="submit" id="check-availability">Check Availability</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-slider owl-carousel">
            <div class="hs-item set-bg" data-setbg="img/hero/hero-1.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-2.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-3.jpg"></div>
        </div>
    </section>
    <!-- Hero Section End -->

    <!-- Home Room Section Begin -->
    <section class="hp-room-section">
        <div class="container-fluid">
            <div class="hp-room-items">
                <div class="row" id="room-results">
                    <!-- Lodges will be populated here via AJAX -->
                </div>
            </div>
        </div>
    </section>
    <!-- Home Room Section End -->

    <!-- Testimonial Section Begin -->
    <section class="testimonial-section spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title">
                        <span>Testimonials</span>
                        <h2>What Customers Say?</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-8 offset-lg-2">
                    <div class="testimonial-slider owl-carousel">
                        <div class="ts-item">
                            <p>After a construction project took longer than expected, my husband, my daughter and I
                                needed a place to stay for a few nights. As a Chicago resident, we know a lot about our
                                city, neighborhood and the types of housing options available and absolutely love our
                                vacation at Sona Hotel.</p>
                            <div class="ti-author">
                                <div class="rating">
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star-half_alt"></i>
                                </div>
                                <h5> - Alexander Vasquez</h5>
                            </div>
                            <img src="img/testimonial-logo.png" alt="">
                        </div>
                        <div class="ts-item">
                            <p>After a construction project took longer than expected, my husband, my daughter and I
                                needed a place to stay for a few nights. As a Chicago resident, we know a lot about our
                                city, neighborhood and the types of housing options available and absolutely love our
                                vacation at Sona Hotel.</p>
                            <div class="ti-author">
                                <div class="rating">
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star"></i>
                                    <i class="icon_star-half_alt"></i>
                                </div>
                                <h5> - Alexander Vasquez</h5>
                            </div>
                            <img src="img/testimonial-logo.png" alt="">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Testimonial Section End -->

    <!-- Blog Section Begin -->
    <section class="blog-section spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title">
                        <span>Hotel News</span>
                        <h2>Our Blog & Event</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4">
                    <div class="blog-item set-bg" data-setbg="img/blog/blog-1.jpg">
                        <div class="bi-text">
                            <span class="b-tag">Travel Trip</span>
                            <h4><a href="#">Tremblant In Canada</a></h4>
                            <div class="b-time"><i class="icon_clock_alt"></i> 15th April, 2019</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="blog-item set-bg" data-setbg="img/blog/blog-2.jpg">
                        <div class="bi-text">
                            <span class="b-tag">Camping</span>
                            <h4><a href="#">Choosing A Static Caravan</a></h4>
                            <div class="b-time"><i class="icon_clock_alt"></i> 15th April, 2019</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="blog-item set-bg" data-setbg="img/blog/blog-3.jpg">
                        <div class="bi-text">
                            <span class="b-tag">Event</span>
                            <h4><a href="#">Copper Canyon</a></h4>
                            <div class="b-time"><i class="icon_clock_alt"></i> 21th April, 2019</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="blog-item small-size set-bg" data-setbg="img/blog/blog-wide.jpg">
                        <div class="bi-text">
                            <span class="b-tag">Event</span>
                            <h4><a href="#">Trip To Iqaluit In Nunavut A Canadian Arctic City</a></h4>
                            <div class="b-time"><i class="icon_clock_alt"></i> 08th April, 2019</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="blog-item small-size set-bg" data-setbg="img/blog/blog-10.jpg">
                        <div class="bi-text">
                            <span class="b-tag">Travel</span>
                            <h4><a href="#">Traveling To Barcelona</a></h4>
                            <div class="b-time"><i class="icon_clock_alt"></i> 12th April, 2019</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Blog Section End -->

    <!-- Footer Section Begin -->
    <footer class="footer-section">
        <div class="container">
            <div class="footer-text">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="ft-about">
                            <div class="logo">
                                <a href="#">
                                    <img src="img/footer-logo.png" alt="">
                                </a>
                            </div>
                            <p>We inspire and reach millions of travelers<br /> across 90 local websites</p>
                            <div class="fa-social">
                                <a href="#"><i class="fa fa-facebook"></i></a>
                                <a href="#"><i class="fa fa-twitter"></i></a>
                                <a href="#"><i class="fa fa-tripadvisor"></i></a>
                                <a href="#"><i class="fa fa-instagram"></i></a>
                                <a href="#"><i class="fa fa-youtube-play"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 offset-lg-1">
                        <div class="ft-contact">
                            <h6>Contact Us</h6>
                            <ul>
                                <li>(12) 345 67890</li>
                                <li>info.colorlib@gmail.com</li>
                                <li>856 Cordia Extension Apt. 356, Lake, United State</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-3 offset-lg-1">
                        <div class="ft-newslatter">
                            <h6>New latest</h6>
                            <p>Get the latest updates and offers.</p>
                            <form action="#" class="fn-form">
                                <input type="text" placeholder="Email">
                                <button type="submit"><i class="fa fa-send"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="copyright-option">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="co-text">
                            <p>
                                Copyright &copy;<script>
                                    document.write(new Date().getFullYear());
                                </script> All rights reserved | This template is made with <i class="fa fa-heart" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer Section End -->

    <!-- Search model Begin -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch"><i class="icon_close"></i></div>
            <form class="search-model-form">
                <input type="text" id="search-input" placeholder="Search here.....">
            </form>
        </div>
    </div>
    <!-- Search model end -->

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Global variables
let globalCheckIn = null;
let globalCheckOut = null;
let globalLocationUid = null;

$(document).ready(function() {
    console.log('Document ready');

  
    // Initialize Autocomplete
   
    const locationData = <?php echo $locationDataJson; ?>;
    $('#location').autocomplete({
        source: function(request, response) {
            const term = request.term.toLowerCase();
            const filtered = locationData.filter(loc =>
                loc.label.toLowerCase().includes(term)
            );
            response(filtered);
        },
        minLength: 0,
        select: function(event, ui) {
            $('#location').val(ui.item.label);
            $('#locationUid').val(ui.item.value);
            globalLocationUid = ui.item.value;
            console.log('Selected Location UID:', ui.item.value);
            fetchLodgesByLocation(ui.item.value); // show lodges immediately
            return false;
        },
        open: function() {
            $(this).autocomplete('widget').css('z-index', 1000);
        }
    }).focus(function() {
        $(this).autocomplete('search', '');
    });

   
    // Initialize Datepickers
   
    $('#date-in, #date-out').datepicker({
        dateFormat: 'yy-mm-dd',
        minDate: 0,
        changeMonth: true,
        changeYear: true
    });

   
    // Handle Booking Form Submission
  
    $('#booking-form').on('submit', function(e) {
        e.preventDefault();

        const checkIn = $('#date-in').val();
        const checkOut = $('#date-out').val();
        const guests = $('#guest').val();
        const locationUid = $('#locationUid').val();

        globalCheckIn = checkIn;
        globalCheckOut = checkOut;

        // ----------- Step 1: Validate Dates -----------
        if (!checkIn || !checkOut) {
            Swal.fire('Missing Dates', 'Please select check-in and check-out dates.', 'warning');
            return;
        }

        const checkInParts = checkIn.split('-');
        const checkOutParts = checkOut.split('-');

        if (checkInParts.length !== 3 || checkOutParts.length !== 3) {
            Swal.fire({ icon: 'error', title: 'Invalid Date', text: 'Please use the format YYYY-MM-DD.' });
            return;
        }

        const checkInYear = checkInParts[0].length === 2 ? parseInt(checkInParts[0]) + 2000 : parseInt(checkInParts[0]);
        const checkOutYear = checkOutParts[0].length === 2 ? parseInt(checkOutParts[0]) + 2000 : parseInt(checkOutParts[0]);

        const checkInDate = new Date(checkInYear, parseInt(checkInParts[1]) - 1, parseInt(checkInParts[2]));
        const checkOutDate = new Date(checkOutYear, parseInt(checkOutParts[1]) - 1, parseInt(checkOutParts[2]));

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (isNaN(checkInDate.getTime()) || isNaN(checkOutDate.getTime())) {
            Swal.fire({ icon: 'error', title: 'Invalid Date', text: 'Please select valid dates in YYYY-MM-DD format.' });
            return;
        }

        if (checkInDate < today) {
            Swal.fire({ icon: 'error', title: 'Invalid Check-In Date', text: 'Check-in date cannot be in the past.' });
            return;
        }

        if (checkOutDate <= checkInDate) {
            Swal.fire({ icon: 'error', title: 'Invalid Check-Out Date', text: 'Check-out date must be after check-in date.' });
            return;
        }

        // ----------- Step 2: Validate Location & Guests -----------
        if (!locationUid || !guests) {
            Swal.fire({ icon: 'warning', title: 'Missing Fields', text: 'Please select a location and number of guests.' });
            return;
        }

        // ----------- Step 3: Save selection via AJAX -----------
        const data = { locationUid, checkIn, checkOut, guests };

        $.ajax({
            url: 'submitselection.php',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    console.log('Inserted row:', response.selection);

                    // Remove booking form
                    $('.booking-form').remove();

                    // Append available lodges if any
                    if (response.lodges && response.lodges.length > 0) {
                        appendLodges(response.lodges);
                    }
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Failed to save selection', 'error');
                console.error(xhr.responseText);
            }
        });
    });

 
    // Fetch Lodges By Location (on location select)
    
    function fetchLodgesByLocation(locationUid) {
        $.ajax({
            url: 'fetch_lodges_by_location.php',
            type: 'POST',
            data: { locationUid },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (response.lodges && response.lodges.length > 0) {
                        appendLodges(response.lodges);
                    } else {
                        Swal.fire('No Lodges Available', 'No lodges are available in this location.', 'warning');
                        $('#room-results').html('<div class="availability-message">No lodges available in this location.</div>');
                    }
                } else {
                    Swal.fire('Error', response.message, 'error');
                    $('#room-results').html(`<div class="availability-message">${response.message}</div>`);
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Error fetching lodges.', 'error');
                console.error(xhr.responseText);
            }
        });
    }

    
    // Append Lodges Function
 
    function appendLodges(lodges) {
        const $roomResults = $('#room-results');
        $roomResults.empty();

        lodges.forEach(lodge => {
            const bookLink = `room-details.php?lodgeUid=${lodge.lodgeUid}&checkIn=${encodeURIComponent(globalCheckIn)}&checkOut=${encodeURIComponent(globalCheckOut)}`;
            const html = `
                <div class="col-lg-3 col-md-6 lodge-card" data-lodge-uid="${lodge.lodgeUid}">
                    <div class="hp-room-item set-bg" data-setbg="${lodge.picture}">
                        <div class="hr-text">
                            <h3>${lodge.name}</h3>
                            <p>${lodge.description || 'No description available'}</p>
                            <table>
                                <tbody>
                                    <tr><td class="r-o">Price:</td><td>${lodge.price}$/night</td></tr>
                                    <tr><td class="r-o">Capacity:</td><td>${lodge.capacity} persons</td></tr>
                                    <tr><td class="r-o">Services:</td><td>${lodge.services || '--'}</td></tr>
                                </tbody>
                            </table>
                            <a href="${bookLink}" class="primary-btn">BOOK NOW</a>
                        </div>
                    </div>
                </div>
            `;
            $roomResults.append(html);
        });

        // Reinitialize background images
        $('.hp-room-item').each(function() {
            const bg = $(this).data('setbg');
            $(this).css('background-image', 'url(' + bg + ')');
        });
    }
});

    </script>
</body>

</html>