<?php
session_start();

require 'connection.php';

$conn = db_connection();
if (!$conn) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed.'
    ]);
    exit;
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please sign in as a manager.'
    ]);
    exit;
}

$lodgeUid = isset($_POST['lodgeUid']) ? intval($_POST['lodgeUid']) : 0;
$lodgeName = isset($_POST['lodge_name']) ? trim($_POST['lodge_name']) : '';
$locationUid = isset($_POST['district']) ? intval($_POST['district']) : 0;
$totalRoom = isset($_POST['rooms']) ? intval($_POST['rooms']) : 0;
$lodgeDescription = isset($_POST['lodge_description']) ? trim($_POST['lodge_description']) : '';

if (empty($lodgeUid) || empty($lodgeName) || $locationUid === 0 || $totalRoom === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please fill all required fields.'
    ]);
    exit;
}

// Verify the user owns the lodge
$sql = "SELECT lodgeUid FROM lodge WHERE lodgeUid = ? AND lodgeCreatedBy = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $lodgeUid, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized: You do not own this lodge.'
    ]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Update lodge
$sql = "UPDATE lodge SET lodgeName = ?, lodgeDescription = ?, totalRoom = ?, locationUid = ? WHERE lodgeUid = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        'status' => 'error',
        'message' => 'SQL error: ' . $conn->error
    ]);
    $conn->close();
    exit;
}
$stmt->bind_param("ssiii", $lodgeName, $lodgeDescription, $totalRoom, $locationUid, $lodgeUid);
if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Lodge updated successfully!'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $stmt->error
    ]);
}
$stmt->close();
$conn->close();
?>