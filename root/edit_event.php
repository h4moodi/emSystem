<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to edit an event.");
}

$userId = $_SESSION['userId']; // Get logged-in user's ID

// Database connection
$host = "localhost";
$user = "root";
$pass = "usbw";
$db = "cems";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Check if the event ID is provided
if (!isset($_GET['eventId']) && !isset($_POST['eventId'])) {
    die("No event specified.");
}

// Fetch event data and associated files (GET request)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $eventId = intval($_GET['eventId']);
    $stmt = $conn->prepare("SELECT * FROM events WHERE eventId = ? AND organizerId = ?");
    $stmt->bind_param("ii", $eventId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("Event not found or you do not have permission to edit this event.");
    }

    $event = $result->fetch_assoc();
    $stmt->close();

    // Fetch associated files
    $fileStmt = $conn->prepare("SELECT * FROM event_files WHERE eventId = ?");
    $fileStmt->bind_param("i", $eventId);
    $fileStmt->execute();
    $files = $fileStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $fileStmt->close();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update event details and manage files (POST request)
    $eventId = intval($_POST['eventId']);
    $eventName = trim($_POST['event_name'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $eventLocation = trim($_POST['event_location'] ?? '');
    $eventType = trim($_POST['event_type'] ?? '');

    if (empty($eventName) || empty($eventDate) || empty($eventLocation) || empty($eventType)) {
        die("All fields must be filled out.");
    }

    // Update event details
    $stmt = $conn->prepare("UPDATE events SET name = ?, date = ?, location = ?, type = ? WHERE eventId = ? AND organizerId = ?");
    if (!$stmt) {
        die("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("ssssii", $eventName, $eventDate, $eventLocation, $eventType, $eventId, $userId);
    if (!$stmt->execute()) {
        die("Error updating event: " . $stmt->error);
    }
    $stmt->close();

    // Handle file deletion
    if (!empty($_POST['delete_files'])) {
        foreach ($_POST['delete_files'] as $fileId) {
            $fileId = intval($fileId);
            $deleteStmt = $conn->prepare("DELETE FROM event_files WHERE id = ? AND eventId = ?");
            $deleteStmt->bind_param("ii", $fileId, $eventId);
            $deleteStmt->execute();
            $deleteStmt->close();
        }
    }

    // Handle new file uploads
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (isset($_FILES['new_files'])) {
        foreach ($_FILES['new_files']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['new_files']['error'][$key] === UPLOAD_ERR_OK) {
                $fileName = basename($_FILES['new_files']['name'][$key]);
                $targetFilePath = $uploadDir . time() . '_' . $fileName;

                if (move_uploaded_file($tmpName, $targetFilePath)) {
                    $fileStmt = $conn->prepare("INSERT INTO event_files (eventId, filePath) VALUES (?, ?)");
                    if (!$fileStmt) {
                        die("Error preparing file statement: " . $conn->error);
                    }

                    $fileStmt->bind_param("is", $eventId, $targetFilePath);
                    $fileStmt->execute();
                    $fileStmt->close();
                }
            }
        }
    }

    header("Location: organizer.php");
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #f8f9fa;
    }

    .container {
        max-width: 600px;
        margin: 50px auto;
        padding: 20px;
        background-color: #fff;
        border-radius: 5px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    h2 {
        margin-bottom: 20px;
        text-align: center;
    }

    form label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
    }

    form input,
    form select,
    form button {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border: 1px solid #ddd;
        border-radius: 5px;
        box-sizing: border-box;
    }

    form button {
        background-color: #007bff;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
    }

    form button:hover {
        background-color: #0056b3;
    }

    .file-list {
        display: flex;
        flex-direction: column; /* Arrange files in a vertical column */
        align-items: flex-start; /* Align all items to the left */
        gap: 10px; /* Add spacing between file rows */
        margin-bottom: 25px;
    }

    .file-list div {
        display: flex;
        align-items: center; /* Vertically align the checkbox and file name */
        gap: 30px; /* Add spacing between checkbox and file name */
    }

    .file-list div input[type="checkbox"] {
        margin: 0; /* Reset any extra margin */
    }

    .file-list div span {
        text-align: left; /* Ensure text stays aligned to the left */
        white-space: nowrap; /* Prevent file name from wrapping */
        overflow: hidden; /* Hide overflowing text */
        text-overflow: ellipsis; /* Add ellipsis to truncated file names */
    }
</style>

</head>
<body>
    <div class="container">
        <h2>Edit Event</h2>
        <form action="edit_event.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId'] ?? $_POST['eventId']); ?>">

            <label for="event_name">Event Name</label>
            <input type="text" id="event_name" name="event_name" value="<?php echo htmlspecialchars($event['name'] ?? ''); ?>" required>

            <label for="event_date">Event Date</label>
            <input type="date" id="event_date" name="event_date" value="<?php echo htmlspecialchars($event['date'] ?? ''); ?>" required>

            <label for="event_location">Event Location</label>
            <input type="text" id="event_location" name="event_location" value="<?php echo htmlspecialchars($event['location'] ?? ''); ?>" required>

            <label for="event_type">Event Type</label>
            <select id="event_type" name="event_type" required>
                <option value="">-- Select Event Type --</option>
                <option value="Conference" <?php echo isset($event['type']) && $event['type'] === 'Conference' ? 'selected' : ''; ?>>Conference</option>
                <option value="Workshop" <?php echo isset($event['type']) && $event['type'] === 'Workshop' ? 'selected' : ''; ?>>Workshop</option>
                <option value="Seminar" <?php echo isset($event['type']) && $event['type'] === 'Seminar' ? 'selected' : ''; ?>>Seminar</option>
                <option value="Other" <?php echo isset($event['type']) && $event['type'] === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>

            <div class="file-list">
                <label>Existing Files</label>
                <?php foreach ($files as $file) : ?>
                    <div>
                        <input type="checkbox" name="delete_files[]" value="<?php echo $file['id']; ?>">
                        <?php echo htmlspecialchars(basename($file['filePath'])); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <label for="new_files">Upload New Files</label>
            <input type="file" id="new_files" name="new_files[]" multiple>

            <button type="submit">Update Event</button>
        </form>
    </div>
</body>
</html>
