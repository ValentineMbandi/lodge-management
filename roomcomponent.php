<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();
require 'connection.php';
$conn = db_connection();

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Initialize response for SweetAlert
$response = ['status' => 'error', 'message' => 'An error occurred.'];

// Check if user is logged in
if (!isset($_SESSION['userUid'])) {
    $response['message'] = 'You must be logged in to submit data.';
    $jsMessage = json_encode($response['message'], JSON_HEX_QUOT | JSON_HEX_APOS);
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: 'Error',
                      text: $jsMessage,
                      icon: 'error',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '#d33'
                  }).then(() => {
                      window.location.href = 'signin.php';
                  });
              });
          </script>";
    exit;
}

// Get lodge ID for the user
$userId = $conn->real_escape_string($_SESSION['userUid']);
$stmt = $conn->prepare("SELECT lodgeUid FROM lodge WHERE lodgeCreatedBy = ?");
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $response['message'] = 'No lodge found for this user.';
    $jsMessage = json_encode($response['message'], JSON_HEX_QUOT | JSON_HEX_APOS);
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: 'Error',
                      text: $jsMessage,
                      icon: 'error',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '#d33'
                  }).then(() => {
                      window.location.href = 'updateinfo.php';
                  });
              });
          </script>";
    $stmt->close();
    exit;
}

$lodge = $result->fetch_assoc();
$lodgeUid = $lodge['lodgeUid'];
$stmt->close();

// Create upload directory if it doesn't exist
$uploadDir = 'uploads/lodge_images/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log form data for debugging
    error_log("Form data: " . print_r($_POST, true));
    error_log("Files: " . print_r($_FILES, true));

    // Handle photo uploads
    if (isset($_POST['upload'])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxFileSize = 5 * 1024 * 1024; // 5MB

        // Process outside photos
        if (!empty($_FILES['outside_photos']['name'][0])) {
            foreach ($_FILES['outside_photos']['name'] as $key => $name) {
                if ($_FILES['outside_photos']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileType = $_FILES['outside_photos']['type'][$key];
                    $fileSize = $_FILES['outside_photos']['size'][$key];
                    $fileTmp = $_FILES['outside_photos']['tmp_name'][$key];

                    if (!in_array($fileType, $allowedTypes)) {
                        $response['message'] = "Invalid file type for outside photo: $name";
                        break;
                    }
                    if ($fileSize > $maxFileSize) {
                        $response['message'] = "File too large: $name";
                        break;
                    }

                    $fileName = uniqid('outside_') . '_' . preg_replace("/[^A-Za-z0-9._-]/", "", basename($name));
                    $filePath = $uploadDir . $fileName;

                    if (move_uploaded_file($fileTmp, $filePath)) {
                        $stmt = $conn->prepare("INSERT INTO lodge_images (imageUid, lodgeUid, imagePath, imageType, uploadedAt) VALUES (?, ?, ?, 'outside', NOW())");
                        $imageUid = uniqid('img_');
                        $stmt->bind_param("sss", $imageUid, $lodgeUid, $filePath);
                        if (!$stmt->execute()) {
                            $response['message'] = 'Failed to save outside photo to database: ' . $conn->error;
                            break;
                        }
                        $stmt->close();
                    } else {
                        $response['message'] = 'Failed to upload outside photo: ' . $name;
                        break;
                    }
                }
            }
        }

        // Process inside photos
        if (!empty($_FILES['inside_photos']['name'][0]) && !isset($response['message'])) {
            foreach ($_FILES['inside_photos']['name'] as $key => $name) {
                if ($_FILES['inside_photos']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileType = $_FILES['inside_photos']['type'][$key];
                    $fileSize = $_FILES['inside_photos']['size'][$key];
                    $fileTmp = $_FILES['inside_photos']['tmp_name'][$key];

                    if (!in_array($fileType, $allowedTypes)) {
                        $response['message'] = "Invalid file type for inside photo: $name";
                        break;
                    }
                    if ($fileSize > $maxFileSize) {
                        $response['message'] = "File too large: $name";
                        break;
                    }

                    $fileName = uniqid('inside_') . '_' . preg_replace("/[^A-Za-z0-9._-]/", "", basename($name));
                    $filePath = $uploadDir . $fileName;

                    if (move_uploaded_file($fileTmp, $filePath)) {
                        $stmt = $conn->prepare("INSERT INTO lodge_images (imageUid, lodgeUid, imagePath, imageType, uploadedAt) VALUES (?, ?, ?, 'inside', NOW())");
                        $imageUid = uniqid('img_');
                        $stmt->bind_param("sss", $imageUid, $lodgeUid, $filePath);
                        if (!$stmt->execute()) {
                            $response['message'] = 'Failed to save inside photo to database: ' . $conn->error;
                            break;
                        }
                        $stmt->close();
                    } else {
                        $response['message'] = 'Failed to upload inside photo: ' . $name;
                        break;
                    }
                }
            }
        }

        if (!isset($response['message'])) {
            $response = ['status' => 'success', 'message' => 'Photos uploaded successfully.'];
        }
    }

    // Handle room addition
    if (isset($_POST['addingDpComponentBTN']) && isset($_POST['roomName']) && isset($_POST['roomType']) && isset($_POST['roomPrice'])) {
        $roomNames = $_POST['roomName'];
        $roomTypes = $_POST['roomType'];
        $roomPrices = $_POST['roomPrice'];
        $validRoomTypes = ['Single', 'Double', 'Deluxe']; // Updated to match database

        $conn->begin_transaction();
        try {
            foreach ($roomNames as $index => $roomName) {
                $roomName = $conn->real_escape_string(trim($roomName));
                $roomType = isset($roomTypes[$index]) ? $roomTypes[$index] : '';
                $roomPrice = isset($roomPrices[$index]) ? floatval($roomPrices[$index]) : 0;

                if (empty($roomName)) {
                    throw new Exception("Room name is empty at index $index.");
                }
                if (!in_array($roomType, $validRoomTypes)) {
                    throw new Exception("Invalid room type '$roomType' at index $index.");
                }
                if ($roomPrice <= 0) {
                    throw new Exception("Invalid room price '$roomPrice' at index $index.");
                }

                $roomUid = uniqid('room_');
                $stmt = $conn->prepare("INSERT INTO room (roomUid, roomNumber, roomType, roomPrice, lodgeUid) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssis", $roomUid, $roomName, $roomType, $roomPrice, $lodgeUid);
                if (!$stmt->execute()) {
                    throw new Exception('Failed to add room: ' . $conn->error);
                }
                $stmt->close();
            }

            // Update totalRoom in lodge table
            $stmt = $conn->prepare("UPDATE lodge SET totalRoom = (SELECT COUNT(*) FROM room WHERE lodgeUid = ?) WHERE lodgeUid = ?");
            $stmt->bind_param("ss", $lodgeUid, $lodgeUid);
            if (!$stmt->execute()) {
                throw new Exception('Failed to update total rooms: ' . $conn->error);
            }
            $stmt->close();

            $conn->commit();
            $response = ['status' => 'success', 'message' => 'Rooms added successfully.'];
        } catch (Exception $e) {
            $conn->rollback();
            $response['message'] = $e->getMessage();
        }
    }

    // Display SweetAlert response
    $jsMessage = json_encode($response['message'], JSON_HEX_QUOT | JSON_HEX_APOS);
    $jsStatus = $response['status'] === 'success' ? 'success' : 'error';
    $jsButtonColor = $response['status'] === 'success' ? '#3085d6' : '#d33';
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: '$jsStatus',
                      text: $jsMessage,
                      icon: '$jsStatus',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '$jsButtonColor'
                  }).then(() => {
                      window.location.href = 'updateinfo.php';
                  });
              });
          </script>";
}

// Close session and connection
session_write_close();
$conn->close();
?>