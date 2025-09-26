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
    error_log("Database connection successful in check_room_availability.php");

    // Get POST data
    $roomUids = isset($_POST['roomUids']) && is_array($_POST['roomUids']) ? array_filter(array_map('intval', $_POST['roomUids']), fn($id) => $id > 0) : [];
    $checkIn = $_POST['checkIn'] ?? null;
    $checkOut = $_POST['checkOut'] ?? null;

    // Log input
    error_log("Input received: roomUids=" . json_encode($roomUids) . ", checkIn=$checkIn, checkOut=$checkOut");

    // Validate input
    if (empty($roomUids) || !$checkIn || !$checkOut) {
        error_log("Invalid input: roomUids=" . json_encode($roomUids) . ", checkIn=$checkIn, checkOut=$checkOut");
        header('Content-Type: application/json');
        echo json_encode(['available' => false, 'error' => 'Missing or invalid required parameters']);
        ob_end_flush();
        exit;
    }

    $checkInDate = DateTime::createFromFormat('Y-m-d', $checkIn);
    $checkOutDate = DateTime::createFromFormat('Y-m-d', $checkOut);
    if (!$checkInDate || !$checkOutDate || $checkInDate >= $checkOutDate) {
        error_log("Invalid date format or range: checkIn=$checkIn, checkOut=$checkOut");
        header('Content-Type: application/json');
        echo json_encode(['available' => false, 'error' => 'Invalid date format or check-out must be after check-in']);
        ob_end_flush();
        exit;
    }

    // Check room availability for date overlaps
    $placeholders = [];
    $params = [':checkIn' => $checkIn, ':checkOut' => $checkOut];
    foreach ($roomUids as $index => $roomUid) {
        $placeholder = ":roomUid$index";
        $placeholders[] = $placeholder;
        $params[$placeholder] = $roomUid;
    }
    $placeholderString = implode(',', $placeholders);

    $stmt = $pdo->prepare("
        SELECT r.roomUid, b.checkInDate, b.checkOutDate
        FROM room r
        LEFT JOIN booking b ON r.roomUid = b.roomUid 
            AND b.bookingStatus = 'booked'
            AND b.checkInDate <= :checkOut AND b.checkOutDate > :checkIn
        WHERE r.roomUid IN ($placeholderString)
    ");
    $stmt->execute($params);
    $conflictingRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = ['available' => empty($conflictingRooms)];
    if (!empty($conflictingRooms)) {
        $conflictDetails = array_map(fn($room) => "Room {$room['roomUid']} booked from {$room['checkInDate']} to {$room['checkOutDate']}", $conflictingRooms);
        error_log("Rooms unavailable: " . implode('; ', $conflictDetails));
        $response['error'] = 'One or more rooms are already booked for the requested dates: ' . implode(', ', $conflictDetails);
    } else {
        error_log("All rooms available for requested dates");
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    ob_end_flush();
    exit;

} catch (PDOException $e) {
    error_log("Database error in check_room_availability.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['available' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    ob_end_flush();
    exit;
} catch (Exception $e) {
    error_log("Unexpected error in check_room_availability.php: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['available' => false, 'error' => 'Unexpected error: ' . $e->getMessage()]);
    ob_end_flush();
    exit;
}
?>