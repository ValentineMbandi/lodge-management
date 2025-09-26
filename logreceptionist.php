<?php
session_start();
date_default_timezone_set('Africa/Dar_es_Salaam'); // Ensure times match your zone

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "lodgemanagement";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("logreceptionist.php: Connection failed: " . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

// Initialize
$lodgeName = "Your Lodge";
$lodgeUid = null;
$lodgePicture = "img/default-lodge.jpg";

// Check if receptionist is logged in
if (!isset($_SESSION['userUid']) || $_SESSION['userRole'] != 1) {
    header('Location: signin.php');
    exit;
}

$userId = $conn->real_escape_string($_SESSION['userUid']);

// Get lodgeUid linked to this receptionist
$stmt = $conn->prepare("SELECT lodgeUid FROM user WHERE userUid = ? AND userRole = 1 LIMIT 1");
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $lodgeUid = $row['lodgeUid'];
}
$stmt->close();

// If lodgeUid exists, fetch lodge name & picture
if ($lodgeUid) {
    $stmt = $conn->prepare("SELECT lodgeName, picture FROM lodge WHERE lodgeUid = ? LIMIT 1");
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lodgeName = htmlspecialchars($row['lodgeName']);
        $lodgePicture = !empty($row['picture']) ? $row['picture'] : "img/default-lodge.jpg";
    }
    $stmt->close();
}

// Initialize metrics
$totalRooms = $roomsBooked = $roomsAvailable = $pendingClean = $cleanedToday = 0;

if ($lodgeUid) {
    // Total Rooms
    $stmt = $conn->prepare("SELECT COUNT(*) as total_rooms FROM room WHERE lodgeUid = ?");
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $result = $stmt->get_result();
    $totalRooms = $result->num_rows > 0 ? $result->fetch_assoc()['total_rooms'] : 0;
    $stmt->close();

    // Rooms Booked / In Use
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT b.roomUid) as rooms_booked
        FROM booking b
        JOIN room r ON b.roomUid = r.roomUid
        WHERE r.lodgeUid = ? AND b.bookingStatus IN ('booked', 'checked_in')
    ");
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $result = $stmt->get_result();
    $roomsBooked = $result->num_rows > 0 ? $result->fetch_assoc()['rooms_booked'] : 0;
    $stmt->close();

    // Rooms Available
    $roomsAvailable = $totalRooms - $roomsBooked;

    // Pending Cleanliness: Rooms without housekeeper code between 10:00 and 15:00
    $currentTime = date('H:i:s');
    if ($currentTime >= '10:00:00' && $currentTime <= '15:00:00') {
        $stmt = $conn->prepare("
            SELECT COUNT(DISTINCT r.roomUid) as pending_clean
            FROM room r
            LEFT JOIN code c ON r.roomUid = c.roomUid
                AND c.codeType = 'housekeeper'
                AND DATE(c.validFrom) = CURDATE()
                AND c.validFrom <= NOW()
                AND c.validTo >= NOW()
            WHERE r.lodgeUid = ?
                AND c.codeUid IS NULL
        ");
        $stmt->bind_param("s", $lodgeUid);
        $stmt->execute();
        $result = $stmt->get_result();
        $pendingClean = $result->num_rows > 0 ? $result->fetch_assoc()['pending_clean'] : 0;
        $stmt->close();
    } else {
        $pendingClean = 0; // Outside 10:00-15:00, show 0
    }

    // Cleaned Today: Rooms with housekeeper code used today
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT cal.roomUid) as cleaned_today
        FROM code_access_log cal
        JOIN code c ON cal.codeUid = c.codeUid
        JOIN room r ON cal.roomUid = r.roomUid
        WHERE r.lodgeUid = ?
            AND c.codeType = 'housekeeper'
            AND DATE(cal.access_time) = CURDATE()
    ");
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $result = $stmt->get_result();
    $cleanedToday = $result->num_rows > 0 ? $result->fetch_assoc()['cleaned_today'] : 0;
    $stmt->close();
}

// Handle success case
if (isset($_GET['login']) && $_GET['login'] === 'success') {
    $userName = isset($_SESSION['userName']) ? htmlspecialchars($_SESSION['userName']) : 'User';
    session_write_close(); // Close session to avoid locking
    echo "
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Welcome to the System!',
                text: 'Hello, $userName! You have successfully logged in.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3085d6'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logreceptionist.php';
                }
            });
        });
    </script>";
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Sona Template">
    <meta name="keywords" content="Sona, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Sona | Dashboard</title>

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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Custom CSS for Containers -->
    <style>
        .metrics-container {
            display: flex;
            justify-content: space-around;
            margin-top: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .metric-box {
            background-color: #fff;
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            width: 18%;
            min-width: 150px;
            margin: 10px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .metric-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .metric-box h4 {
            margin: 0 0 12px;
            font-size: 1.3em;
            color: #333;
            font-weight: 700;
        }

        .metric-box p {
            font-size: 2em;
            color: #dfa974;
            margin: 0;
            font-weight: 700;
        }

        /* Responsive for smaller screens */
        @media (max-width: 768px) {
            .metric-box {
                width: 45%;
            }
        }

        @media (max-width: 480px) {
            .metric-box {
                width: 90%;
            }
        }

        #signoutBtn {
            display: inline-block;
            padding: 10px 20px;
            background-color: transparent;
            color: #000;
            text-decoration: none;
            font-weight: bold;
            border: 1px solid #dfa974;
            border-radius: 5px;
            transition: background 0.3s ease, color 0.3s ease;
        }

        #signoutBtn:hover {
            background-color: #dfa974;
            color: #fff;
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
            <div class="col-lg-12">
                <div class="tn-right"></div>
            </div>
        </div>
        <div class="menu-item">
            <div class="container">
                <div class="row">
                    <div class="col-lg-2">
                        <div class="logo">
                            <a href="./logmanager.php">
                                <img src="sonaklogo.jpg" alt="">
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-10">
                        <div class="nav-menu">
                            <nav class="mainmenu">
                                <ul>
                                    <li class="active"><a href="logreceptionist.php">Home</a></li>
                                    <li><a href="roomreceptionist.php">Rooms</a></li>
                                    <li><a href="checkin-checkout.php">Check-ins and Check-outs</a></li>
                                    <li><a href="cleanliness.php">Cleanliness</a></li>
                                    <li><a href="bookreceptionist.php">Booking</a></li>
                                    <a href="./signin.php" id="signoutBtn" class="primary-pin">Logout</a>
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
                <div class="col-lg-6"></div>
                <div class="col-xl-9 col-lg-10 offset-xl-2 offset-lg-1">
                    <div class="booking-form">
                        <!-- Lodge Name -->
                        <h2 style="text-align:center; color:#dfa974; font-weight:bold; margin-bottom:30px;">
                            <?php echo $lodgeName; ?>
                        </h2>

                        <!-- Metrics -->
                        <div class="metrics-container">
                            <div class="metric-box">
                                <h4>Total Rooms</h4>
                                <p><?php echo $totalRooms; ?></p>
                            </div>
                            <div class="metric-box">
                                <h4>Rooms Booked</h4>
                                <p><?php echo $roomsBooked; ?></p>
                            </div>
                            <div class="metric-box">
                                <h4>Rooms Available</h4>
                                <p><?php echo $roomsAvailable; ?></p>
                            </div>
                            <div class="metric-box">
                                <h4>Pending Cleanliness</h4>
                                <p id="pendingCleanCount"><?php echo $pendingClean; ?></p>
                            </div>
                            <div class="metric-box">
                                <h4>Cleaned Today</h4>
                                <p><?php echo $cleanedToday; ?></p>
                            </div>
                        </div>
                        <!-- Lodge Picture -->
                        <div style="text-align:center; margin:20px 0;">
                            <img src="<?php echo $lodgePicture; ?>"
                                alt="<?php echo $lodgeName; ?> Picture"
                                style="
                                    width: 90%;
                                    max-width: 1200px;
                                    height: auto;
                                    border-radius: 12px;
                                    box-shadow: 0 6px 20px rgba(0,0,0,0.25);
                                    object-fit: cover;
                                ">
                        </div>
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
                        <div class="ft-signin">
                            <h6>Contact Us</h6>
                            <ul>
                                <li>(12) 345 67890</li>
                                <li>info.colorlib@gmail.com</li>
                                <li>856 Cordia Extension Apt. 356, Lake, United States</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-3 offset-lg-1">
                        <div class="ft-newslatter">
                            <h6>Newsletter</h6>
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
                    <div class="col-lg-7">
                        <ul>
                            <li><a href="#">Contact</a></li>
                            <li><a href="#">Terms of use</a></li>
                            <li><a href="#">Privacy</a></li>
                            <li><a href="#">Environmental Policy</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-5">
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.getElementById('signoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Are you sure?',
                text: "Do you really want to log out?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dfa974',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, log me out',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        });
    </script>
</body>

</html>