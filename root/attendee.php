<?php


session_start();

// Include database connection
include 'connect.php';

// Check if the user is logged in and is an attendee
if (!isset($_SESSION['userId']) || $_SESSION['userType'] !== 'attd') {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['userId'];

// Handle event registration
if (isset($_POST['register'])) {
    $eventId = intval($_POST['eventId']);
    $query = "INSERT INTO event_registrations (userId, eventId) VALUES (?, ?)";
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param("ii", $userId, $eventId);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle event drop
if (isset($_POST['drop'])) {
    $eventId = intval($_POST['eventId']);
    $query = "DELETE FROM event_registrations WHERE userId = ? AND eventId = ?";
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param("ii", $userId, $eventId);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch registered events
$registeredEvents = [];
$query = "
    SELECT e.eventId, e.name, e.date, e.location, e.type 
    FROM events e
    INNER JOIN event_registrations er ON e.eventId = er.eventId
    WHERE er.userId = ? 
    AND e.eventId NOT IN (
        SELECT eventId FROM attendance WHERE userId = ?
    )";
if ($stmt = $mysqli->prepare($query)) {
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $registeredEvents[] = $row;
    }
    $stmt->close();
}

// Fetch available events
$availableEvents = [];
$query = "
    SELECT e.eventId, e.name, e.date, e.location, e.type 
    FROM events e
    WHERE e.eventId NOT IN (
        SELECT eventId FROM event_registrations WHERE userId = ?
    )
    AND e.eventId NOT IN (
        SELECT eventId FROM attendance WHERE userId = ?
    )";
if ($stmt = $mysqli->prepare($query)) {
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $availableEvents[] = $row;
    }
    $stmt->close();
}

// Fetch inbox messages with sender details
$inboxMessages = [];
$query = "
    SELECT em.messageContent, e.name AS eventName, u.firstname, u.lastname, u.userType 
    FROM eventmessages em
    JOIN events e ON em.eventId = e.eventId
    JOIN users u ON em.userId = u.userId
    JOIN event_registrations er ON er.eventId = e.eventId
    WHERE er.userId = ?";
if ($stmt = $mysqli->prepare($query)) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $inboxMessages[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendee Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            margin: 20px;
            gap: 20px;
        }

        .box {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .small-box {
            flex: 0 0 calc(30% - 20px);
            display: flex;
            flex-direction: column;
        }

        .large-box {
            flex: 0 0 calc(65% - 20px);
        }

        .logout-box {
            margin-top: 20px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .box h2 {
            font-size: 18px;
            margin-bottom: 15px;
            color: #333;
        }

        .event, .message {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .event {
            display: flex;
            justify-content: space-between; /* This will space out the content */
            align-items: center; /* This will vertically center the buttons */
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .event-details {
            font-size: 14px;
            color: #555;
            flex: 1; /* Allow the event details to take up available space */
        }

        .event-buttons {
            display: flex;
            gap: 10px; /* Space out the buttons */
            margin-left: auto; /* Push the buttons to the right */
        }

        .event button {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .event .drop {
            background-color: #dc3545;
            color: #fff;
        }

        .event .drop:hover {
            background-color: #c82333;
        }

        .event .register {
            background-color: #007bff;
            color: #fff;
            margin-left: auto;
        }

        .event .register:hover {
            background-color: #0056b3;
        }

        .event .download {
            background-color: #007bff;
            color: #fff;
        }

        .event .download:hover {
            background-color: #0056b3;
        }

        .event .send-message {
            background-color: #28a745;
            color: #fff;
        }

        .event .send-message:hover {
            background-color: #218838;
        }

        .logout-button {
            background-color: #6c757d;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
        }

        .logout-button:hover {
            background-color: #5a6268;

            .event .attend {
    background-color: #28a745; /* Green color */
    color: #fff;
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.event .attend:hover {
    background-color: #218838; /* Darker green on hover */
}
        }
    </style>
    <script>
    function checkFiles(eventId, callbackUrl) {
        fetch(`check_files.php?eventId=${eventId}`)
            .then(response => response.json())
            .then(data => {
                if (data.exists) {
                    // Redirect to the download page if files exist
                    window.location.href = callbackUrl;
                } else {
                    // Notify the user if no files are available
                    alert('No files have been uploaded for this event.');
                }
            })
            .catch(error => {
                console.error('Error checking files:', error);
                alert('An error occurred while checking for files.');
            });
    }
</script>

</head>
<body>
    <div class="container">
        <!-- Registered Events -->
        <div class="box small-box">
            <h2>Your Registered Events</h2>
            <?php foreach ($registeredEvents as $event): ?>
    <div class="event">
        <div class="event-details">
            <strong><?php echo htmlspecialchars($event['name']); ?></strong>
            <div>
                <?php echo htmlspecialchars($event['date']); ?> | <?php echo htmlspecialchars($event['location']); ?> | <?php echo htmlspecialchars($event['type']); ?>
            </div>
        </div>
        <div class="event-buttons">
            <form method="post">
                <input type="hidden" name="eventId" value="<?php echo $event['eventId']; ?>">
                <button type="submit" name="drop" class="drop">Drop</button>
            </form>
            <form action="download_files.php" method="get">
                <input type="hidden" name="eventId" value="<?php echo $event['eventId']; ?>">
                <button type="submit" class="download">Download Files</button>
            </form>
            <form action="sendMessage.php" method="get">
                <input type="hidden" name="eventId" value="<?php echo $event['eventId']; ?>">
                <button type="submit" class="send-message">Send Message</button>
            </form>
            <?php if ($event['date'] === date('Y-m-d')): // Check if the event date is today ?>
                <form action="attend.php" method="get">
                    <input type="hidden" name="eventId" value="<?php echo $event['eventId']; ?>">
                    <button type="submit" class="attend">Attend</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

            <!-- Inbox Section -->
            <div class="box">
                <h2>Inbox</h2>
                <?php if (!empty($inboxMessages)) : ?>
                    <?php foreach ($inboxMessages as $message): ?>
                        <div class="message">
                            <div class="message-details">
                                <p><strong>Event:</strong> <?php echo htmlspecialchars($message['eventName']); ?></p>
                                <p><strong>From:</strong> <?php echo htmlspecialchars($message['firstname'] . ' ' . $message['lastname']); ?> (<?php echo htmlspecialchars($message['userType'] === 'orgz' ? 'Organizer' : 'Attendee'); ?>)</p>
                                <p><strong>Message:</strong> <?php echo htmlspecialchars($message['messageContent']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p>No messages found.</p>
                <?php endif; ?>
            </div>

            <!-- Logout Section -->
            <div class="logout-box">
                <h3>Welcome <?php echo htmlspecialchars($_SESSION['firstname']); ?></h3>
                <form action="logout.php" method="POST">
                    <button type="submit" class="logout-button">LOG OUT</button>
                </form>
            </div>
        </div>

        <!-- Available Events -->
        <div class="box large-box">
            <h2>Available Events</h2>
            <?php foreach ($availableEvents as $event): ?>
                <div class="event">
                    <div class="event-details">
                        <strong><?php echo htmlspecialchars($event['name']); ?></strong>
                        <div>
                            <?php echo htmlspecialchars($event['date']); ?> | <?php echo htmlspecialchars($event['location']); ?> | <?php echo htmlspecialchars($event['type']); ?>
                        </div>
                    </div>
                    <form method="post" class="event-buttons">
                        <input type="hidden" name="eventId" value="<?php echo $event['eventId']; ?>">
                        <button type="submit" name="register" class="register">Register</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
