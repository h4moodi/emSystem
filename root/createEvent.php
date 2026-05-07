<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to create an event.");
}

$userId = $_SESSION['userId'];

// Database connection
$host = "localhost";
$user = "root";
$pass = "usbw";
$db = "cems";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve form data
    $eventName = $_POST['eventName'];
    $eventDate = $_POST['eventDate'];
    $eventLocation = $_POST['eventLocation'];
    $eventType = $_POST['eventType'];
    $attendanceCode = $_POST['attendanceCode'];
    $requestedResources = $_POST['requestedResources'];
    $organizerId = $_SESSION['userId'];

    // Check if all fields are filled
    if (empty($eventName) || empty($eventDate) || empty($eventLocation) || empty($eventType)) {
        die("All fields must be filled out!");
    }

    // Insert the event into the database
    $stmt = $conn->prepare("INSERT INTO events (organizerId, name, date, location, type, attendanceCode, requestedResources) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        die("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("issssss", $userId, $eventName, $eventDate, $eventLocation, $eventType, $attendanceCode, $requestedResources);
    if (!$stmt->execute()) {
        die("Error executing statement: " . $stmt->error);
    }
    $eventId = $stmt->insert_id;
    $stmt->close();

    // Handle file uploads
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (isset($_FILES['eventFiles'])) {
        foreach ($_FILES['eventFiles']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['eventFiles']['error'][$key] === UPLOAD_ERR_OK) {
                $fileName = basename($_FILES['eventFiles']['name'][$key]);
                $targetFilePath = $uploadDir . time() . '_' . $fileName;

                if (move_uploaded_file($tmpName, $targetFilePath)) {
                    $fileStmt = $conn->prepare("INSERT INTO event_files (eventId, filePath) VALUES (?, ?)");
                    if (!$fileStmt) {
                        die("Error preparing file statement: " . $conn->error);
                    }

                    $fileStmt->bind_param("is", $eventId, $targetFilePath);
                    if (!$fileStmt->execute()) {
                        echo "Failed to insert file path: " . $fileStmt->error;
                    }

                    $fileStmt->close();
                } else {
                    echo "Error uploading file: " . $fileName;
                }
            }
        }
    }

    header("Location: organizer.php");
    exit;
}

$conn->close();
?>
