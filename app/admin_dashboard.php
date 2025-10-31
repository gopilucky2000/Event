<?php
require '../src/db_connect.php';

// --- AUTHORIZATION CHECK ---
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$message = '';

// --- LOGOUT LOGIC ---
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

// --- CRUD LOGIC ---

// 1. CREATE Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $name = $_POST['name'] ?? '';
    $date = $_POST['date'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';

    $stmt = $conn->prepare("INSERT INTO events (name, date, location, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $date, $location, $description);
    if ($stmt->execute()) {
        $message = "Event created successfully!";
    } else {
        $message = "Error creating event: " . $stmt->error;
    }
    $stmt->close();
}

// 2. DELETE Logic
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Event deleted successfully!";
    } else {
        $message = "Error deleting event: " . $stmt->error;
    }
    $stmt->close();
    header('Location: admin_dashboard.php?message=' . urlencode($message));
    exit;
}

// 3. UPDATE Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = (int)$_POST['id'];
    $name = $_POST['name'] ?? '';
    $date = $_POST['date'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';

    $stmt = $conn->prepare("UPDATE events SET name = ?, date = ?, location = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $name, $date, $location, $description, $id);
    if ($stmt->execute()) {
        $message = "Event updated successfully!";
    } else {
        $message = "Error updating event: " . $stmt->error;
    }
    $stmt->close();
    // Redirect to show message and prevent re-submission
    header('Location: admin_dashboard.php?message=' . urlencode($message));
    exit;
}

// Read all events for display
$result = $conn->query("SELECT id, name, date, location, description FROM events ORDER BY date ASC");
$events = $result->fetch_all(MYSQLI_ASSOC);

// Function to fetch registrations for displaying details
function get_registrations($conn, $event_id) {
    $stmt = $conn->prepare("SELECT user_name, user_email, registered_at FROM registrations WHERE event_id = ? ORDER BY registered_at DESC");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $registrations = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $registrations;
}

// Check for messages passed via GET after a redirect
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

// Close connection at the very end of the script execution
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Event Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Admin Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! | <a href="admin_dashboard.php?logout=1">Logout</a></p>

        <?php if ($message): ?>
            <p class="message" style="color: <?php echo strpos($message, 'successfully') !== false ? 'green' : 'red'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <h2>Create New Event</h2>
        <form method="POST" class="create-form">
            <input type="hidden" name="action" value="create">
            <label for="create_name">Name:</label>
            <input type="text" id="create_name" name="name" required><br>
            <label for="create_date">Date:</label>
            <input type="date" id="create_date" name="date" required><br>
            <label for="create_location">Location:</label>
            <input type="text" id="create_location" name="location" required><br>
            <label for="create_description">Description:</label>
            <textarea id="create_description" name="description" rows="3"></textarea><br>
            <button type="submit">Add Event</button>
        </form>

        <hr>

        <h2>Manage Existing Events & View Registrations</h2>
        <?php if (empty($events)): ?>
            <p>No events found.</p>
        <?php else: ?>
            <table border="1" width="100%" class="admin-table">
                <tr>
                    <th>Name</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Registrations</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($events as $event): 
                    // Re-connect for function usage since the main connection was closed
                    require '../src/db_connect.php';
                    $registrations = get_registrations($conn, $event['id']);
                    $conn->close();
                    ?>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
                        
                        <tr>
                            <td><input type="text" name="name" value="<?php echo htmlspecialchars($event['name']); ?>" required></td>
                            <td><input type="date" name="date" value="<?php echo htmlspecialchars($event['date']); ?>" required></td>
                            <td><input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required></td>
                            <td><?php echo count($registrations); ?> <a href="#regs-<?php echo $event['id']; ?>">(View)</a></td>
                            <td>
                                <button type="submit">Update</button>
                                <a href="?action=delete&id=<?php echo $event['id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($event['name']); ?>?')" 
                                   style="color: red;">Delete</a>
                            </td>
                        </tr>
                        
                        <tr>
                            <td colspan="5" style="padding: 5px 10px; background-color: #f9f9f9;">
                                <label style="font-weight: bold;">Description:</label>
                                <textarea name="description" rows="2" style="width: 99%; box-sizing: border-box;"><?php echo htmlspecialchars($event['description']); ?></textarea>
                            </td>
                        </tr>
                    </form>

                    <tr>
                        <td colspan="5" id="regs-<?php echo $event['id']; ?>" style="padding: 10px; border-bottom: 3px double #333;">
                            <h4>Registrations for: <?php echo htmlspecialchars($event['name']); ?></h4>
                            <?php if (empty($registrations)): ?>
                                <p>No registrations yet.</p>
                            <?php else: ?>
                                <ol>
                                    <?php foreach ($registrations as $reg): ?>
                                        <li><?php echo htmlspecialchars($reg['user_name']); ?> (<?php echo htmlspecialchars($reg['user_email']); ?>) - Registered: <?php echo $reg['registered_at']; ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>