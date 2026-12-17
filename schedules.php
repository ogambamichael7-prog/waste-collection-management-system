
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

include '../config/db_conn.php';

$message = "";
$message_type = "success";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function validScheduleToken() {
    return isset($_POST['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!validScheduleToken()) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST['action'] ?? '';

    // ADD SCHEDULE
    if ($action == "add" || $action == "update") {

        $location_id = (int)$_POST['location_id'];
        $team_id = (int)$_POST['team_id'];
        $scheduled_date = $_POST['scheduled_date'];
        $scheduled_time = $_POST['scheduled_time'];

        $status = $_POST['status'] ?? 'Pending';

        if (
            $location_id <= 0 ||
            $team_id <= 0 ||
            empty($scheduled_date) ||
            empty($scheduled_time)
        ) {
            $message = "Please fill in all required fields.";
            $message_type = "error";

        } elseif (
            $action == "update" &&
            !in_array($status, ['Pending', 'In Progress', 'Completed'])
        ) {
            $message = "Invalid schedule status.";
            $message_type = "error";

        } else {

            if ($action == "add") {

                $stmt = $conn->prepare(
                    "INSERT INTO schedules
                    (location_id, team_id, scheduled_date, scheduled_time)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iiss",
                    $location_id,
                    $team_id,
                    $scheduled_date,
                    $scheduled_time
                );

            } else {

                $schedule_id = (int)$_POST['schedule_id'];

                $stmt = $conn->prepare(
                    "UPDATE schedules
                     SET location_id = ?,
                         team_id = ?,
                         scheduled_date = ?,
                         scheduled_time = ?,
                         status = ?
                     WHERE schedule_id = ?"
                );

                $stmt->bind_param(
                    "iisssi",
                    $location_id,
                    $team_id,
                    $scheduled_date,
                    $scheduled_time,
                    $status,
                    $schedule_id
                );
            }

            if ($stmt->execute()) {
                $redirect = ($action == "add") ? "added" : "updated";

                header("Location: schedules.php?success=" . $redirect);
                exit();

            } else {
                $message = "Failed to save schedule.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // DELETE SCHEDULE
    if ($action == "delete") {

        $schedule_id = (int)$_POST['schedule_id'];

        $stmt = $conn->prepare(
            "DELETE FROM schedules WHERE schedule_id = ?"
        );

        $stmt->bind_param("i", $schedule_id);

        try {
            if ($stmt->execute()) {
                header("Location: schedules.php?success=deleted");
                exit();
            }
        } catch (mysqli_sql_exception $e) {
            $message = "This schedule cannot be deleted because it has a collection record.";
            $message_type = "error";
        }

        if (empty($message)) {
            $message = "Failed to delete schedule.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// Success messages
if (isset($_GET['success'])) {

    if ($_GET['success'] == "added") {
        $message = "Schedule created successfully!";

    } elseif ($_GET['success'] == "updated") {
        $message = "Schedule updated successfully!";

    } elseif ($_GET['success'] == "deleted") {
        $message = "Schedule deleted successfully!";
    }
}

// Get schedule being edited
$edit_schedule = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM schedules WHERE schedule_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_schedule = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Fetch locations and teams
$locations = $conn->query(
    "SELECT * FROM locations ORDER BY location_name ASC"
);

$teams = $conn->query(
    "SELECT * FROM teams ORDER BY team_name ASC"
);

// Fetch schedules
$result = $conn->query(
    "SELECT schedules.*,
            locations.location_name,
            teams.team_name
     FROM schedules
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     ORDER BY schedules.scheduled_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Collection Schedules - WCMS</title>

    <link rel="stylesheet" href="/waste_management/assets/css/style.css?v=5">
</head>

<body class="dashboard-body">

<div class="dashboard-container">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-main">

        <?php include '../includes/header.php'; ?>

        <!-- SCHEDULE FORM -->
        <section class="dashboard-section">

            <h2>
                <?php echo $edit_schedule ? "Edit Collection Schedule" : "Create Collection Schedule"; ?>
            </h2>

            <?php if (!empty($message)): ?>
                <p class="<?php echo $message_type; ?>-message">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="schedules.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="action"
                       value="<?php echo $edit_schedule ? 'update' : 'add'; ?>">

                <?php if ($edit_schedule): ?>
                    <input type="hidden" name="schedule_id"
                           value="<?php echo $edit_schedule['schedule_id']; ?>">
                <?php endif; ?>

                <label>Select Location</label>

                <select name="location_id" required>
                    <option value="">Choose Location</option>

                    <?php while ($location = $locations->fetch_assoc()): ?>

                        <option value="<?php echo $location['location_id']; ?>"
                            <?php
                            if ($edit_schedule &&
                                $edit_schedule['location_id'] == $location['location_id']) {
                                echo "selected";
                            }
                            ?>>
                            <?php echo htmlspecialchars($location['location_name']); ?>
                        </option>

                    <?php endwhile; ?>
                </select>

                <label>Assign Collection Team</label>

                <select name="team_id" required>
                    <option value="">Choose Team</option>

                    <?php while ($team = $teams->fetch_assoc()): ?>

                        <option value="<?php echo $team['team_id']; ?>"
                            <?php
                            if ($edit_schedule &&
                                $edit_schedule['team_id'] == $team['team_id']) {
                                echo "selected";
                            }
                            ?>>
                            <?php echo htmlspecialchars($team['team_name']); ?>
                        </option>

                    <?php endwhile; ?>
                </select>

                <label>Collection Date</label>

                <input type="date" name="scheduled_date"
                       value="<?php echo htmlspecialchars($edit_schedule['scheduled_date'] ?? ''); ?>"
                       required>

                <label>Collection Time</label>

                <input type="time" name="scheduled_time"
                       value="<?php echo htmlspecialchars($edit_schedule['scheduled_time'] ?? ''); ?>"
                       required>

                <?php if ($edit_schedule): ?>

                    <label>Schedule Status</label>

                    <select name="status" required>
                        <?php
                        $statuses = ['Pending', 'In Progress', 'Completed'];

                        foreach ($statuses as $status):
                        ?>
                            <option value="<?php echo $status; ?>"
                                <?php
                                if ($edit_schedule['status'] == $status) {
                                    echo "selected";
                                }
                                ?>>
                                <?php echo $status; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php endif; ?>

                <button type="submit">
                    <?php echo $edit_schedule ? "Update Schedule" : "Create Schedule"; ?>
                </button>

                <?php if ($edit_schedule): ?>
                    <a href="schedules.php" class="cancel-link">Cancel</a>
                <?php endif; ?>

            </form>

        </section>

        <!-- SCHEDULE TABLE -->
        <section class="dashboard-section">

            <h2>All Collection Schedules</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Location</th>
                            <th>Team</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($schedule = $result->fetch_assoc()): ?>

                            <tr>

                                <td><?php echo $schedule['schedule_id']; ?></td>

                                <td><?php echo htmlspecialchars($schedule['location_name']); ?></td>

                                <td><?php echo htmlspecialchars($schedule['team_name']); ?></td>

                                <td><?php echo htmlspecialchars($schedule['scheduled_date']); ?></td>

                                <td><?php echo htmlspecialchars($schedule['scheduled_time']); ?></td>

                                <td><?php echo htmlspecialchars($schedule['status']); ?></td>

                                <td>

                                    <a class="edit-link"
                                       href="schedules.php?edit=<?php echo $schedule['schedule_id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="schedules.php"
                                          class="delete-form"
                                          onsubmit="return confirm('Are you sure you want to delete this schedule?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="schedule_id"
                                               value="<?php echo $schedule['schedule_id']; ?>">

                                        <button type="submit" class="delete-button">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">No collection schedules created yet.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
