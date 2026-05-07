<?php
// Include database connection
$host = "localhost";
$user = "root";
$pass = "usbw";
$database_in_use = "cems";

$conn = new mysqli($host, $user, $pass, $database_in_use);

// Start session
session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to access this page.");
}

// Get eventId from GET request
if (!isset($_GET['eventId'])) {
    die("Event ID not specified.");
}

$eventId = (int) $_GET['eventId'];

// Fetch event details
$eventQuery = "SELECT * FROM events WHERE eventId = ?";
$stmt = $conn->prepare($eventQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$eventResult = $stmt->get_result();

if ($eventResult->num_rows === 0) {
    die("Event not found.");
}

$event = $eventResult->fetch_assoc();

// Fetch statistics
$registrationsQuery = "SELECT COUNT(*) AS registrations FROM event_registrations WHERE eventId = ?";
$stmt = $conn->prepare($registrationsQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$registrationsResult = $stmt->get_result()->fetch_assoc()['registrations'];

$attendanceQuery = "SELECT COUNT(*) AS attendance FROM attendance WHERE eventId = ?";
$stmt = $conn->prepare($attendanceQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$attendanceResult = $stmt->get_result()->fetch_assoc()['attendance'];

$ratingsQuery = "SELECT rating, COUNT(rating) AS count FROM attendance WHERE eventId = ? GROUP BY rating";
$stmt = $conn->prepare($ratingsQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$ratingsResult = $stmt->get_result();

$ratingsData = [];
$averageRating = 0;
$totalRatings = 0;
$totalScore = 0;
while ($row = $ratingsResult->fetch_assoc()) {
    $ratingsData[$row['rating']] = $row['count'];
    $totalRatings += $row['count'];
    $totalScore += $row['rating'] * $row['count'];
}

if ($totalRatings > 0) {
    $averageRating = $totalScore / $totalRatings;
}

$messagesQuery = "SELECT messageContent FROM eventmessages WHERE eventId = ?";
$stmt = $conn->prepare($messagesQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$messagesResult = $stmt->get_result();
$messages = [];
while ($row = $messagesResult->fetch_assoc()) {
    $messages[] = $row['messageContent'];
}

$resourcesQuery = "SELECT requestedResources FROM events WHERE eventId = ?";
$stmt = $conn->prepare($resourcesQuery);
$stmt->bind_param("i", $eventId);
$stmt->execute();
$resourcesResult = $stmt->get_result();
$resources = $resourcesResult->fetch_assoc()['requestedResources'];

$stmt->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Details</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
        }

        .chart-container {
            margin: 20px 0;
        }

        .messages {
            background: #f1f1f1;
            padding: 10px;
            border-radius: 5px;
        }

        .message {
            margin-bottom: 10px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }

    </style>
</head>
<body>
<div class="container">
    <h1>Event Details: <?php echo htmlspecialchars($event['name']); ?></h1>
    <p><strong>Date:</strong> <?php echo htmlspecialchars($event['date']); ?></p>
    <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
    <p><strong>Type:</strong> <?php echo htmlspecialchars($event['type']); ?></p>
    <p><strong>Requested Resources:</strong> <?php echo htmlspecialchars($resources); ?></p>

    <div class="chart-container">
        <canvas id="registrationsChart"></canvas>
    </div>

    <div class="chart-container">
        <canvas id="ratingsChart"></canvas>
    </div>

    <h2>Messages</h2>
    <div class="messages">
        <?php if (!empty($messages)): ?>
            <?php foreach ($messages as $message): ?>
                <div class="message">- <?php echo htmlspecialchars($message); ?></div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No messages found for this event.</p>
        <?php endif; ?>
    </div>
</div>
<script>
    const registrationsChartCtx = document.getElementById('registrationsChart').getContext('2d');
    new Chart(registrationsChartCtx, {
        type: 'bar',
        data: {
            labels: ['Registered', 'Attended'],
            datasets: [{
                label: 'Count',
                data: [<?php echo $registrationsResult; ?>, <?php echo $attendanceResult; ?>],
                backgroundColor: ['#42c9a8', '#28a745'],
            }]
        }
    });

    const ratingsChartCtx = document.getElementById('ratingsChart').getContext('2d');
    new Chart(ratingsChartCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode(array_keys($ratingsData)); ?>,
            datasets: [{
                data: <?php echo json_encode(array_values($ratingsData)); ?>,
                backgroundColor: ['#ff6384', '#36a2eb', '#ffce56', '#4bc0c0', '#9966ff']
            }]
        }
    });
</script>
</body>
</html>

