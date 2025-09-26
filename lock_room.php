<?php
require 'connection.php';
$conn = db_connection();
$roomUid = $_POST['roomUid'] ?? null;

if($roomUid){
    $stmt = $conn->prepare("UPDATE room SET lockedAt=NOW() WHERE roomUid=?");
    $stmt->bind_param("s", $roomUid);
    $stmt->execute();
    $stmt->close();
}
?>
