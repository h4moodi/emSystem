<?php
include 'connect.php';

if (isset($_GET['eventId'])) {
    $eventId = intval($_GET['eventId']);
    $query = "SELECT 1 FROM event_files WHERE eventId = ? LIMIT 1";
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param("i", $eventId);
        $stmt->execute();
        $result = $stmt->get_result();
        echo json_encode(['exists' => $result->num_rows > 0]);
        $stmt->close();
    }
}
?>