<?php
session_start();
require 'connection.php';
$conn = db_connection();

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Check if user is logged in
if (!isset($_SESSION['userUid'])) {
    header('Location: signin.php');
    exit;
}

// Fetch lodgeUid for the user
$userId = $conn->real_escape_string($_SESSION['userUid']);
$lodgeUid = null;
$stmt = $conn->prepare("SELECT lodgeUid FROM lodge WHERE lodgeCreatedBy = ?");
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $lodgeUid = $result->fetch_assoc()['lodgeUid'];
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: 'Error',
                      text: 'No lodge found for this user.',
                      icon: 'error',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '#d33'
                  }).then(() => {
                      window.location.href = 'logmanager.php';
                  });
              });
          </script>";
    exit;
}
$stmt->close();

// Fetch rooms in use (exclude rooms whose checkout datetime has passed)
$stmt = $conn->prepare("
    SELECT r.roomUid, r.roomNumber, r.roomType, r.roomPrice, b.bookingStatus, b.checkOutDate
    FROM room r
    JOIN booking b ON r.roomUid = b.roomUid
    WHERE r.lodgeUid = ? 
      AND b.bookingStatus IN ('booked', 'checked_in')
      AND b.checkOutDate >= NOW()
");
$stmt->bind_param("s", $lodgeUid);
$stmt->execute();
$roomsInUse = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Rooms not in use
$stmt = $conn->prepare("
    SELECT roomUid, roomNumber, roomType, roomPrice
    FROM room
    WHERE lodgeUid = ? 
      AND roomUid NOT IN (
          SELECT roomUid 
          FROM booking 
          WHERE bookingStatus IN ('booked', 'checked_in')
            AND checkOutDate >= NOW()
      )
");
$stmt->bind_param("s", $lodgeUid);
$stmt->execute();
$roomsNotInUse = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
session_write_close();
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
            height: 100%;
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

        .rooms-section {
            margin: 40px 0;
            text-align: center;
        }

        .rooms-section h3 {
            font-size: 28px;
            font-weight: 700;
            color: #dfa974;
            margin-bottom: 20px;
            border-bottom: 3px solid #dfa974;
            display: inline-block;
            padding-bottom: 6px;
        }

        .rooms-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            border-radius: 10px;
            overflow: hidden;
        }

        .rooms-table th {
            background-color: #dfa974;
            color: #fff;
            padding: 14px;
            text-align: left;
            font-size: 16px;
            font-weight: 600;
        }

        .rooms-table td {
            padding: 12px;
            font-size: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
        }

        .rooms-table tr:nth-child(even) {
            background-color: #fdf9f6;
        }

        .rooms-table tr:hover {
            background-color: #f7e7d8;
            transition: background-color 0.3s ease;
        }


        #signoutBtn {
            display: inline-block;
            padding: 10px 20px;
            background-color: transparent;
            /* No background */
            color: #000;
            /* Black text */
            text-decoration: none;
            /* Remove underline */
            font-weight: bold;
            border: 1px solid #dfa974;
            /* Optional: border to make it look like a button */
            border-radius: 5px;
            transition: background 0.3s ease, color 0.3s ease;
        }

        #signoutBtn:hover {
            background-color: #dfa974;
            /* Black background on hover */
            color: #fff;
            /* White text on hover */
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
                                    <li><a href="logmanager.php">Home</a></li>
                                    <li class="active"><a href="./rooms.php">Rooms</a></li>
                                    <li><a href="./report.php">Report</a>

                                    </li>
                                    <li><a href="./addreceptionist.php">Add Receptionist</a></li>
                                    <li><a href="./updateinfo.php">Update info</a></li>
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
            <div class="container">
                <h3>Rooms Booked</h3>
                <table class="rooms-table">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Room Price</th>
                            <th>Booking Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($roomsInUse)): ?>
                            <tr>
                                <td colspan="4">No rooms in use.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($roomsInUse as $room): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($room['roomNumber']); ?></td>
                                    <td><?php echo htmlspecialchars($room['roomType']); ?></td>
                                    <td><?php echo htmlspecialchars($room['roomPrice']); ?></td>
                                    <td><?php echo htmlspecialchars($room['bookingStatus']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <h3>Rooms Not in Use</h3>
                <table class="rooms-table">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Room Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($roomsNotInUse)): ?>
                            <tr>
                                <td colspan="3">No rooms available.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($roomsNotInUse as $room): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($room['roomNumber']); ?></td>
                                    <td><?php echo htmlspecialchars($room['roomType']); ?></td>
                                    <td><?php echo htmlspecialchars($room['roomPrice']); ?></td>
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