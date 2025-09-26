```php
<?php
// submitselection.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Database connection
$host = 'localhost';
$dbname = 'lodgemanagement';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POSTed JSON data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['locationUid'], $input['checkIn'], $input['checkOut'], $input['guests'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$locationUid = $input['locationUid'];
$checkIn     = trim($input['checkIn']);
$checkOut    = trim($input['checkOut']);
$guests = (int)$input['guests'];

if ($guests < 1) {
    echo json_encode(['success' => false, 'message' => 'Please enter at least 1 guest.']);
    exit;
}

try {
    // Prepare the INSERT query
    $stmt = $pdo->prepare("
        INSERT INTO guestselection (locationUid, checkIn, checkOut, guests, createdAt) 
        VALUES (:locationUid, :checkIn, :checkOut, :guests, NOW())
    ");

    // Bind parameters
    $stmt->bindParam(':locationUid', $locationUid, PDO::PARAM_STR);
    $stmt->bindParam(':checkIn', $checkIn, PDO::PARAM_STR);
    $stmt->bindParam(':checkOut', $checkOut, PDO::PARAM_STR);
    $stmt->bindParam(':guests', $guests, PDO::PARAM_INT);

    // Execute the query
    $stmt->execute();

    // Fetch the last inserted row to confirm
    $selectionUid = $pdo->lastInsertId();
    $selectStmt = $pdo->prepare("SELECT * FROM guestselection WHERE selectionUid = :selectionUid");
    $selectStmt->bindParam(':selectionUid', $selectionUid, PDO::PARAM_INT);
    $selectStmt->execute();
    $row = $selectStmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'message' => 'Selection saved successfully', 'selection' => $row]);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>