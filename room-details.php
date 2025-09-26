<?php

// ERROR HANDLING SETTINGS
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);


// DATABASE CONNECTION

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "lodgemanagement";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $errorMessage = "Database connection failed";
    http_response_code(500);
}


// INPUT VALIDATION

$lodgeUid = $_GET['lodgeUid'] ?? null;
$checkIn = $_GET['checkIn'] ?? null;
$checkOut = $_GET['checkOut'] ?? null;
$guests = $_GET['guests'] ?? 0;

if (!$lodgeUid) {
    error_log("Invalid Lodge ID");
    $errorMessage = "Invalid Lodge ID";
    http_response_code(400);
}

// Validate date formats if provided
if ($checkIn && $checkOut) {
    $checkInDate = DateTime::createFromFormat('Y-m-d', $checkIn);
    $checkOutDate = DateTime::createFromFormat('Y-m-d', $checkOut);
}


// FETCH LODGE DETAILS

$lodge = null;
$rooms = [];

if (!$errorMessage && $lodgeUid) {
    try {
        $stmt = $conn->prepare("SELECT lodgeUid, lodgeName, lodgeDescription, picture, insideView FROM lodge WHERE lodgeUid = ?");
        if (!$stmt) {
            error_log("Failed to prepare lodge query: " . $conn->error);
            $errorMessage = "Failed to prepare lodge query";
            http_response_code(500);
        } else {
            $stmt->bind_param("s", $lodgeUid);
            $stmt->execute();
            $result = $stmt->get_result();
            $lodge = $result->fetch_assoc();
            $stmt->close();
            if (!$lodge) {
                error_log("Lodge not found for lodgeUid=$lodgeUid");
                $errorMessage = "Lodge not found";
                http_response_code(404);
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching lodge: " . $e->getMessage());
        $errorMessage = "Error fetching lodge details";
        http_response_code(500);
    }
}


// FETCH AVAILABLE ROOMS (without locking)

if ($lodge && !$errorMessage) {
    try {
        $sql = "
            SELECT r.roomUid, r.roomNumber, r.roomType, r.roomPrice, r.size, r.capacity, r.bed, r.services, r.image1, r.image2
            FROM room r
            WHERE r.lodgeUid = ?
            AND r.roomUid NOT IN (
                SELECT b.roomUid
                FROM booking b
                WHERE b.bookingStatus = 'booked'
                AND NOW() >= b.checkInDate
                AND NOW() <= DATE_ADD(b.checkOutDate, INTERVAL 22 HOUR)
            )
            ORDER BY r.roomNumber ASC
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $lodgeUid);
        $stmt->execute();
        $result = $stmt->get_result();
        $rooms = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Exception $e) {
        error_log("Error fetching rooms: " . $e->getMessage());
        $errorMessage = "Error fetching room details: " . $e->getMessage();
    }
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
    <title>Sona | Lodge Details</title>
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">
    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/type">
    <link rel="stylesheet" href="css/flaticon.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/type">
    <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/type">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">


    <style>
        .hero-section {
            position: relative;
            height: 500px;
            overflow: hidden;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .hero-slider {
            height: 100%;
        }

        .hs-item {
            height: 500px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            transition: transform 0.5s ease;
        }

        .hs-item:hover {
            transform: scale(1.02);
        }

        .hero-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            background: rgba(0, 0, 0, 0.6);
            padding: 25px 40px;
            border-radius: 12px;
            max-width: 80%;
            color: #fff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        .hero-text h1 {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .hero-text p {
            font-size: 18px;
            margin-bottom: 0;
            color: #f0e6df;
        }

        .lodge-details {
            padding: 50px 15px;
            background-color: #fdf7f0;
            position: relative;
            z-index: 1;
        }

        .room-list {
            margin-top: 30px;
        }

        .room-list h4 {
            font-size: 28px;
            margin-bottom: 25px;
            text-align: center;
            color: #5c4b3b;
            font-weight: 600;
        }

        .room-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #eee;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .room-card .room-slider {
            width: 100%;
            height: 200px;
        }

        .room-card .room-slider .rs-item {
            width: 100%;
            height: 200px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .room-card .room-info {
            padding: 20px;
        }

        .room-card .room-info h5 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #333;
            font-weight: 700;
        }

        .room-card .room-info p {
            font-size: 14px;
            color: #666;
            margin: 5px 0;
            font-weight: 500;
        }

        .room-card .room-info .price {
            font-size: 16px;
            font-weight: 700;
            color: #dfa974;
            margin: 10px 0;
        }

        .room-card .room-info .details {
            font-weight: 600;
        }

        .primary-btn {
            display: inline-block;
            padding: 12px 25px;
            background: #dfa974;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(223, 169, 116, 0.3);
        }

        .primary-btn:hover {
            background: #c68959;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(223, 169, 116, 0.4);
        }

        .error-message {
            text-align: center;
            padding: 20px;
            font-size: 18px;
            color: #ff4d4d;
            font-weight: 500;
        }

        @media (max-width: 991px) {
            .hero-text h1 {
                font-size: 32px;
            }

            .hero-text p {
                font-size: 16px;
            }

            .room-card .room-info h5 {
                font-size: 20px;
            }
        }

        @media (max-width: 767px) {
            .room-card {
                margin-bottom: 20px;
            }

            .hero-text {
                padding: 20px 15px;
            }

            .hero-text h1 {
                font-size: 28px;
            }

            .hero-text p {
                font-size: 14px;
            }

            .room-card .room-info p,
            .room-card .room-info .price {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>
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
                                    <li><a href="./signin.php" class="signin-btn">SIGNIN</a></li>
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
        <div class="hero-slider owl-carousel">
            <?php if ($lodge): ?>
                <!-- Slide with lodge picture (outside image) -->
                <div class="hs-item set-bg" data-setbg="<?php echo htmlspecialchars($lodge['picture'] ?? 'img/room/default-lodge.jpg'); ?>">
                    <div class="hero-text">
                        <h1><?php echo htmlspecialchars($lodge['lodgeName'] ?? 'Lodge Details'); ?></h1>
                        <p><?php echo htmlspecialchars($lodge['lodgeDescription'] ?? 'No description available'); ?></p>
                    </div>
                </div>
                <!-- Slide with insideView (inside image) if available -->
                <?php if (!empty($lodge['insideView'])): ?>
                    <div class="hs-item set-bg" data-setbg="<?php echo htmlspecialchars($lodge['insideView']); ?>">
                        <div class="hero-text">
                            <h1><?php echo htmlspecialchars($lodge['lodgeName'] ?? 'Lodge Details'); ?></h1>
                            <p><?php echo htmlspecialchars($lodge['lodgeDescription'] ?? 'No description available'); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Fallback slide if insideView is missing -->
                    <div class="hs-item set-bg" data-setbg="img/room/default-lodge.jpg">
                        <div class="hero-text">
                            <h1><?php echo htmlspecialchars($lodge['lodgeName'] ?? 'Lodge Details'); ?></h1>
                            <p><?php echo htmlspecialchars($lodge['lodgeDescription'] ?? 'No description available'); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Fallback slides for error cases -->
                <div class="hs-item set-bg" data-setbg="img/room/default-lodge.jpg">
                    <div class="hero-text">
                        <h1>Lodge Details</h1>
                        <p>No description available</p>
                    </div>
                </div>
                <div class="hs-item set-bg" data-setbg="img/room/default-lodge.jpg">
                    <div class="hero-text">
                        <h1>Lodge Details</h1>
                        <p>No description available</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- Hero Section End -->
    <!-- Lodge Details Section Begin -->
    <section class="lodge-details">
        <div class="container">
            <?php if (isset($errorMessage)): ?>
                <div class="error-message"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php elseif ($lodge): ?>
                <div class="room-list">
                    <a href="#" id="payNowBtn" class="primary-btn">Pay Now</a>
                    <h4>Available Rooms</h4>
                    <?php if (empty($rooms)): ?>
                        <p>No rooms available for this lodge<?php echo ($checkIn && $checkOut) ? " for the selected dates" : ""; ?>.</p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($rooms as $room): ?>
                                <div class="col-lg-4 col-md-6">
                                    <div class="room-card">
                                        <div class="room-slider owl-carousel">
                                            <!-- Slide with room image1 -->
                                            <div class="rs-item set-bg" data-setbg="<?php echo htmlspecialchars($room['image1'] ?? 'img/room/default-lodge.jpg'); ?>"></div>
                                            <!-- Slide with room image2 if available -->
                                            <?php if (!empty($room['image2'])): ?>
                                                <div class="rs-item set-bg" data-setbg="<?php echo htmlspecialchars($room['image2']); ?>"></div>
                                            <?php else: ?>
                                                <!-- Fallback slide if image2 is missing -->
                                                <div class="rs-item set-bg" data-setbg="img/room/default-lodge.jpg"></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="room-info">
                                            <h5>Room <?php echo htmlspecialchars($room['roomNumber']); ?> (<?php echo htmlspecialchars($room['roomType']); ?>)</h5>
                                            <p class="price">TZS <?php echo htmlspecialchars($room['roomPrice']); ?> per night</p>
                                            <?php if (!empty($room['size'])): ?>
                                                <p>Size: <?php echo htmlspecialchars($room['size']); ?> sqm</p>
                                            <?php endif; ?>
                                            <?php if (!empty($room['capacity'])): ?>
                                                <p>Capacity: <?php echo htmlspecialchars($room['capacity']); ?> guests</p>
                                            <?php endif; ?>
                                            <?php if (!empty($room['bed'])): ?>
                                                <p>Bed: <?php echo htmlspecialchars($room['bed']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($room['services'])): ?>
                                                <p>Services: <?php echo htmlspecialchars($room['services']); ?></p>
                                            <?php endif; ?>
                                            <div class="room-checkbox">
                                                <input type="checkbox" class="room-select" data-room-uid="<?php echo htmlspecialchars($room['roomUid']); ?>" data-capacity="<?php echo htmlspecialchars($room['capacity']); ?>">
                                                <label>Select Room</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- Lodge Details Section End -->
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
        $(document).ready(function() {
            console.log('Details page loaded');
            // Initialize Owl Carousel for hero section
            $('.hero-slider').owlCarousel({
                loop: true,
                margin: 0,
                nav: true,
                items: 1,
                dots: true,
                animateOut: 'fadeOut',
                animateIn: 'fadeIn',
                navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
                smartSpeed: 1200,
                autoHeight: false,
                autoplay: true,
                autoplayTimeout: 5000
            });
            // Initialize Owl Carousel for room sliders
            $('.room-slider').each(function() {
                $(this).owlCarousel({
                    loop: true,
                    margin: 0,
                    nav: true,
                    items: 1,
                    dots: true,
                    animateOut: 'fadeOut',
                    animateIn: 'fadeIn',
                    navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
                    smartSpeed: 800,
                    autoHeight: false,
                    autoplay: true,
                    autoplayTimeout: 3000
                });
            });
            // Set background images for hero items
            $('.hs-item.set-bg').each(function() {
                const bg = $(this).data('setbg');
                $(this).css('background-image', 'url(' + bg + ')');
            });
            // Set background images for room slider items
            $('.rs-item.set-bg').each(function() {
                const bg = $(this).data('setbg');
                $(this).css('background-image', 'url(' + bg + ')');
            });
            <?php if (isset($errorMessage)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?php echo htmlspecialchars($errorMessage); ?>'
                });
            <?php endif; ?>
        });

   $(document).ready(function() {
    const guests = parseInt("<?php echo intval($guests); ?>", 10) || 0;

    // Initialize hero carousel
    $('.hero-slider').owlCarousel({
        loop: true,
        margin: 0,
        nav: true,
        items: 1,
        dots: true,
        animateOut: 'fadeOut',
        animateIn: 'fadeIn',
        navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
        autoplayTimeout: 5000
    });

    // Initialize room sliders (images only)
    $('.room-slider').each(function() {
        $(this).owlCarousel({
            loop: true,
            margin: 0,
            nav: true,
            items: 1,
            dots: true,
            animateOut: 'fadeOut',
            animateIn: 'fadeIn',
            navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
            smartSpeed: 800,
            autoHeight: false,
            autoplay: true,
            autoplayTimeout: 3000
        });
    });

    // Set background images
    $('.hs-item.set-bg, .rs-item.set-bg').each(function() {
        const bg = $(this).data('setbg');
        $(this).css('background-image', 'url(' + bg + ')');
    });

   $(document).ready(function() {
    const guests = parseInt("<?php echo intval($guests); ?>", 10) || 0;

    $('#payNowBtn').click(function(e) {
        e.preventDefault();

        let selectedRooms = [];
        let totalCapacity = 0;

        // Sum capacity of all selected rooms
        $('.room-select:checked').each(function() {
            const roomUid = $(this).data('room-uid');
            const capacity = parseInt($(this).data('capacity')) || 0;
            totalCapacity += capacity;
            selectedRooms.push(roomUid);
        });

        // Check if at least one room is selected
        if (selectedRooms.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No room selected',
                text: 'Please select at least one room.'
            });
            return;
        }

        // Check if total capacity is enough for guests
        if (totalCapacity < guests) {
            Swal.fire({
                icon: 'error',
                title: 'Capacity insufficient',
                text: `Total capacity of selected rooms (${totalCapacity}) is less than number of guests (${guests}). Please select more rooms.`
            });
            return;
        }

        // Validate check-in and check-out dates
        const checkIn = "<?php echo htmlspecialchars($checkIn ?? ''); ?>";
        const checkOut = "<?php echo htmlspecialchars($checkOut ?? ''); ?>";
        if (!checkIn || !checkOut) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Dates',
                text: 'Please provide valid check-in and check-out dates.'
            });
            return;
        }

        // Redirect to booking.php with selected rooms
        window.location.href = `booking.php?lodgeUid=<?php echo urlencode($lodgeUid); ?>&checkIn=${checkIn}&checkOut=${checkOut}&guests=${guests}&rooms=${selectedRooms.join(',')}`;
    });
});

});


    </script>
</body>

</html>