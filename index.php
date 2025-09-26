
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
                'label' => htmlspecialchars($region['regionName'] . ', ' . $location['district']),
                'value' => $location['locationUid']
            ];
        }
    }
    $locationDataJson = json_encode($locationData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $debugMessage = "Fetched " . count($locationData) . " locations.";
} catch (PDOException $e) {
    error_log("Database error in index.php: " . $e->getMessage());
    $locationDataJson = json_encode([]);
    $debugMessage = "Database connection failed: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Sona Lodge Booking">
    <meta name="keywords" content="Sona, lodge, booking, hotel">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Sona | Home</title>
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">
    <!-- CSS Styles -->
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            font-family: 'Cabin', sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        .availability-message {
            text-align: center;
            padding: 20px;
            font-size: 18px;
            color: #dc3545;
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
        .guests-input:focus {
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

        .check-date input.invalid {
            border-color: #dc3545;
            box-shadow: 0 0 5px rgba(220, 53, 69, 0.3);
        }

        #check-availability {
            background-color: #dfa974;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        #check-availability:hover {
            background-color: #c18c56;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        #check-availability:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .loading {
            opacity: 0.5;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .hero-section {
                height: auto;
            }

            .booking-form {
                padding: 10px;
            }

            .check-date {
                margin-bottom: 15px;
            }

            .hp-room-items {
                padding: 0 10px;
            }
        }

        #preloder {
            display: none;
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
                <li class="active"><a href="./index.php">Home</a></li>
                <li><a href="./about-us.html">About Us</a></li>
                <li><a href="./pages.html">Pages</a>
                    <ul class="dropdown">
                        <li><a href="./room-details.php">Room Details</a></li>
                        <li><a href="#">Deluxe Room</a></li>
                        <li><a href="#">Family Room</a></li>
                        <li><a href="#">Premium Room</a></li>
                    </ul>
                </li>
                <li><a href="./blog.html">News</a></li>
                <li><a href="./signin.php">Signin</a></li>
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
                            <a href="./index.php">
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
                        <p>Here are the best hotel booking sites, including recommendations for international travel and for finding low-priced hotel rooms.</p>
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
                            <div class="check-date">
                                <label for="guests">Guests:</label>
                                <input type="number" class="guests-input" id="guests" name="guests" min="1" placeholder="Enter number of guests" required>
                            </div>
                            <button type="submit" id="check-availability" disabled>Check Availability</button>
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
                            <p>After a construction project took longer than expected, my husband, my daughter and I needed a place to stay for a few nights. As a Chicago resident, we know a lot about our city, neighborhood and the types of housing options available and absolutely love our vacation at Sona Hotel.</p>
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
                            <p>After a construction project took longer than expected, my husband, my daughter and I needed a place to stay for a few nights. As a Chicago resident, we know a lot about our city, neighborhood and the types of housing options available and absolutely love our vacation at Sona Hotel.</p>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Hide preloader on page load
        $(window).on('load', function() {
            console.log('Window loaded');
            $('#preloder').fadeOut('fast', function() {
                $(this).remove();
            });
        });

        // Global variables
        let globalCheckIn = null;
        let globalCheckOut = null;
        let globalLocationUid = null;

        $(document).ready(function() {
            console.log('Document ready: <?php echo addslashes($debugMessage); ?>');

            // Check if jQuery and dependencies are loaded
            if (typeof jQuery === 'undefined') {
                console.error('jQuery is not loaded');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'jQuery failed to load. Please check your internet connection or file paths.',
                    confirmButtonColor: '#d33'
                });
                return;
            }
            if (!$.ui) {
                console.error('jQuery UI is not loaded');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'jQuery UI failed to load. Please check file paths.',
                    confirmButtonColor: '#d33'
                });
                return;
            }

            // Initialize Autocomplete
            const locationData = <?php echo $locationDataJson; ?>;
            if (!locationData || locationData.length === 0) {
                console.warn('No location data available');
                Swal.fire({
                    icon: 'warning',
                    title: 'No Locations',
                    text: 'No locations available. Please contact support.',
                    confirmButtonColor: '#d33'
                });
            }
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
                    console.log('Selected Location UID:', globalLocationUid);
                    checkLocationAvailability(ui.item.value, ui.item.label);
                    validateInputs();
                    return false;
                },
                open: function() {
                    $(this).autocomplete('widget').css('z-index', 1000);
                },
                error: function() {
                    console.error('Autocomplete initialization failed');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to initialize location autocomplete.',
                        confirmButtonColor: '#d33'
                    });
                }
            }).focus(function() {
                $(this).autocomplete('search', '');
            });

            // Check location availability
            function checkLocationAvailability(locationUid, locationLabel) {
                console.log('Checking availability for:', locationUid);
                $.ajax({
                    url: 'fetch_lodges_by_location.php',
                    type: 'POST',
                    data: {
                        locationUid
                    },
                    dataType: 'json',
                    success: function(response) {
                        console.log('Location availability response:', response);
                        if (response.success && response.lodges && response.lodges.length > 0) {
                            appendLodges(response.lodges);
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'No Lodges Available',
                                text: `No lodges available in ${locationLabel}.`,
                                confirmButtonColor: '#d33'
                            });
                            $('#room-results').html(`<div class="availability-message">No lodges available in ${locationLabel}.</div>`);
                        }
                    },
                    error: function(xhr) {
                        console.error('Location availability error:', xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error checking lodge availability.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            }

            // Initialize Datepickers
            try {
                $('#date-in').datepicker({
                    dateFormat: 'yy-mm-dd',
                    minDate: 0,
                    changeMonth: true,
                    changeYear: true,
                    onSelect: function(dateText) {
                        globalCheckIn = dateText;
                        $('#date-out').datepicker('option', 'minDate', dateText);
                        validateInputs();
                    }
                });

                $('#date-out').datepicker({
                    dateFormat: 'yy-mm-dd',
                    minDate: 0,
                    changeMonth: true,
                    changeYear: true,
                    onSelect: function(dateText) {
                        globalCheckOut = dateText;
                        validateInputs();
                    }
                });
            } catch (e) {
                console.error('Datepicker initialization failed:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to initialize datepickers.',
                    confirmButtonColor: '#d33'
                });
            }

            // Validate inputs and enable/disable button
            function validateInputs() {
                const guests = parseInt($('#guests').val()) || 0;
                const checkIn = $('#date-in').val();
                const checkOut = $('#date-out').val();
                const locationUid = $('#locationUid').val();
                let isValid = true;

                // Reset invalid states
                $('#date-in, #date-out, #location, #guests').removeClass('invalid');

                // Validate check-in
                if (!checkIn) {
                    isValid = false;
                    $('#date-in').addClass('invalid');
                }

                // Validate check-out
                if (!checkOut) {
                    isValid = false;
                    $('#date-out').addClass('invalid');
                } else if (checkIn && checkOut) {
                    const checkInDate = new Date(checkIn);
                    const checkOutDate = new Date(checkOut);
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    if (checkInDate < today) {
                        isValid = false;
                        $('#date-in').addClass('invalid');
                    }
                    if (checkOutDate <= checkInDate) {
                        isValid = false;
                        $('#date-out').addClass('invalid');
                    }
                }

                // Validate location
                if (!locationUid) {
                    isValid = false;
                    $('#location').addClass('invalid');
                }

                // Validate guests
                if (guests < 1) {
                    isValid = false;
                    $('#guests').addClass('invalid');
                }

                // Enable/disable submit button
                $('#check-availability').prop('disabled', !isValid);
                console.log('Validation:', {
                    isValid,
                    checkIn,
                    checkOut,
                    locationUid,
                    guests
                });
            }

            // Handle guests input
            $('#guests').on('input change', function() {
                const guests = parseInt($(this).val()) || 0;
                if (guests < 1) {
                    $(this).addClass('invalid');
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Input',
                        text: 'Please enter at least 1 guest.',
                        confirmButtonColor: '#d33'
                    }).then(() => {
                        $(this).focus();
                    });
                    $(this).val('');
                } else {
                    $(this).removeClass('invalid');
                    validateInputs();
                }
            });

            // Handle Booking Form Submission
$('#booking-form').on('submit', function(e) {
    e.preventDefault();
    console.log('Form submitted');

    const checkIn = $('#date-in').val();
    const checkOut = $('#date-out').val();
    const locationUid = $('#locationUid').val();
    const guests = parseInt($('#guests').val()) || 0;

    // Validate all inputs
    if (!checkIn) {
        $('#date-in').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Missing Check-In',
            text: 'Please select a check-in date.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#date-in').focus();
        });
        return;
    }

    if (!checkOut) {
        $('#date-out').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Missing Check-Out',
            text: 'Please select a check-out date.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#date-out').focus();
        });
        return;
    }

    const checkInDate = new Date(checkIn);
    const checkOutDate = new Date(checkOut);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    if (checkInDate < today) {
        $('#date-in').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Invalid Check-In',
            text: 'Check-in date cannot be in the past.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#date-in').focus();
        });
        return;
    }
    if (checkOutDate <= checkInDate) {
        $('#date-out').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Invalid Check-Out',
            text: 'Check-out date must be after check-in date.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#date-out').focus();
        });
        return;
    }

    if (!locationUid) {
        $('#location').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Missing Location',
            text: 'Please select a location.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#location').focus();
        });
        return;
    }

    if (guests < 1) {
        $('#guests').addClass('invalid');
        Swal.fire({
            icon: 'error',
            title: 'Invalid Guests',
            text: 'Please enter at least 1 guest.',
            confirmButtonColor: '#d33'
        }).then(() => {
            $('#guests').focus();
        });
        return;
    }

    $('#booking-form').addClass('loading');
    $('.booking-form').remove(); // Remove form immediately
    const data = {
        locationUid,
        checkIn,
        checkOut,
        guests
    };
    console.log('Submitting data to submitselection.php:', data);

    // Save selection to database
    $.ajax({
        url: 'submitselection.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(data),
        dataType: 'json',
        success: function(submitResponse) {
            console.log('Submit selection response:', submitResponse);
            // Proceed to check lodge availability
            $.ajax({
                url: 'fetch_lodges_by_location.php',
                type: 'POST',
                data: {
                    locationUid,
                    guests: parseInt(guests),
                    checkIn: checkIn,
                    checkOut: checkOut
                },
                dataType: 'json',
                success: function(response) {
                    $('#booking-form').removeClass('loading');
                    console.log('Fetch lodges response:', response);
                    if (response.success && response.lodges && response.lodges.length > 0) {
                        appendLodges(response.lodges);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'No Lodges Available',
                            text: 'No lodges available for the selected location and dates.',
                            confirmButtonColor: '#d33'
                        });
                        $('#room-results').html('<div class="availability-message">No lodges available for your criteria.</div>');
                    }
                },
                error: function(xhr, status, error) {
                    $('#booking-form').removeClass('loading');
                    console.error('Fetch lodges error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Error checking lodge availability: ' + error,
                        confirmButtonColor: '#d33'
                    });
                }
            });
        },
        error: function(xhr, status, error) {
            console.error('Submit selection error:', {
                status: status,
                error: error,
                responseText: xhr.responseText,
                responseJSON: xhr.responseJSON
            });
            // Proceed to check lodge availability
            $.ajax({
                url: 'fetch_lodges_by_location.php',
                type: 'POST',
                data: {
                    locationUid,
                    guests: parseInt(guests),
                    checkIn: checkIn,
                    checkOut: checkOut
                },
                dataType: 'json',
                success: function(response) {
                    $('#booking-form').removeClass('loading');
                    console.log('Fetch lodges response:', response);
                    if (response.success && response.lodges && response.lodges.length > 0) {
                        appendLodges(response.lodges);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'No Lodges Available',
                            text: 'No lodges available for the selected location and dates.',
                            confirmButtonColor: '#d33'
                        });
                        $('#room-results').html('<div class="availability-message">No lodges available for your criteria.</div>');
                    }
                },
                error: function(xhr, status, error) {
                    $('#booking-form').removeClass('loading');
                    console.error('Fetch lodges error:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: xhr.responseJSON?.message || 'Error checking lodge availability: ' + error,
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
});

            // Append Lodges Function
            function appendLodges(lodges) {
                console.log('Appending lodges:', lodges);
                const $roomResults = $('#room-results');
                $roomResults.empty();

                lodges.forEach(lodge => {
                    const bookLink = `room-details.php?lodgeUid=${lodge.lodgeUid}&checkIn=${encodeURIComponent(globalCheckIn)}&checkOut=${encodeURIComponent(globalCheckOut)}&guests=${lodge.guests || $('#guests').val()}`;
                    const html = `
                        <div class="col-lg-3 col-md-6 lodge-card" data-lodge-uid="${lodge.lodgeUid}">
                            <div class="hp-room-item set-bg" data-setbg="${lodge.picture || 'img/room/default-lodge.jpg'}">
                                <div class="hr-text">
                                    <h3>${lodge.name}</h3>
                                   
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

            // Initial validation
            validateInputs();
        });
    </script>
</body>

</html>