```php
<?php
// ==========================
// ERROR HANDLING
// ==========================
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);

// Set JSON header
header('Content-Type: application/json');

// ==========================
// DATABASE CONNECTION
// ==========================
try {
    $host = 'localhost';
    $dbname = 'lodgemanagement';
    $username = 'root';
    $password = '';
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// ==========================
// GET POST DATA (JSON)
// ==========================
$input = json_decode(file_get_contents('php://input'), true);
$roomUids = $input['roomUids'] ?? null;
$checkIn = $input['checkIn'] ?? null;
$checkOut = $input['checkOut'] ?? null;
error_log("Lock rooms request: roomUids=" . json_encode($roomUids) . ", checkIn=$checkIn, checkOut=$checkOut");

if (!$roomUids || !is_array($roomUids) || count($roomUids) === 0) {
    error_log("No rooms provided for locking");
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No rooms selected']);
    exit;
}

// Validate dates if provided
if ($checkIn && $checkOut) {
    $datePattern = '/^\d{4}-\d{2}-\d{2}$/';
    if (!preg_match($datePattern, $checkIn) || !preg_match($datePattern, $checkOut)) {
        error_log("Invalid date format: checkIn=$checkIn, checkOut=$checkOut");
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid date format']);
        exit;
    }
    $checkInDate = DateTime::createFromFormat('Y-m-d', $checkIn);
    $checkOutDate = DateTime::createFromFormat('Y-m-d', $checkOut);
    if (!$checkInDate || !$checkOutDate || $checkInDate->format('Y-m-d') !== $checkIn || $checkOutDate->format('Y-m-d') !== $checkOut) {
        error_log("Invalid date parsing: checkIn=$checkIn, checkOut=$checkOut");
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid date format']);
        exit;
    }
    if ($checkInDate > $checkOutDate) {
        error_log("Check-out must be on or after check-in: checkIn=$checkIn, checkOut=$checkOut");
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Check-out must be on or after check-in']);
        exit;
    }
}

// ==========================
// CHECK FOR OVERLAPPING BOOKINGS
// ==========================
if ($checkIn && $checkOut) {
    try {
        $placeholders = implode(',', array_fill(0, count($roomUids), '?'));
        $sql = "
            SELECT r.roomUid
            FROM room r
            JOIN booking b ON r.roomUid = b.roomUid
            WHERE r.roomUid IN ($placeholders)
            AND b.bookingStatus = 'booked'
            AND (
                ? < b.checkOutDate AND ? > b.checkInDate
            )
        ";
        $stmt = $pdo->prepare($sql);
        $params = array_merge($roomUids, [$checkIn, $checkOut]);
        $stmt->execute($params);
        $conflictingRooms = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($conflictingRooms)) {
            error_log("Booking conflict for rooms: " . implode(', ', $conflictingRooms));
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Selected rooms are already booked for the requested dates']);
            exit;
        }
    } catch (PDOException $e) {
        error_log("Error checking overlaps: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error checking room availability']);
        exit;
    }
}

// ==========================
// LOCK ROOMS
// ==========================
try {
    $now = date('Y-m-d H:i:s');
    $placeholders = implode(',', array_fill(0, count($roomUids), '?'));
    $sql = "
        UPDATE room 
        SET lockedAt = ? 
        WHERE roomUid IN ($placeholders) 
        AND (lockedAt IS NULL OR TIMESTAMPDIFF(MINUTE, lockedAt, ?) > 5)
    ";
    $stmt = $pdo->prepare($sql);
    $params = array_merge([$now], $roomUids, [$now]);
    $stmt->execute($params);
    $affectedRows = $stmt->rowCount();
    error_log("Lock attempt: affectedRows=$affectedRows, requestedRooms=" . count($roomUids));

    if ($affectedRows === count($roomUids)) {
        error_log("Successfully locked rooms: " . json_encode($roomUids));
        echo json_encode(['success' => true, 'message' => 'Rooms locked successfully']);
    } else {
        error_log("Failed to lock some rooms: " . json_encode($roomUids));
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Some rooms are already locked or unavailable']);
    }
} catch (PDOException $e) {
    error_log("Error locking rooms: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to lock rooms']);
}
?>