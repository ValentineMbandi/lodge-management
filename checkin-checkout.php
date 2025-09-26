<?php
session_start();
require 'connection.php';
$conn = db_connection();

// Only receptionist
if (!isset($_SESSION['userUid']) || $_SESSION['userRole'] != 1) {
    header('Location: signin.php');
    exit;
}

// Get lodge assigned to receptionist from user table
$userId = $_SESSION['userUid'];
$stmt = $conn->prepare("SELECT lodgeUid FROM user WHERE userUid = ?");
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();
$lodgeUid = ($result->num_rows > 0) ? $result->fetch_assoc()['lodgeUid'] : null;
$stmt->close();

$bookings = [];
if ($lodgeUid) {
    // Get bookings for this lodge
    $stmt = $conn->prepare("
        SELECT 
            b.bookingUid, r.roomNumber, r.roomType, b.checkInDate, b.checkOutDate,
            g.firstname, g.lastname
        FROM booking b
        JOIN room r ON b.roomUid = r.roomUid
        JOIN guest g ON b.guestUid = g.guestUid
        WHERE r.lodgeUid = ?
        ORDER BY b.checkInDate ASC
    ");
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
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
    <title>Sona | Rooms</title>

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

    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            font-family: 'Cabin', sans-serif;
        }

        .header-section {
            position: relative;
            z-index: 1000;
            /* Ensure header is above carousel */
            background: #fff;
            /* Solid background to avoid carousel overlap */
        }

        .hero-section {
            position: absolute;
            top: 80px;
            /* Reduced to minimize gap below header, matching report.php */
            left: 0;
            width: 100%;
            height: calc(100vh - 80px);
            /* Cover content area below header */
            z-index: 0;
            /* Place carousel behind content */
        }

        .hero-slider.owl-carousel {
            height: 100%;
        }

        .hero-slider .hs-item {
            height: calc(100vh - 80px);
            background-size: cover;
            background-position: center;
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
            /* Ensure content is above carousel */
            background: rgba(255, 255, 255, 0.9);
            /* Semi-transparent white for readability */
            padding: 20px;
            margin: 20px auto;
            max-width: 1200px;
            border-radius: 8px;
        }

        .rooms-section h2 {
            font-size: 32px;
            font-weight: 700;
            color: #dfa974;
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 3px solid #dfa974;
            display: inline-block;
            padding-bottom: 8px;
        }

        .checkin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            table-layout: fixed;
        }

        .checkin-table th {
            background-color: #dfa974;
            color: #fff;
            font-weight: 600;
            font-size: 16px;
            text-align: center;
            padding: 15px;
        }

        .checkin-table td {
            padding: 12px 10px;
            font-size: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
            text-align: center;
            word-wrap: break-word;
        }

        .checkin-table tr:nth-child(even) {
            background-color: #fdf9f6;
        }

        .checkin-table tr:hover {
            background-color: #f7e7d8;
            transform: scale(1.01);
            transition: all 0.3s ease;
        }

        /* Signout button */
        #signoutBtn {
            display: inline-block;
            padding: 10px 20px;
            background-color: transparent;
            color: #000;
            text-decoration: none;
            font-weight: bold;
            border: 1px solid #dfa974;
            border-radius: 5px;
            transition: 0.3s ease;
        }

        #signoutBtn:hover {
            background-color: #dfa974;
            color: #fff;
        }

        /* Mobile responsiveness */
        @media (max-width: 768px) {

            .checkin-table th,
            .checkin-table td {
                font-size: 14px;
                padding: 8px;
            }

            .rooms-section h2 {
                font-size: 26px;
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
                                    <li><a href="logreceptionist.php">Home</a></li>
                                    <li><a href="roomreceptionist.php">Rooms</a></li>
                                    <li class="active"><a href="checkin-checkout.php">check-ins and check-outs</a>

                                    </li>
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
        <div class="hero-slider owl-carousel">
            <div class="hs-item set-bg" data-setbg="img/hero/hero-1.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-2.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-3.jpg"></div>
        </div>
    </section>
    <!-- Hero Section End -->

    <!-- Content Wrapper Begin -->
    <div class="content-wrapper">
        <section class="rooms-section">
            <h2>Check-ins & Check-outs</h2>
            <table class="checkin-table">
                <thead>
                    <tr>
                        <th>Room Number</th>
                        <th>Room Type</th>
                        <th>Guest Name</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="5">No bookings found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><?= htmlspecialchars($b['roomNumber']) ?></td>
                                <td><?= htmlspecialchars($b['roomType']) ?></td>
                                <td><?= htmlspecialchars($b['firstname'] . ' ' . $b['lastname']) ?></td>
                                <td><?= htmlspecialchars($b['checkInDate']) ?></td>
                                <td><?= htmlspecialchars($b['checkOutDate']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>


    </div>
    </section>
    </div>
    <!-- Content Wrapper End -->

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
            e.preventDefault(); // Prevent default link behavior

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
                    // Redirect to logout page or perform logout action
                    window.location.href = 'logout.php'; // Change to your logout file
                }
            });
        });
    </script>
</body>

</html>