<?php
// submitlodgereg.php
session_start();
header('Content-Type: application/json');
ob_start(); // Start output buffering to prevent accidental output

require 'connection.php';

$conn = db_connection();
if (!$conn) {
    ob_clean();
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection failed.'
    ]);
    exit;
}

// Helper to return JSON and exit
function sendJson($status, $message, $redirect = null) {
    ob_clean();
    $response = ['status' => $status, 'message' => $message];
    if ($redirect) $response['redirect'] = $redirect;
    echo json_encode($response);
    exit;
}

// Collect and validate manager data
$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Collect and validate lodge data
$lodgeName = trim($_POST['lodge_name'] ?? '');
$locationUid = intval($_POST['district'] ?? 0);
$totalRoom = intval($_POST['rooms'] ?? 0);
$lodgeDescription = trim($_POST['lodge_description'] ?? '');

// Validate required fields
if (!$firstName || !$lastName || !$username || !$contact || !$email || !$password || !$confirmPassword || !$lodgeName || !$locationUid || !$totalRoom) {
    sendJson('error', 'Please fill all required fields.');
}

// Validate password match
if ($password !== $confirmPassword) {
    sendJson('error', 'Passwords do not match.');
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson('error', 'Invalid email format.');
}

// Validate contact (10-digit phone number starting with 0)
if (!preg_match('/^0\d{9}$/', $contact)) {
    sendJson('error', 'Invalid contact number. Must be 10 digits starting with 0.');
}

// Validate locationUid exists
$stmt = $conn->prepare("SELECT locationUid FROM location WHERE locationUid = ?");
$stmt->bind_param("i", $locationUid);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $stmt->close();
    sendJson('error', 'Invalid district selected.');
}
$stmt->close();

// Validate username uniqueness
$stmt = $conn->prepare("SELECT userUid FROM user WHERE userName = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $stmt->close();
    sendJson('error', 'Username already exists.');
}
$stmt->close();

// Validate email uniqueness
$stmt = $conn->prepare("SELECT userUid FROM user WHERE userEmail = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $stmt->close();
    sendJson('error', 'Email already registered.');
}
$stmt->close();

// Start transaction
$conn->begin_transaction();

try {
    // Insert manager
    $sql = "INSERT INTO user (userName, userFirstName, userLastName, userPassword, userRole, userEmail, userPhoneNumber, userStatus, userLoginStatus, userCreatedAt) 
            VALUES (?, ?, ?, ?, 'manager', ?, ?, 'active', 'offline', NOW())";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception('SQL error (user prepare): ' . $conn->error);
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt->bind_param("ssssss", $username, $firstName, $lastName, $hashedPassword, $email, $contact);
    if (!$stmt->execute()) throw new Exception('SQL error (user execute): ' . $stmt->error);
    $userId = $conn->insert_id;
    $stmt->close();

    // Insert lodge
    $sql = "INSERT INTO lodge (lodgeName, lodgeDescription, lodgeCreatedBy, lodgeCreatedAt, totalRoom, locationUid) 
            VALUES (?, ?, ?, NOW(), ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception('SQL error (lodge prepare): ' . $conn->error);
    $stmt->bind_param("ssiii", $lodgeName, $lodgeDescription, $userId, $totalRoom, $locationUid);
    if (!$stmt->execute()) throw new Exception('SQL error (lodge execute): ' . $stmt->error);
    $lodgeUid = $conn->insert_id;
    $stmt->close();

    // Update manager with lodgeUid
    $sql = "UPDATE user SET lodgeUid = ? WHERE userUid = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception('SQL error (update user prepare): ' . $conn->error);
    $stmt->bind_param("ii", $lodgeUid, $userId);
    if (!$stmt->execute()) throw new Exception('SQL error (update user execute): ' . $stmt->error);
    $stmt->close();

    // Commit transaction
    $conn->commit();

    $_SESSION['userUid'] = $userId;
    $_SESSION['userRole'] = 'manager';

    sendJson('success', 'Lodge and manager registered successfully!', 'signin.php');

} catch (Exception $e) {
    $conn->rollback();
    file_put_contents('error.log', date('Y-m-d H:i:s') . ' - Error: ' . $e->getMessage() . "\n", FILE_APPEND);
    sendJson('error', 'Registration failed: ' . $e->getMessage());
}

$conn->close();
