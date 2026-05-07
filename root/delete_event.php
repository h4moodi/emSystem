<?php
// Database connection setup
$servername = "localhost";
$username = "root"; // Replace with your database username if different
$password = "usbw";    // Replace with your database password if applicable
$dbname = "cems";    // Database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!empty($_GET['eventId'])) {
    // Sanitize the input to avoid SQL injection
    $eventId = intval($_GET['eventId']);

    // Delete associated files first from the event_files table
    $deleteFilesQuery = "DELETE FROM event_files WHERE eventId = ?";
    $stmt = $conn->prepare($deleteFilesQuery);

    if ($stmt) {
        $stmt->bind_param('i', $eventId);
        $stmt->execute();
        $stmt->close();
    } else {
        die("Error preparing statement: " . $conn->error);
    }

    // Now delete the event from the events table
    $deleteEventQuery = "DELETE FROM events WHERE eventId = ?";
    $stmt = $conn->prepare($deleteEventQuery);

    if ($stmt) {
        $stmt->bind_param('i', $eventId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Successfully deleted
            header("Location: organizer.php?message=Event+deleted+successfully");
            exit;
        } else {
            // Event not found
            header("Location: organizer.php?error=Event+not+found");
            exit;
        }

        $stmt->close();
    } else {
        die("Error preparing statement: " . $conn->error);
    }
} else {
    // No event ID provided
    header("Location: organizer.php?error=No+event+ID+provided");
    exit;
}

?>
