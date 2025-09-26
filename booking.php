<?php
// Start output buffering
ob_start();

// Enable error logging, disable display for production
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

try {
    // Database connection
    $host = 'localhost';
    $dbname = 'lodgemanagement';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch latest guest selection
    $stmt = $pdo->query("SELECT checkIn, checkOut, guests FROM guestSelection ORDER BY createdAt DESC LIMIT 1");
    $selection = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$selection) {
        ob_end_clean();
        die("<script>showError('No booking selection found.');</script>");
    }

    $checkIn = $selection['checkIn'];
    $checkOut = $selection['checkOut'];
    $guestCountFromDB = $selection['guests'] ?? 0;

    // Get room IDs from GET
    $roomUids = [];
    if (isset($_GET['rooms'])) {
        $roomUids = array_filter(explode(',', $_GET['rooms']), fn($id) => is_numeric($id));
        $roomUids = array_map('intval', $roomUids);
    }

    if (empty($roomUids)) {
        ob_end_clean();
        die("<script>showError('No rooms selected for booking.');</script>");
    }

    // Determine number of guests
    $numberOfClients = isset($_GET['guests']) && is_numeric($_GET['guests']) && (int)$_GET['guests'] > 0 
        ? (int)$_GET['guests'] 
        : $guestCountFromDB;

    if ($numberOfClients <= 0) {
        ob_end_clean();
        die("<script>showError('The number of guests must be greater than 0.');</script>");
    }

    // Check total room capacity
    $placeholders = implode(',', array_fill(0, count($roomUids), '?'));
    $stmt = $pdo->prepare("SELECT SUM(capacity) as totalCapacity FROM room WHERE roomUid IN ($placeholders)");
    $stmt->execute($roomUids);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalCapacity = (int)($row['totalCapacity'] ?? 0);

    if ($numberOfClients > $totalCapacity) {
        ob_end_clean();
        die("<script>showError('Selected rooms cannot accommodate $numberOfClients guests. Maximum capacity is $totalCapacity.');</script>");
    }

    // Fetch room details
    $stmt = $pdo->prepare("SELECT roomNumber, roomType FROM room WHERE roomUid IN ($placeholders)");
    $stmt->execute($roomUids);
    $roomDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $roomDisplay = array_map(fn($room) => "Room {$room['roomNumber']} ({$room['roomType']})", $roomDetails);

} catch (Exception $e) {
    ob_end_clean();
    die("<script>showError('An unexpected error occurred. Please try again later.');</script>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay - SONAK Lodge Booking</title>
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
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            font-family: 'Cabin', sans-serif;
        }
        .animated-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('img/hero/hero-1.jpg') no-repeat center center;
            background-size: cover;
            animation: slideBackground 15s infinite linear;
            z-index: -1;
        }
        @keyframes slideBackground {
            0% { background-image: url('img/hero/hero-1.jpg'); }
            33% { background-image: url('img/hero/hero-2.jpg'); }
            66% { background-image: url('img/hero/hero-3.jpg'); }
            100% { background-image: url('img/hero/hero-1.jpg'); }
        }
        .booking-form {
            max-width: 500px;
            margin: 40px auto;
            padding: 30px;
            background-color: #fff8f0;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .booking-form h2 {
            text-align: center;
            color: #5c4b3b;
            margin-bottom: 20px;
        }
        .booking-form .info p {
            margin: 5px 0;
            font-size: 16px;
            color: #333;
        }
        .booking-form input[type="text"],
        .booking-form input[type="email"],
        .booking-form input[type="number"],
        .booking-form input[type="date"],
        .booking-form select,
        .booking-form textarea {
            width: 100%;
            padding: 14px 18px;
            margin-bottom: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            background-color: #fdf7f0;
            transition: all 0.4s ease;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
            outline: none;
        }
        .booking-form input:focus,
        .booking-form select:focus,
        .booking-form textarea:focus {
            border-color: #dfa974;
            box-shadow: 0 0 10px rgba(223, 169, 116, 0.4);
            background-color: #fff8f0;
        }
        .booking-form ::placeholder {
            color: #b1a196;
        }
        .booking-form button {
            width: 100%;
            padding: 14px;
            font-size: 18px;
            font-weight: bold;
            color: #fff;
            background-color: #dfa974;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .booking-form button:hover {
            background-color: #c7864d;
            transform: translateY(-2px);
        }
        .booking-form select {
            background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" width="10" height="5"><path fill="%23333" d="M0 0l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 10px 5px;
            padding-right: 40px;
        }
        .booking-form label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #5c4b3b;
        }
        .booking-form .nice-select {
            width: 100%;
            margin-bottom: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            background-color: #fdf7f0;
            padding: 14px 18px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        .booking-form .nice-select .list {
            width: 100%;
            border-radius: 12px;
        }
        @media (max-width: 600px) {
            .booking-form {
                padding: 20px;
                margin: 20px;
            }
            .booking-form input,
            .booking-form select,
            .booking-form .nice-select,
            .booking-form textarea,
            .booking-form button {
                font-size: 15px;
                padding: 12px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="animated-background"></div>
    <div class="booking-form">
        <h2>Book Your Stay</h2>
        <div class="info">
            <p><strong>Check-In:</strong> <?php echo htmlspecialchars($checkIn); ?></p>
            <p><strong>Check-Out:</strong> <?php echo htmlspecialchars($checkOut); ?></p>
            <p><strong>Guests:</strong> <?php echo htmlspecialchars($numberOfClients); ?></p>
            <p><strong>Rooms Selected:</strong> <?php echo htmlspecialchars(implode(', ', $roomDisplay)); ?></p>
            <p><strong>Total Capacity:</strong> <?php echo htmlspecialchars($totalCapacity); ?> guests</p>
        </div>
        <form method="post" action="submitbooking.php?rooms=<?php echo htmlspecialchars(implode(',', $roomUids)); ?>&checkIn=<?php echo htmlspecialchars($checkIn); ?>&checkOut=<?php echo htmlspecialchars($checkOut); ?>&guests=<?php echo htmlspecialchars($numberOfClients); ?>">
            <label for="firstname">First Name</label>
            <input type="text" name="firstname" placeholder="First Name" class="booking-form-container" oninput="convertToUpperCase(this)" required>
            <label for="lastname">Last Name</label>
            <input type="text" name="lastname" placeholder="Last Name" class="booking-form-container" oninput="convertToUpperCase(this)" required>
            <label for="age">Age</label>
            <input type="number" name="age" placeholder="Age" min="0" max="150" required>
            <label for="gender">Gender</label>
            <select name="gender" required>
                <option value="" disabled selected>Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <label for="tribe">Tribe</label>
            <input type="text" name="tribe" placeholder="Tribe" class="booking-form-container" oninput="convertToUpperCase(this)" required>
            <label for="phone">Phone Number</label>
            <input type="text" name="phone" placeholder="Enter your phone number 0..." pattern="0\d{9}" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10)" required>
            <label for="place_from">Place Coming From</label>
            <input type="text" name="place_from" placeholder="Place Coming From" class="booking-form-container" oninput="convertToUpperCase(this)" required>
            <label for="payment_method">Payment Method</label>
            <select name="payment_method" required>
                <option value="" disabled selected>Select Payment Method</option>
                <option value="airtel-money">Airtel Money</option>
                <option value="Mpesa">Mpesa</option>
                <option value="Mix by yas">Mix by yas</option>
                <option value="Halo pesa">Halo pesa</option>
            </select>
            <button type="submit">Submit Booking</button>
        </form>
    </div>
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/page_dynamics.js"></script>
    <script>
        function convertToUpperCase(input) {
            input.value = input.value.toUpperCase();
        }

        function showError(message) {
            console.log('showError called with message:', message);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                confirmButtonColor: '#d33',
                showConfirmButton: true,
                confirmButtonText: 'Try Again',
                timer: message.includes('temporarily locked') ? 60000 : null
            }).then((result) => {
                if (result.isConfirmed && message.includes('temporarily locked')) {
                    window.location.reload();
                }
            });
        }

        // Debug asset loading
        $(document).ready(function() {
            console.log('jQuery loaded:', typeof $ !== 'undefined');
            console.log('SweetAlert2 loaded:', typeof Swal !== 'undefined');
            $('select').niceSelect();
            console.log('nice-select initialized for select elements');
            $('.nice-select').each(function() {
                console.log('nice-select applied to: ', $(this).prev('select').attr('name'));
            });
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>