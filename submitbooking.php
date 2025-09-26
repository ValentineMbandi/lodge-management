<?php
// Start output buffering
ob_start();

// Enable error logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);

try {
    // Database connection
    $host = 'localhost';
    $dbname = 'lodgemanagement';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    error_log("Database connection successful in submitbooking.php");

    $timezone = new DateTimeZone("Africa/Dar_es_Salaam");
    $now = new DateTime("now", $timezone);
    $nowStr = $now->format("Y-m-d H:i:s");

    // GET parameters
    $roomUids = isset($_GET['rooms']) ? array_filter(explode(',', $_GET['rooms']), fn($id) => is_numeric($id)) : [];
    $roomUids = array_map('intval', $roomUids);
    $checkIn = $_GET['checkIn'] ?? null;
    $checkOut = $_GET['checkOut'] ?? null;
    $numberOfPeople = isset($_GET['guests']) && is_numeric($_GET['guests']) && (int)$_GET['guests'] > 0 ? (int)$_GET['guests'] : 1;

    if (empty($roomUids) || !$checkIn || !$checkOut) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Missing parameters (rooms, checkIn, checkOut).',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    if (!DateTime::createFromFormat('Y-m-d', $checkIn) || !DateTime::createFromFormat('Y-m-d', $checkOut)) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Invalid date format.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    // POST data
    $firstname = filter_input(INPUT_POST, 'firstname', FILTER_SANITIZE_STRING);
    $lastname  = filter_input(INPUT_POST, 'lastname', FILTER_SANITIZE_STRING);
    $gender    = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $age       = filter_input(INPUT_POST, 'age', FILTER_VALIDATE_INT);
    $tribe     = filter_input(INPUT_POST, 'tribe', FILTER_SANITIZE_STRING);
    $phone     = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $place_from = filter_input(INPUT_POST, 'place_from', FILTER_SANITIZE_STRING);
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);

    if (!$firstname || !$lastname || !$gender || !$age || !$tribe || !$phone || !$place_from || !$payment_method) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'All fields are required.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    if (!in_array($gender, ['Male', 'Female'])) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Invalid gender.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    if ($age < 0 || $age > 150) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Invalid age.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    $valid_payment_methods = ['airtel-money', 'Mpesa', 'Mix by yas', 'Halo pesa'];
    if (!in_array($payment_method, $valid_payment_methods)) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Invalid payment method.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    if (!preg_match('/\+?[0-9]{10,20}/', $phone)) {
        ob_end_clean();
        die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
             <script>
                 document.addEventListener('DOMContentLoaded', function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Error',
                         text: 'Invalid phone number.',
                         confirmButtonColor: '#d33'
                     }).then(() => window.history.back());
                 });
             </script>");
    }

    // STEP 1: CHECK IF GUEST EXISTS
    $stmt = $pdo->prepare("SELECT guestUid FROM guest WHERE phone = :phone LIMIT 1");
    $stmt->execute([':phone' => $phone]);
    $guest = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($guest) {
        $guestUid = $guest['guestUid'];
    } else {
        $stmtInsertGuest = $pdo->prepare("
            INSERT INTO guest (firstname, lastname, age, tribe, place_from, payment_method, gender, phone, createdAt)
            VALUES (:firstname, :lastname, :age, :tribe, :place_from, :payment_method, :gender, :phone, NOW())
        ");
        $stmtInsertGuest->execute([
            ':firstname' => $firstname,
            ':lastname' => $lastname,
            ':age' => $age,
            ':tribe' => $tribe,
            ':place_from' => $place_from,
            ':payment_method' => $payment_method,
            ':gender' => $gender,
            ':phone' => $phone
        ]);
        $guestUid = $pdo->lastInsertId();
    }

    // STEP 2: CHECK ROOM STATUS (overlaps)
    $placeholders = [];
    $params = [':checkIn' => $checkIn, ':checkOut' => $checkOut];
    foreach ($roomUids as $index => $roomUid) {
        $placeholder = ":roomUid$index";
        $placeholders[] = $placeholder;
        $params[$placeholder] = $roomUid;
    }
    $placeholderString = implode(',', $placeholders);
    $stmtCheck = $pdo->prepare("
        SELECT r.roomUid, r.roomNumber, b.bookingUid
        FROM room r
        LEFT JOIN booking b ON r.roomUid = b.roomUid 
            AND b.bookingStatus = 'booked'
            AND (
                b.checkInDate <= :checkOut
                AND b.checkOutDate >= :checkIn
            )
        WHERE r.roomUid IN ($placeholderString)
    ");
    $stmtCheck->execute($params);
    $roomStatuses = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);

    foreach ($roomStatuses as $roomStatus) {
        if ($roomStatus['bookingUid']) {
            ob_end_clean();
            die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                 <script>
                     document.addEventListener('DOMContentLoaded', function() {
                         Swal.fire({
                             icon: 'error',
                             title: 'Oops!',
                             html: 'Room <b>{$roomStatus['roomNumber']}</b> is already booked on that selected time soo please choose other rooms.',
                             confirmButtonText: 'OK',
                             confirmButtonColor: '#d33'
                         }).then(() => window.history.back());
                     });
                 </script>");
        }
    }

    // STEP 3: INSERT BOOKINGS & GENERATE CODES
    $bookingUids = [];
    $accessCodes = [];

    $checkInDate = new DateTime($checkIn, $timezone);
    $checkOutDate = new DateTime($checkOut, $timezone);
    $today = $now->format("Y-m-d");

    $validFrom = ($checkInDate->format("Y-m-d") === $today) ? $now->format("Y-m-d H:i:s") : $checkInDate->setTime(0,0,0)->format("Y-m-d H:i:s");
    $validTo = $checkOutDate->setTime(10,0,0)->format("Y-m-d H:i:s");

    $stmtBooking = $pdo->prepare("
        INSERT INTO booking (roomUid, checkInDate, checkOutDate, numberOfPeople, bookingStatus, bookingTime, guestUid)
        VALUES (:roomUid, :checkIn, :checkOut, :numberOfPeople, 'booked', :bookingTime, :guestUid)
    ");
    $stmtCode = $pdo->prepare("
        INSERT INTO code (codeUid, bookingUid, accessCode, codeType, validFrom, validTo)
        VALUES (:codeUid, :bookingUid, :accessCode, 'Guest', :validFrom, :validTo)
    ");

    foreach ($roomStatuses as $room) {
        $roomUid = $room['roomUid'];
        $roomNumber = $room['roomNumber'];

        $stmtBooking->execute([
            ':roomUid' => $roomUid,
            ':checkIn' => $checkInDate->format("Y-m-d H:i:s"),
            ':checkOut' => $validTo,
            ':numberOfPeople' => $numberOfPeople,
            ':bookingTime' => $now->format("Y-m-d H:i:s"),
            ':guestUid' => $guestUid
        ]);
        $bookingUid = $pdo->lastInsertId();
        $bookingUids[] = $bookingUid;

        $accessCode = mt_rand(1000, 9999);
        $codeUid = uniqid('cd_');
        $stmtCode->execute([
            ':codeUid' => $codeUid,
            ':bookingUid' => $bookingUid,
            ':accessCode' => $accessCode,
            ':validFrom' => $validFrom,
            ':validTo' => $validTo
        ]);

        $accessCodes[$roomNumber] = $accessCode;
    }

    // STEP 4: SHOW SUCCESS ALERT
    $accessListHtml = '';
    foreach ($accessCodes as $roomNumber => $code) {
        $accessListHtml .= "Room door code <b>$roomNumber</b>: <b>$code</b><br>";
    }

    ob_end_clean();
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Booking Confirmed</title>
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
</head>
<body>
<script>
    Swal.fire({
        title: 'Booking Confirmed!',
        html: '$accessListHtml<br>Valid From: <b>$validFrom</b><br>Valid To: <b>$validTo</b>',
        icon: 'success',
        confirmButtonText: 'OK',
        confirmButtonColor: '#28a745'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'index.php';
        }
    });
</script>
</body>
</html>";

} catch (PDOException $e) {
    ob_end_clean();
    error_log("Database error in submitbooking.php: " . $e->getMessage());
    die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
         <script>
             document.addEventListener('DOMContentLoaded', function() {
                 Swal.fire({
                     icon: 'error',
                     title: 'Error',
                     text: 'Database error: " . htmlspecialchars($e->getMessage()) . "',
                     confirmButtonColor: '#d33'
                 }).then(() => window.history.back());
             });
         </script>");
} catch (Exception $e) {
    ob_end_clean();
    error_log("Unexpected error in submitbooking.php: " . $e->getMessage());
    die("<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
         <script>
             document.addEventListener('DOMContentLoaded', function() {
                 Swal.fire({
                     icon: 'error',
                     title: 'Error',
                     text: 'Error: " . htmlspecialchars($e->getMessage()) . "',
                     confirmButtonColor: '#d33'
                 }).then(() => window.history.back());
             });
         </script>");
};