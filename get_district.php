<?php
require 'connection.php';
header('Content-Type: application/json');

try {
    $conn = db_connection();

    if (!$conn) {
        throw new Exception("Database connection failed.");
    }

    // Validate and get regionId
    $regionId = isset($_GET['regionId']) ? intval($_GET['regionId']) : 0;

    if ($regionId > 0) {
        $stmt = $conn->prepare("
            SELECT locationUid, district AS districtName 
            FROM location 
            WHERE regionId = ? 
            ORDER BY districtName ASC
        ");
        $stmt->bind_param("i", $regionId); // Use "i" for integer
        $stmt->execute();
        $result = $stmt->get_result();

        $districts = [];
        while ($row = $result->fetch_assoc()) {
            $districts[] = $row;
        }

        echo json_encode($districts);

        $stmt->close();
    } else {
        echo json_encode([]);
    }

    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        "error" => $e->getMessage()
    ]);
}
