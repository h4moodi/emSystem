<?php
// Database connection setup
$servername = "localhost";
$username = "root";
$password = "usbw";
$dbname = "cems";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!empty($_GET['eventId'])) {
    $eventId = intval($_GET['eventId']);

    // Fetch file paths for the event
    $fetchFilesQuery = "SELECT filePath FROM event_files WHERE eventId = ?";
    $stmt = $conn->prepare($fetchFilesQuery);

    if ($stmt) {
        $stmt->bind_param('i', $eventId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Create a temporary zip file
            $zip = new ZipArchive();
            $zipFileName = "event_files_$eventId.zip";

            if ($zip->open($zipFileName, ZipArchive::CREATE) !== TRUE) {
                die("Could not create ZIP file.");
            }

            while ($row = $result->fetch_assoc()) {
                $filePath = $row['filePath'];
                if (file_exists($filePath)) {
                    $zip->addFile($filePath, basename($filePath));
                }
            }

            $zip->close();

            // Download the zip file
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename=' . basename($zipFileName));
            header('Content-Length: ' . filesize($zipFileName));

            readfile($zipFileName);

            // Delete the temporary zip file
            unlink($zipFileName);
            exit;
        } else {
            die("No files found for this event.");
        }

        $stmt->close();
    } else {
        die("Error preparing statement: " . $conn->error);
    }
} else {
    die("No event ID provided.");
}

$conn->close();
?>
