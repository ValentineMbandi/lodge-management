<?php
// Enable errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'connection.php';

try {
    $conn = db_connection();
    if (!$conn) throw new Exception("Database connection failed.");

    // Check if user is logged in
    if (!isset($_SESSION['userUid'])) throw new Exception("You must be logged in.");
    $userId = $_SESSION['userUid'];

    // Get the user's lodge
    $stmt = $conn->prepare("SELECT lodgeUid FROM lodge WHERE lodgeCreatedBy = ? LIMIT 1");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) throw new Exception("No lodge found. Please create a lodge first.");
    $lodge = $result->fetch_assoc();
    $lodgeUid = $lodge['lodgeUid'];
    $stmt->close();

    // Upload directory
    $uploadDir = "Uploads/room_images/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    // Handle room insertion
    if (isset($_POST['addingDpComponentBTN']) && !empty($_POST['roomName'])) {
        $roomNames = $_POST['roomName'];
        $roomTypes = $_POST['roomType'] ?? [];
        $roomPrices = $_POST['roomPrice'] ?? [];
        $capacities = $_POST['capacity'] ?? [];
        $beds = $_POST['bed'] ?? [];
        $services = $_POST['services'] ?? [];
        $sizes = $_POST['size'] ?? [];
        $roomImage1 = $_FILES['roomImage1'] ?? [];
        $roomImage2 = $_FILES['roomImage2'] ?? [];

        // Debug: Log received form data
        error_log("Add Rooms - Received form data: " . print_r([
            'lodgeUid' => $lodgeUid,
            'roomNames' => $roomNames,
            'roomTypes' => $roomTypes,
            'roomPrices' => $roomPrices,
            'capacities' => $capacities,
            'beds' => $beds,
            'services' => $services,
            'sizes' => $sizes,
            'roomImage1' => $roomImage1,
            'roomImage2' => $roomImage2
        ], true));

        $validRoomTypes = ['Single', 'Double', 'Deluxe'];
        $errors = [];

        foreach ($roomNames as $index => $roomName) {
            $roomName = trim($roomName);
            $roomType = trim($roomTypes[$index] ?? '');
            $roomPrice = floatval($roomPrices[$index] ?? 0);
            $capacity = intval($capacities[$index] ?? 0);
            $bed = intval($beds[$index] ?? 0);
            $service = trim($services[$index] ?? '');
            $size = intval($sizes[$index] ?? 0);

            // Validate
            if (
                empty($roomName) ||
                !in_array($roomType, $validRoomTypes) ||
                $roomPrice <= 0 ||
                $capacity < 1 || !is_numeric($capacities[$index]) ||
                $bed < 1 || !is_numeric($beds[$index]) ||
                empty($service) ||
                $size < 1 || !is_numeric($sizes[$index])
            ) {
                $errors[] = "Room " . ($index + 1) . ": All fields are required, price, capacity, beds, and size must be positive numbers, and services must not be empty.";
                continue;
            }

            // Check for duplicate room
            $stmt = $conn->prepare("SELECT roomUid FROM room WHERE roomNumber = ? AND lodgeUid = ?");
            $stmt->bind_param("ss", $roomName, $lodgeUid);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0) {
                $errors[] = "Room " . ($index + 1) . ": Room '$roomName' already exists.";
                $stmt->close();
                continue;
            }
            $stmt->close();

            // Handle images
            $imagePaths = [null, null];
            for ($i = 0; $i < 2; $i++) {
                $file = $i === 0 ? $roomImage1 : $roomImage2;
                if (isset($file['name'][$index]) && $file['error'][$index] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($file['name'][$index], PATHINFO_EXTENSION);
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    if (!in_array(strtolower($ext), $allowed)) {
                        $errors[] = "Room " . ($index + 1) . ": Invalid image type for Image " . ($i + 1) . ".";
                        continue 2; // Skip this room
                    }
                    $filename = uniqid("room_") . ".$ext";
                    $destination = $uploadDir . $filename;
                    if (!move_uploaded_file($file['tmp_name'][$index], $destination)) {
                        $errors[] = "Room " . ($index + 1) . ": Failed to upload Image " . ($i + 1) . ".";
                        continue 2; // Skip this room
                    }
                    $imagePaths[$i] = $destination;
                }
            }

            // Insert room using prepared statement
            $roomUid = uniqid('room_');
            $stmt = $conn->prepare("INSERT INTO room 
                (roomUid, roomNumber, roomType, roomPrice, lodgeUid, size, capacity, bed, services, lockedAt, lockedBy, image1, image2) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?, ?)");
            $stmt->bind_param("sssisiiisss", $roomUid, $roomName, $roomType, $roomPrice, $lodgeUid, $size, $capacity, $bed, $service, $imagePaths[0], $imagePaths[1]);
            if (!$stmt->execute()) {
                $errors[] = "Room " . ($index + 1) . ": Failed to insert room: " . $stmt->error;
                $stmt->close();
                continue;
            }
            $stmt->close();
        }

        if (!empty($errors)) {
            throw new Exception(implode("\n", $errors));
        }

        // Update total rooms
        $stmt = $conn->prepare("UPDATE lodge SET totalRoom = (SELECT COUNT(*) FROM room WHERE lodgeUid=?) WHERE lodgeUid=?");
        $stmt->bind_param("ss", $lodgeUid, $lodgeUid);
        $stmt->execute();
        $stmt->close();

        $status = 'success';
        $message = count($roomNames) . ' room(s) added successfully!';
    } else {
        throw new Exception("No room data provided.");
    }

} catch (Exception $e) {
    $status = 'error';
    $message = $e->getMessage();
}

// Show response using SweetAlert
$jsMessage = json_encode($message, JSON_HEX_QUOT | JSON_HEX_APOS);
echo "<!DOCTYPE html>
<html>
<head>
<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
</head>
<body>
<script>
Swal.fire({
    title: '$status',
    text: $jsMessage,
    icon: '$status',
    confirmButtonText: 'OK',
    confirmButtonColor: '#dfa974'
}).then(() => { window.location.href='updateinfo.php'; });
</script>
</body>
</html>";

// Close connection
if ($conn) $conn->close();
?>