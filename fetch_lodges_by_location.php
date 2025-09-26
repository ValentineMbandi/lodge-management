<?php
// fetch_lodges_by_location.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require 'connection.php';
$conn = db_connection();

try {
    if (!isset($_POST['locationUid'])) {
        echo json_encode(['success' => false, 'message' => 'Location UID is required']);
        exit;
    }

    $locationUid = $_POST['locationUid'];

    // Fetch lodges for the given locationUid
    $sql = "SELECT l.lodgeUid, l.lodgeName, li.imagePath 
            FROM lodge l
            LEFT JOIN lodgeimage li ON l.lodgeUid = li.lodgeUid AND li.imageCaption = 'inside'
            WHERE l.locationUid = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $locationUid);
    $stmt->execute();
    $result = $stmt->get_result();

    $lodges = [];
    while ($row = $result->fetch_assoc()) {
        $lodges[] = [
            'lodgeUid' => $row['lodgeUid'],
            'name' => $row['lodgeName'],
            'picture' => $row['imagePath'] ?: 'no-image.jpg'
        ];
    }

    if (empty($lodges)) {
        echo json_encode(['success' => true, 'lodges' => [], 'message' => 'No lodges found in this location']);
    } else {
        echo json_encode(['success' => true, 'lodges' => $lodges]);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    error_log("Error fetching lodges: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching lodges']);
}
?>