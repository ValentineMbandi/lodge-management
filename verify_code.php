<?php
date_default_timezone_set('Africa/Dar_es_Salaam'); // Ensure times match your zone
header('Content-Type: application/json');

$dsn = 'mysql:host=localhost;dbname=lodgemanagement;charset=utf8mb4';
$username = 'root';
$password = '';

try {
    $conn = new PDO($dsn, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    error_log("verify_code.php: Database connection failed: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['code'])) {
    echo json_encode(["status" => "error", "message" => "Invalid request or missing code"]);
    exit;
}

$accessCode = trim($_POST['code']);
$now = date('Y-m-d H:i:s');

try {
    // Determine code type and fetch appropriate data
    $sql = "
        SELECT c.codeUid, c.accessCode, c.codeType, c.validFrom, c.validTo, c.roomUid,
               r.roomNumber, l.lodgeName
        FROM code c
        JOIN room r ON c.roomUid = r.roomUid
        JOIN lodge l ON r.lodgeUid = l.lodgeUid
        WHERE c.accessCode = :code
        AND c.codeType = 'housekeeper'
        UNION
        SELECT c.codeUid, c.accessCode, c.codeType, c.validFrom, c.validTo, c.roomUid,
               r.roomNumber, l.lodgeName
        FROM code c
        JOIN booking b ON c.bookingUid = b.bookingUid
        JOIN room r ON b.roomUid = r.roomUid
        JOIN lodge l ON r.lodgeUid = l.lodgeUid
        WHERE c.accessCode = :code
        AND c.codeType = 'guest'
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':code' => $accessCode]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        error_log("verify_code.php: Code not found: $accessCode");
        echo json_encode(["status" => "error", "message" => "❌ Code not found."]);
        exit;
    }

    // Validate based on code type
    if ($row['codeType'] === 'guest') {
        // Fetch booking details for guest code
        $stmtBooking = $conn->prepare("
            SELECT checkInDate, checkOutDate
            FROM booking
            WHERE bookingUid = (
                SELECT bookingUid
                FROM code
                WHERE accessCode = :code
                AND codeType = 'guest'
            )
        ");
        $stmtBooking->execute([':code' => $accessCode]);
        $booking = $stmtBooking->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            error_log("verify_code.php: No booking found for guest code: $accessCode");
            echo json_encode(["status" => "error", "message" => "❌ No booking associated with this guest code."]);
            exit;
        }

        // Force checkout time to 10:00 AM
        $checkOutDateTime = new DateTime($booking['checkOutDate']);
        $checkOutDateTime->setTime(10, 0, 0); // 10:00:00 AM
        $checkInDateTime = new DateTime($booking['checkInDate']);
        $nowDateTime = new DateTime($now);

        // Guest code validation
        if ($now < $row['validFrom'] || $now > $row['validTo']) {
            error_log("verify_code.php: Guest code expired or not yet active: $accessCode");
            echo json_encode(["status" => "error", "message" => "❌ Guest code expired or not yet active."]);
            exit;
        }

        if ($nowDateTime >= $checkInDateTime && $nowDateTime <= $checkOutDateTime) {
            // Log successful guest code verification
            $logId = uniqid('log_');
            $stmtLog = $conn->prepare("
                INSERT INTO code_access_log (log_id, codeUid, roomUid, access_time)
                VALUES (:logId, :codeUid, :roomUid, :accessTime)
            ");
            $stmtLog->execute([
                ':logId' => $logId,
                ':codeUid' => $row['codeUid'],
                ':roomUid' => $row['roomUid'],
                ':accessTime' => $now
            ]);

            echo json_encode([
                "status" => "success",
                "message" => "✅ Guest code valid! Welcome to {$row['lodgeName']} in room {$row['roomNumber']}."
            ]);
        } else {
            error_log("verify_code.php: Guest booking not active: $accessCode");
            echo json_encode(["status" => "error", "message" => "❌ Guest booking not active."]);
        }
    } elseif ($row['codeType'] === 'housekeeper') {
        // Cleaning code validation (10:00 → 15:00 on validFrom date)
        if ($now >= $row['validFrom'] && $now <= $row['validTo']) {
            // Log successful housekeeper code verification
            $logId = uniqid('log_');
            $stmtLog = $conn->prepare("
                INSERT INTO code_access_log (log_id, codeUid, roomUid, access_time)
                VALUES (:logId, :codeUid, :roomUid, :accessTime)
            ");
            $stmtLog->execute([
                ':logId' => $logId,
                ':codeUid' => $row['codeUid'],
                ':roomUid' => $row['roomUid'],
                ':accessTime' => $now
            ]);

            echo json_encode([
                "status" => "success",
                "message" => "✅ Cleaning code valid! Room {$row['roomNumber']} at {$row['lodgeName']} can be cleaned."
            ]);
        } else {
            error_log("verify_code.php: Cleaning code not valid at this time: $accessCode");
            echo json_encode(["status" => "error", "message" => "❌ Cleaning code not valid at this time."]);
        }
    } else {
        error_log("verify_code.php: Unknown code type for code: $accessCode");
        echo json_encode(["status" => "error", "message" => "❌ Unknown code type."]);
    }
} catch (Exception $e) {
    error_log("verify_code.php: Error processing code $accessCode: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "❌ Server error: " . $e->getMessage()]);
}

$conn = null;
?>