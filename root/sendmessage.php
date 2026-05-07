<?php
// Display errors for debugging (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include the database connection file
require 'connect.php';

// Start the session to get user details
session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to send messages.");
}

$userId = $_SESSION['userId'];

// Check if the request method is GET to retrieve event information
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $eventId = intval($_GET['eventId'] ?? 0); // Ensure eventId is an integer

    if ($eventId <= 0) {
        die("Invalid event ID.");
    }

    // Verify if the user is associated with the event (either organizer or attendee)
    $stmt = $mysqli->prepare("
        SELECT * FROM events e
        LEFT JOIN event_registrations er ON e.eventId = er.eventId
        WHERE e.eventId = ? AND (e.organizerId = ? OR er.userId = ?)
    ");
    $stmt->bind_param("iii", $eventId, $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("You are not associated with this event or do not have permission to send a message.");
    }

    $event = $result->fetch_assoc();
    $stmt->close();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process the message submission
    $eventId = intval($_POST['eventId'] ?? 0);
    $messageContent = trim($_POST['messageContent'] ?? '');

    if ($eventId <= 0 || empty($messageContent)) {
        die("Invalid input. Please provide a valid event ID and message content.");
    }

    // Insert the message into the database
    $stmt = $mysqli->prepare("INSERT INTO eventmessages (eventId, userId, messageContent) VALUES (?, ?, ?)");
    if (!$stmt) {
        die("Error preparing statement: " . $mysqli->error);
    }

    $stmt->bind_param("iis", $eventId, $userId, $messageContent);

    if ($stmt->execute()) {
        if ($_SESSION['userType'] === 'attd') {
            echo "<script>alert('Message sent successfully!'); window.location.href='attendee.php';</script>";
        } elseif ($_SESSION['userType'] === 'orgz') {
            echo "<script>alert('Message sent successfully!'); window.location.href='organizer.php';</script>";
        } else {
            echo "<script>alert('Message sent successfully!'); window.location.href='login.php';</script>";
        }
        exit;
    } else {
        die("Error sending message: " . $stmt->error);
    }

    $stmt->close();
}

// Close the database connection
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Message</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 40%;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #ccc;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 5px;
            font-weight: bold;
        }

        textarea, button {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        textarea {
            resize: none;
            height: 100px;
        }

        button {
            background-color: #28a745;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            border: none;
        }

        button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Send Message</h2>
        <form action="sendMessage.php" method="POST">
            <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($eventId); ?>">
            <label for="messageContent">Message Content</label>
            <textarea id="messageContent" name="messageContent" placeholder="Type your message here..." required></textarea>
            <button type="submit">Send Message</button>
        </form>
    </div>
</body>
</html>
