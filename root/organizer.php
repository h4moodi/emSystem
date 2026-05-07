<?php
// Include database connection
$host = "localhost";
$user = "root";
$pass = "usbw";
$database_in_use = "cems";

$conn = new mysqli($host, $user, $pass, $database_in_use);

// Start session to get user ID
session_start();
if (!isset($_SESSION['userId'])) {
    die("You must be logged in to access this page.");
}
$organizerId = $_SESSION['userId'];

// Fetch events from the database for the logged-in organizer
$sql = "SELECT * FROM events WHERE organizerId = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $organizerId);
$stmt->execute();
$result = $stmt->get_result();

$events = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

// Fetch messages for the organizer's events
$inboxMessages = [];
$query = "
    SELECT em.messageContent, e.name AS eventName, u.firstname, u.lastname, u.userType 
    FROM eventmessages em
    JOIN events e ON em.eventId = e.eventId
    JOIN users u ON em.userId = u.userId
    WHERE e.organizerId = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $organizerId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $inboxMessages[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
        }

        .container {
            display: flex;
            justify-content: space-between;
            margin: 20px;
            gap: 20px;
        }

        .create-event {
            width: 30%; /* Smaller width for the Create Event section */
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #ccc;
            max-height: 620px;
        }

        .create-event h2 {
            margin-bottom: 20px;
            color: #333;
        }

        .create-event form label {
            display: block;
            margin-bottom: 2px;
            font-weight: bold;
        }

        .create-event form input,
        .create-event form select,
        .create-event form button {
            width: 95%; /* Adjusted width for form inputs */
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .create-event form select {
            width: 99%; /* Adjusted width for form inputs */
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .create-event form button {
            background-color: #28a745;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }

        .create-event form button:hover {
            background-color: #218838;
        }

        .your-events {
            width: 100%; /* Larger width for Your Events section */
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #ccc;
        }

        .your-events h2 {
            margin-bottom: 20px;
            color: #333;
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
        .view-details-button,
        .send-message-button,
        .download-button,
        .edit-button,
        .delete-button {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            color: #fff;
            cursor: pointer;
            font-size: 14px;
        }

        .view-details-button{
            background-color: #42c9a8;
        }

        .view-details-button:hover{
            background-color:rgb(15, 118, 92);
        }

        .send-message-button {
            background-color: #9c1970;
        }

        .send-message-button:hover {
            background-color: #5e0842;
        }

        .edit-button {
            background-color: orange;
        }

        .edit-button:hover {
            background-color: darkorange;
        }

        .download-button{
            background-color: blue;
        }
        .download-button:hover{
            background-color: darkblue;
        }


        .delete-button {
            background-color: red;
        }

        .delete-button:hover {
            background-color: darkred;
        }
        .logout-container {
    margin-top: 20px; /* Adds spacing between the inbox and logout section */
    padding: 15px;
    border: 1px solid #d6d6d6;
    border-radius: 8px;
    width: 25%; /* Match the container width */
    text-align: center;
    background-color: #f9f9f9;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    position: static; /* Default positioning */
}

        .logout-container h3 {
            margin: 10px 0;
            margin-bottom: 50px;
            color:rgb(0, 0, 0); /* Dark grey text for a clean look */
            font-family: Arial, sans-serif; /* Consistent sans-serif font */
        }

        .logout-button {
            background-color:rgb(186, 186, 186); /* Light grey button background */
            color:rgb(85, 85, 85); /* Dark grey text */
            padding: 10px 20px;
            border: none;
            margin-top: 10px;
            border-radius: 5px; /* Slightly rounded corners */
            cursor: pointer;
            font-size: 16px;
            font-family: Arial, sans-serif;
        }

        .logout-button:hover {
            background-color: #c9c9c9; /* Slightly darker grey on hover */
        }

        .inbox-container {
    margin-top: 20px; /* Adds spacing above the inbox */
    padding: 15px;
    border: 1px solid #d6d6d6;
    border-radius: 8px;
    background-color: #f9f9f9;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    overflow: auto; /* Prevents content overflow */
    width: 92%; /* Full-width to match parent */
    position: static; /* Default positioning to follow document flow */
}

.inbox-container h3 {
    margin-bottom: 15px;
    color: #333;
}

.message {
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 5px;
    margin-bottom: 10px;
    background-color: #f9f9f9;
}

.message p {
    margin: 0;
    color: #555;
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
        <!-- Create Event Section -->
        <div class="create-event">
            <h2>Create Event</h2>
            <form action="createEvent.php" method="POST" enctype="multipart/form-data">
                <label for="eventName">Event Name</label>
                <input type="text" id="eventName" name="eventName" required>
                <label for="eventDate">Event Date</label>
                <input type="date" id="eventDate" name="eventDate" required min="<?php echo date('Y-m-d'); ?>">
                <label for="eventLocation">Event Location</label>
                <input type="text" id="eventLocation" name="eventLocation" required>
                <label for="eventType">Event Type</label>
                <select id="eventType" name="eventType" required>
                    <option value="">-- Select Event Type --</option>
                    <option value="Conference">Conference</option>
                    <option value="Workshop">Workshop</option>
                    <option value="Seminar">Seminar</option>
                    <option value="Other">Other</option>
                </select>
                <label for="attendanceCode">Attendance Code</label>
                <input type="text" id="attendanceCode" name="attendanceCode" required>
                <label for="attendanceCode">Requested Resources</label>
                <input type="text" id="requestedResources" name="requestedResources" required>
                <label for="eventFiles">Upload Files</label>
                <input type="file" id="eventFiles" name="eventFiles[]" multiple>
                <button type="submit">Create Event</button>
            </form>
        </div>

        <!-- User's Events Section -->
        <div class="your-events">
            <h2>Your Events</h2>
            <?php if (!empty($events)) : ?>
                <?php foreach ($events as $event) : ?>
                    <div class="event-card">
                        <div class="event-details">
                            <h4><?php echo htmlspecialchars($event['name']); ?></h4>
                            <p>Date: <?php echo htmlspecialchars($event['date']); ?></p>
                            <p>Location: <?php echo htmlspecialchars($event['location']); ?></p>
                            <p>Type: <?php echo htmlspecialchars($event['type']); ?></p>
                        </div>
                        <div class="event-actions">
                            <form action="sendMessage.php" method="GET">
                                <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                                <button class="send-message-button" type="submit">Send Message</button>
                            </form>
                            <form action="viewDetails.php" method="GET">
                                <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                                <button class="view-details-button" type="submit">View Details</button>
                            </form>
                            <form action="edit_event.php" method="GET">
                                <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                                <button class="edit-button" type="submit">Edit</button>
                            </form>
                            <form action="delete_event.php" method="GET">
                                <input type="hidden" name="eventId" value="<?php echo htmlspecialchars($event['eventId']); ?>">
                                <button class="delete-button" type="submit">Delete</button>
                            </form>
                            <button class="download-button" onclick="checkFiles(<?php echo htmlspecialchars($event['eventId']); ?>, 'download_files.php?eventId=<?php echo htmlspecialchars($event['eventId']); ?>')">
                            Download Files
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p>No events found. Create your first event!</p>
            <?php endif; ?>
        </div>



    <div class="logout-container">
        <!-- Logout Section -->
        <h3>Welcome <?php echo htmlspecialchars($_SESSION['firstname']); ?></h3>
        <div class="inbox-container">
        <!-- Inbox Section -->
        <h3>Inbox</h3>
        <?php if (!empty($inboxMessages)) : ?>
            <?php foreach ($inboxMessages as $message) : ?>
                <div class="message">
                    <p><strong>Event:</strong> <?php echo htmlspecialchars($message['eventName']); ?></p>
                    <p><strong>From:</strong> <?php echo htmlspecialchars($message['firstname'] . ' ' . $message['lastname']); ?> (<?php echo htmlspecialchars($message['userType'] === 'orgz' ? 'Organizer' : 'Attendee'); ?>)</p>
                    <p><strong>Message:</strong> <?php echo htmlspecialchars($message['messageContent']); ?></p>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p>No messages found.</p>
        <?php endif; ?>
    </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-button">LOG OUT</button>
        </form>
    </div>
</div>
</body>
</html>
