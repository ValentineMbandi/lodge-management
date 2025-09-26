<?php
// Start session
session_start();
require 'connection.php';
$conn = db_connection();

if (!$conn) {
    error_log("report.php: Database connection failed: " . mysqli_connect_error());
    die("Database connection failed: " . mysqli_connect_error());
}

// Check if user is logged in
if (!isset($_SESSION['userUid'])) {
    header('Location: signin.php');
    exit;
}

// Set time zone for consistency
date_default_timezone_set('Africa/Dar_es_Salaam');

// Fetch lodgeUid for the logged-in user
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

// Initialize date range (empty by default to show all bookings)
$fromDate = isset($_POST['from_date']) && !empty($_POST['from_date']) ? $_POST['from_date'] : '';
$toDate = isset($_POST['to_date']) && !empty($_POST['to_date']) ? $_POST['to_date'] : '';
$report = [];

// Fetch bookings, optionally filtered by bookingTime
$sql = "
    SELECT 
        b.bookingUid,
        b.checkInDate,
        b.checkOutDate,
        b.numberOfPeople,
        b.bookingStatus,
        b.bookingTime,
        r.roomNumber,
        r.roomPrice AS pricePerDay,
        DATEDIFF(b.checkOutDate, b.checkInDate) AS daysBooked,
        DATEDIFF(b.checkOutDate, b.checkInDate) * r.roomPrice AS totalAmount
    FROM booking b
    JOIN room r ON b.roomUid = r.roomUid
    WHERE r.lodgeUid = ?
        AND b.bookingStatus IN ('booked', 'checked_in')
        AND b.bookingUid IS NOT NULL
";

// Add bookingTime filter if provided
if (!empty($fromDate) && !empty($toDate)) {
    $sql .= " AND b.bookingTime BETWEEN ? AND ?";
}

$sql .= " ORDER BY b.bookingTime DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("report.php: Prepare failed: " . $conn->error);
    die("Prepare failed: " . $conn->error);
}

// Bind parameters
if (!empty($fromDate) && !empty($toDate)) {
    $toDateEnd = $toDate . ' 23:59:59'; // Cover the entire end day
    $stmt->bind_param("iss", $lodgeUid, $fromDate, $toDateEnd);
} else {
    $stmt->bind_param("i", $lodgeUid);
}

if (!$stmt->execute()) {
    error_log("report.php: Query execution failed: " . $stmt->error);
    die("Query execution failed: " . $stmt->error);
}
$result = $stmt->get_result();
$report = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate total revenue
$grandTotal = 0;
foreach ($report as $row) {
    $grandTotal += $row['totalAmount'] ?? 0;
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
    <title>Sona | Report</title>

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
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
        }

        .header-section {
            position: relative;
            z-index: 1000;
            background: #fff;
        }

        .hero-section {
            position: absolute;
            top: 80px;
            left: 0;
            width: 100%;
            height: calc(100vh - 80px);
            z-index: 0;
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
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            margin: 20px auto;
            max-width: 1200px;
            border-radius: 8px;
        }

        .report-section {
            margin: 40px 0;
            text-align: center;
        }

        .report-section h3 {
            font-size: 26px;
            font-weight: 700;
            color: #dfa974;
            margin-bottom: 20px;
            border-bottom: 3px solid #dfa974;
            display: inline-block;
            padding-bottom: 6px;
        }

        .calendar-form {
            margin-bottom: 20px;
            text-align: center;
        }

        .calendar-form input[type="date"],
        .calendar-form button {
            padding: 10px 14px;
            font-size: 15px;
            border-radius: 6px;
            border: 1px solid #ddd;
            outline: none;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .calendar-form input[type="date"]:focus {
            border-color: #dfa974;
            box-shadow: 0 0 8px rgba(223, 169, 116, 0.3);
        }

        .calendar-form button {
            background: #dfa974;
            color: #fff;
            border: none;
            cursor: pointer;
            font-weight: 600;
        }

        .calendar-form button:hover {
            background: #c68959;
        }

        .report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
            border-radius: 10px;
            overflow: hidden;
        }

        .report-table th {
            background-color: #dfa974;
            color: #fff;
            padding: 14px;
            text-align: left;
            font-size: 16px;
            font-weight: 600;
        }

        .report-table td {
            padding: 12px;
            font-size: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
        }

        .report-table tr:nth-child(even) {
            background-color: #fdf9f6;
        }

        .report-table tr:hover {
            background-color: #f7e7d8;
            transition: background-color 0.3s ease;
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
                                    <li><a href="logmanager.php">Home</a></li>
                                    <li><a href="./rooms.php">Rooms</a></li>
                                    <li class="active"><a href="./report.php">Report</a></li>
                                    <li><a href="./addreceptionist.php">Add Receptionist</a></li>
                                    <li><a href="./updateinfo.php">Update Info</a></li>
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
        <section class="report-section">
            <div class="container">
                <h3>Bookings Report</h3>
                <form class="calendar-form" method="POST">
                    <label>Booking Date From:</label>
                    <input type="date" id="from_date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
                    <label>Booking Date To:</label>
                    <input type="date" id="to_date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
                    <button type="submit" name="generate_report" class="btn btn-primary" style="background-color: #dfa974; border: none; color: white;">Generate Report</button>
                </form>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Check-in Date</th>
                            <th>Check-out Date</th>
                            <th>Booking Time</th>
                            <th>Number of People</th>
                            <th>Booking Status</th>
                            <th>Room Number</th>
                            <th>Total Amount (Tsh)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($report)): ?>
                            <tr>
                                <td colspan="8">No bookings found for the selected criteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($report as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['bookingUid']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['checkInDate']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['checkOutDate']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['bookingTime']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['numberOfPeople']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['bookingStatus']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['roomNumber']); ?></td>
                                    <td><?php echo number_format($booking['totalAmount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight: bold; background-color: #fdf3e7;">
                                <td colspan="7" style="text-align: right;">Total Revenue:</td>
                                <td><?php echo number_format($grandTotal, 2); ?></td>
                            </tr>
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
        $(document).ready(function() {
            $("#from_date, #to_date").datepicker({
                dateFormat: "yy-mm-dd",
                maxDate: 0 // Disable future dates
            });
        });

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