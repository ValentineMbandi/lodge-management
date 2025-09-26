<?php
session_start();
require 'connection.php';
$conn = db_connection();
date_default_timezone_set('Africa/Dar_es_Salaam');

header('Content-Type: application/json'); // Ensure JSON response

// Only receptionist
if (!isset($_SESSION['userUid']) || $_SESSION['userRole'] != 1) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Validate input
$roomUid = $_POST['roomUid'] ?? null;
if (!$roomUid) {
    error_log("cleaning-code.php: Missing roomUid");
    echo json_encode(['status' => 'error', 'message' => 'Room UID missing']);
    exit;
}

// Fixed validity: today 10:00:00 → 15:00:00
$today = date('Y-m-d');
$validFrom = $today . ' 10:00:00';
$validTo = $today . ' 15:00:00';
$codeType = 'housekeeper';

try {
    // Validate room existence
    $stmtRoomCheck = $conn->prepare("SELECT roomNumber, roomType FROM room WHERE roomUid = ?");
    if (!$stmtRoomCheck) {
        throw new Exception("Prepare failed for room check: " . $conn->error);
    }
    $stmtRoomCheck->bind_param("s", $roomUid);
    if (!$stmtRoomCheck->execute()) {
        throw new Exception("Execute failed for room check: " . $stmtRoomCheck->error);
    }
    $resultRoomCheck = $stmtRoomCheck->get_result();
    if ($resultRoomCheck->num_rows === 0) {
        throw new Exception("No room found for roomUid: $roomUid");
    }
    $room = $resultRoomCheck->fetch_assoc();
    $stmtRoomCheck->close();

    // Check if code already exists for this room today
    $stmtCheck = $conn->prepare("
        SELECT codeUid, accessCode 
        FROM code 
        WHERE roomUid = ? 
        AND codeType = 'housekeeper' 
        AND DATE(validFrom) = ?
    ");
    if (!$stmtCheck) {
        throw new Exception("Prepare failed for code check: " . $conn->error);
    }
    $stmtCheck->bind_param("ss", $roomUid, $today);
    if (!$stmtCheck->execute()) {
        throw new Exception("Execute failed for code check: " . $stmtCheck->error);
    }
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck && $resultCheck->num_rows > 0) {
        $existing = $resultCheck->fetch_assoc();
        $stmtCheck->close();

        echo json_encode([
            'status' => 'success',
            'code' => $existing['accessCode'],
            'validFrom' => $validFrom,
            'validTo' => $validTo,
            'roomNumber' => $room['roomNumber'],
            'roomType' => $room['roomType'],
            'roomUid' => $roomUid
        ]);
        exit;
    }
    $stmtCheck->close();

    // Generate 5-digit numeric code
    $code = str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);

    // Ensure code is unique for today
    $stmtUnique = $conn->prepare("SELECT accessCode FROM code WHERE accessCode = ? AND DATE(validFrom) = ?");
    if (!$stmtUnique) {
        throw new Exception("Prepare failed for unique code query: " . $conn->error);
    }
    $stmtUnique->bind_param("ss", $code, $today);
    if (!$stmtUnique->execute()) {
        throw new Exception("Execute failed for unique code query: " . $stmtUnique->error);
    }
    while ($stmtUnique->get_result()->num_rows > 0) {
        $code = str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
        $stmtUnique->bind_param("ss", $code, $today);
        if (!$stmtUnique->execute()) {
            throw new Exception("Execute failed for unique code retry: " . $stmtUnique->error);
        }
    }
    $stmtUnique->close();

    // Generate codeUid
    $codeUid = uniqid('cd_');

    // Insert into code table
    $stmt = $conn->prepare("
        INSERT INTO code (codeUid, roomUid, accessCode, codeType, validFrom, validTo) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception("Prepare failed for insert: " . $conn->error);
    }
    $stmt->bind_param("ssssss", $codeUid, $roomUid, $code, $codeType, $validFrom, $validTo);
    if (!$stmt->execute()) {
        throw new Exception("Insert failed: " . $stmt->error);
    }
    $stmt->close();

    // Return response
    echo json_encode([
        'status' => 'success',
        'code' => $code,
        'validFrom' => $validFrom,
        'validTo' => $validTo,
        'roomNumber' => $room['roomNumber'],
        'roomType' => $room['roomType'],
        'roomUid' => $roomUid
    ]);

} catch (Exception $e) {
    error_log("cleaning-code.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>