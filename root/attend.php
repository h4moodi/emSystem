<?php
// Include database connection
include 'connect.php';

// Start session
session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to attend an event.");
}

$userId = $_SESSION['userId'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventId = intval($_POST['eventId']);
    $attendanceCode = trim($_POST['attendanceCode']);
    $rating = intval($_POST['rating']);

    // Validate attendanceCode
    $query = "SELECT attendanceCode FROM events WHERE eventId = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $stmt->bind_result($dbAttendanceCode);
    $stmt->fetch();
    $stmt->close();

    if ($dbAttendanceCode !== $attendanceCode) {
        echo "<script>alert('Invalid attendance code.'); window.history.back();</script>";
        exit;
    }

    // Insert attendance record
    $query = "INSERT INTO attendance (eventId, userId, rating) VALUES (?, ?, ?)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("iii", $eventId, $userId, $rating);
    $stmt->execute();
    $stmt->close();

    echo "<script>alert('Attendance recorded successfully!'); window.location.href='attendee.php';</script>";
    exit;
}

// Validate eventId from GET
if (!isset($_GET['eventId']) || !is_numeric($_GET['eventId'])) {
    die("Invalid event.");
}

$eventId = intval($_GET['eventId']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attend Event</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #333;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input, select, button {
            width: 100%;
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        button {
            background-color: #28a745;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Attend Event</h2>
        <form method="POST" action="attend.php">
            <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($eventId); ?>">
            <label for="attendanceCode">Attendance Code</label>
            <input type="text" id="attendanceCode" name="attendanceCode" required>

            <label for="rating">Rate the Event (1 to 5)</label>
            <select id="rating" name="rating" required>
                <option value="">-- Select Rating --</option>
                <option value="1">1 - Poor</option>
                <option value="2">2 - Fair</option>
                <option value="3">3 - Good</option>
                <option value="4">4 - Very Good</option>
                <option value="5">5 - Excellent</option>
            </select>

            <button type="submit">Submit</button>
        </form>
    </div>
</body>
</html>
