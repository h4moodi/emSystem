<?php
// Include database connection
$host = "localhost";
$user = "root";
$pass = "usbw";
$database_in_use = "cems";

$conn = new mysqli($host, $user, $pass, $database_in_use);

// Start session
session_start();
if (!isset($_SESSION['userId']) || $_SESSION['userType'] !== 'admn') {
    die("You must be logged in as an admin to access this page.");
}

// Handle event approval
if (isset($_POST['approve'])) {
    $eventId = (int)$_POST['eventId'];
    $approveQuery = "INSERT INTO approved (eventId) VALUES (?)";
    $stmt = $conn->prepare($approveQuery);
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $stmt->close();
}

// Handle event decline
if (isset($_POST['decline'])) {
    $eventId = (int)$_POST['eventId'];
    $declineQuery = "DELETE FROM events WHERE eventId = ?";
    $stmt = $conn->prepare($declineQuery);
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $stmt->close();
}

// Fetch all events with approval status
$sql = "SELECT e.*, IF(a.eventId IS NOT NULL, 1, 0) AS isApproved FROM events e LEFT JOIN approved a ON e.eventId = a.eventId";
$result = $conn->query($sql);
$events = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
        }

        .event-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
        }

        .event-details {
            flex-grow: 1;
        }

        .event-actions {
            display: flex;
            gap: 10px;
        }

        .button {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            color: #fff;
            cursor: pointer;
        }

        .view-details-button {
            background-color: #42c9a8;
        }

        .approve-button {
            background-color: #28a745;
        }

        .decline-button {
            background-color: #dc3545;
        }

        .logout-container {
            text-align: right;
            margin: 10px 0;
        }

        .logout-button {
            background-color: #ffc107;
            color: #000;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
    <script>
        function handleDecline(button, eventId) {
            const formData = new FormData();
            formData.append('decline', '1');
            formData.append('eventId', eventId);

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    button.closest('.event-card').remove();
                } else {
                    alert('Failed to decline the event.');
                }
            })
            .catch(() => {
                alert('An error occurred.');
            });
        }
    </script>
</head>
<body>
<div class="container">
    <div class="logout-container">
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-button">Log Out</button>
        </form>
    </div>

    <h1>Admin Dashboard</h1>

    <div class="events">
        <?php if (!empty($events)) : ?>
            <?php foreach ($events as $event) : ?>
                <div class="event-card">
                    <div class="event-details">
                        <h4><?php echo htmlspecialchars($event['name']); ?></h4>
                        <p><strong>Date:</strong> <?php echo htmlspecialchars($event['date']); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
                        <p><strong>Type:</strong> <?php echo htmlspecialchars($event['type']); ?></p>
                    </div>
                    <div class="event-actions">
                        <form action="viewDetails.php" method="GET">
                            <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                            <button class="button view-details-button" type="submit">View Details</button>
                        </form>
                        <?php if (!$event['isApproved']) : ?>
                            <form method="POST">
                                <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                                <button class="button approve-button" name="approve" type="submit">Approve</button>
                            </form>
                        <?php endif; ?>
                        <button class="button decline-button" onclick="handleDecline(this, <?php echo htmlspecialchars($event['eventId']); ?>)">Decline</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p>No events found.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
