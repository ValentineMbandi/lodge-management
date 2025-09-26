<?php
session_start();
require 'connection.php';

header('Content-Type: application/json');

// Disable display errors to prevent HTML output in JSON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // Log errors

$conn = db_connection();
if (!$conn) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed.',
        'redirect' => 'updateinfo.php'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editRoom'])) {
    $roomUid = $_POST['roomUid'] ?? '';
    $roomNumber = strtoupper(trim($_POST['roomNumber'] ?? ''));
    $roomType = $_POST['roomType'] ?? '';
    $roomPrice = $_POST['roomPrice'] ?? '';
    $capacity = $_POST['capacity'] ?? '';
    $bed = $_POST['bed'] ?? '';
    $services = trim($_POST['services'] ?? '');
    $size = $_POST['size'] ?? '';

    // Debug: Log received form data
    error_log("Edit Room - Received form data: " . print_r([
        'roomUid' => $roomUid,
        'roomNumber' => $roomNumber,
        'roomType' => $roomType,
        'roomPrice' => $roomPrice,
        'capacity' => $capacity,
        'bed' => $bed,
        'services' => $services,
        'size' => $size,
        'image1' => $_FILES['image1'] ?? null,
        'image2' => $_FILES['image2'] ?? null
    ], true));

    // Validate inputs
    if (
        empty($roomUid) ||
        empty($roomNumber) ||
        empty($roomType) ||
        empty($roomPrice) || !is_numeric($roomPrice) || $roomPrice <= 0 ||
        empty($capacity) || !is_numeric($capacity) || $capacity < 1 ||
        empty($bed) || !is_numeric($bed) || $bed < 1 ||
        empty($services) ||
        empty($size) || !is_numeric($size) || $size < 1
    ) {
        echo json_encode([
            'status' => 'error',
            'message' => 'All fields are required, price, capacity, beds, and size must be positive numbers, and services must not be empty.',
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }

    // Get lodgeUid and current room data
    $stmt = $conn->prepare("SELECT lodgeUid, roomNumber, roomType, roomPrice, image1, image2, capacity, bed, services, size FROM room WHERE roomUid = ?");
    $stmt->bind_param("s", $roomUid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        echo json_encode([
            'status' => 'error',
            'message' => 'Room not found.',
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }
    $room = $result->fetch_assoc();
    $lodgeUid = $room['lodgeUid'];
    $currentRoomNumber = $room['roomNumber'];
    $currentRoomType = $room['roomType'];
    $currentRoomPrice = $room['roomPrice'];
    $currentImage1 = $room['image1'];
    $currentImage2 = $room['image2'];
    $currentCapacity = $room['capacity'];
    $currentBed = $room['bed'];
    $currentServices = $room['services'];
    $currentSize = $room['size'];
    $stmt->close();

    // Check for duplicate roomNumber (excluding current room)
    if ($roomNumber !== $currentRoomNumber) {
        $stmt = $conn->prepare("SELECT roomUid FROM room WHERE lodgeUid = ? AND roomNumber = ? AND roomUid != ?");
        $stmt->bind_param("sss", $lodgeUid, $roomNumber, $roomUid);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $stmt->close();
            echo json_encode([
                'status' => 'error',
                'message' => 'Room number already exists for this lodge.',
                'redirect' => 'updateinfo.php'
            ]);
            exit();
        }
        $stmt->close();
    }

    // Handle image uploads
    $image1Path = $currentImage1;
    $image2Path = $currentImage2;
    $uploadDir = 'Uploads/room_images/';
    $changes = [];

    if (!empty($_FILES['image1']['name'])) {
        $image1 = $_FILES['image1'];
        $ext1 = pathinfo($image1['name'], PATHINFO_EXTENSION);
        $image1Name = uniqid('room1_') . '.' . $ext1;
        $image1Path = $uploadDir . $image1Name;
        if (move_uploaded_file($image1['tmp_name'], $image1Path)) {
            $changes[] = "Image 1: Updated to $image1Name";
            if ($currentImage1 && file_exists($currentImage1)) {
                unlink($currentImage1);
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Failed to upload Image 1.',
                'redirect' => 'updateinfo.php'
            ]);
            exit();
        }
    } else {
        $changes[] = "Image 1: Not updated";
    }

    if (!empty($_FILES['image2']['name'])) {
        $image2 = $_FILES['image2'];
        $ext2 = pathinfo($image2['name'], PATHINFO_EXTENSION);
        $image2Name = uniqid('room2_') . '.' . $ext2;
        $image2Path = $uploadDir . $image2Name;
        if (move_uploaded_file($image2['tmp_name'], $image2Path)) {
            $changes[] = "Image 2: Updated to $image2Name";
            if ($currentImage2 && file_exists($currentImage2)) {
                unlink($currentImage2);
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Failed to upload Image 2.',
                'redirect' => 'updateinfo.php'
            ]);
            exit();
        }
    } else {
        $changes[] = "Image 2: Not updated";
    }

    // Track changes for success message
    if ($roomNumber !== $currentRoomNumber) {
        $changes[] = "Room Number: Updated to $roomNumber";
    } else {
        $changes[] = "Room Number: No change ($roomNumber)";
    }
    if ($roomType !== $currentRoomType) {
        $changes[] = "Room Type: Updated to $roomType";
    } else {
        $changes[] = "Room Type: No change ($roomType)";
    }
    if ($roomPrice != $currentRoomPrice) {
        $changes[] = "Room Price: Updated to TZS " . number_format($roomPrice, 2);
    } else {
        $changes[] = "Room Price: No change (TZS " . number_format($roomPrice, 2) . ")";
    }
    if ($capacity != $currentCapacity) {
        $changes[] = "Capacity: Updated to $capacity";
    } else {
        $changes[] = "Capacity: No change ($capacity)";
    }
    if ($bed != $currentBed) {
        $changes[] = "Number of Beds: Updated to $bed";
    } else {
        $changes[] = "Number of Beds: No change ($bed)";
    }
    if ($services !== $currentServices) {
        $changes[] = "Services: Updated to $services";
    } else {
        $changes[] = "Services: No change ($services)";
    }
    if ($size != $currentSize) {
        $changes[] = "Size: Updated to $size sqm";
    } else {
        $changes[] = "Size: No change ($size sqm)";
    }

    // Update room in database
    $sql = "UPDATE room SET roomNumber = ?, roomType = ?, roomPrice = ?, capacity = ?, bed = ?, services = ?, size = ?";
    $params = [$roomNumber, $roomType, $roomPrice, $capacity, $bed, $services, $size];
    $types = "ssdiiss";

    if ($image1Path !== $currentImage1) {
        $sql .= ", image1 = ?";
        $params[] = $image1Path;
        $types .= "s";
    }
    if ($image2Path !== $currentImage2) {
        $sql .= ", image2 = ?";
        $params[] = $image2Path;
        $types .= "s";
    }
    $sql .= " WHERE roomUid = ?";
    $params[] = $roomUid;
    $types .= "s";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        echo json_encode([
            'status' => 'success',
            'message' => "Room updated successfully:\n" . implode("\n", $changes),
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    } else {
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        error_log("Edit Room - Database error: $error");
        echo json_encode([
            'status' => 'error',
            'message' => "Failed to update room: $error",
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteRoom'])) {
    $roomUid = $_POST['roomUid'] ?? '';

    if (empty($roomUid)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Room UID is required.',
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }

    // Get image paths before deletion
    $stmt = $conn->prepare("SELECT image1, image2 FROM room WHERE roomUid = ?");
    $stmt->bind_param("s", $roomUid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        echo json_encode([
            'status' => 'error',
            'message' => 'Room not found.',
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }
    $room = $result->fetch_assoc();
    $image1 = $room['image1'];
    $image2 = $room['image2'];
    $stmt->close();

    // Delete images from filesystem
    $imageMessage = [];
    if ($image1 && file_exists($image1)) {
        if (unlink($image1)) {
            $imageMessage[] = "Image 1 deleted successfully";
        } else {
            $imageMessage[] = "Failed to delete Image 1";
        }
    } else {
        $imageMessage[] = "Image 1 not found or not set";
    }
    if ($image2 && file_exists($image2)) {
        if (unlink($image2)) {
            $imageMessage[] = "Image 2 deleted successfully";
        } else {
            $imageMessage[] = "Failed to delete Image 2";
        }
    } else {
        $imageMessage[] = "Image 2 not found or not set";
    }

    // Delete room from database
    $stmt = $conn->prepare("DELETE FROM room WHERE roomUid = ?");
    $stmt->bind_param("s", $roomUid);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        echo json_encode([
            'status' => 'success',
            'message' => "Room and associated images deleted successfully:\n" . implode("\n", $imageMessage),
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    } else {
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        error_log("Delete Room - Database error: $error");
        echo json_encode([
            'status' => 'error',
            'message' => "Failed to delete room: $error",
            'redirect' => 'updateinfo.php'
        ]);
        exit();
    }
} else {
    $conn->close();
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.',
        'redirect' => 'updateinfo.php'
    ]);
    exit();
}
?>