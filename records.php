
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

function validRecordToken() {
    return isset($_POST['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!validRecordToken()) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST['action'] ?? '';

    // ADD COLLECTION RECORD
    if ($action == "add") {

        $schedule_id = (int)$_POST['schedule_id'];
        $actual_date = $_POST['actual_date'];
        $actual_time = $_POST['actual_time'];
        $notes = trim($_POST['notes']);

        if ($schedule_id <= 0 || empty($actual_date) || empty($actual_time)) {
            $message = "Please fill in all required fields.";
            $message_type = "error";

        } else {

            $check = $conn->prepare(
                "SELECT schedule_id FROM schedules
                 WHERE schedule_id = ? AND status = 'Completed'"
            );

            $check->bind_param("i", $schedule_id);
            $check->execute();

            $schedule = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$schedule) {
                $message = "Only completed schedules can have collection records.";
                $message_type = "error";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO collection_records
                    (schedule_id, actual_date, actual_time, notes)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "isss",
                    $schedule_id,
                    $actual_date,
                    $actual_time,
                    $notes
                );

                try {
                    if ($stmt->execute()) {
                        header("Location: records.php?success=added");
                        exit();
                    }
                } catch (mysqli_sql_exception $e) {
                    $message = "A collection record already exists for this schedule.";
                    $message_type = "error";
                }

                if (empty($message)) {
                    $message = "Failed to save collection record.";
                    $message_type = "error";
                }

                $stmt->close();
            }
        }
    }

    // UPDATE COLLECTION RECORD
    if ($action == "update") {

        $record_id = (int)$_POST['record_id'];
        $actual_date = $_POST['actual_date'];
        $actual_time = $_POST['actual_time'];
        $notes = trim($_POST['notes']);

        if ($record_id <= 0 || empty($actual_date) || empty($actual_time)) {

            $message = "Please fill in all required fields.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare(
                "UPDATE collection_records
                 SET actual_date = ?, actual_time = ?, notes = ?
                 WHERE record_id = ?"
            );

            $stmt->bind_param(
                "sssi",
                $actual_date,
                $actual_time,
                $notes,
                $record_id
            );

            if ($stmt->execute()) {
                header("Location: records.php?success=updated");
                exit();
            } else {
                $message = "Failed to update collection record.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // DELETE COLLECTION RECORD
    if ($action == "delete") {

        $record_id = (int)$_POST['record_id'];

        $stmt = $conn->prepare(
            "DELETE FROM collection_records WHERE record_id = ?"
        );

        $stmt->bind_param("i", $record_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            header("Location: records.php?success=deleted");
            exit();
        } else {
            $message = "Failed to delete collection record.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// Success messages
if (isset($_GET['success'])) {

    if ($_GET['success'] == "added") {
        $message = "Collection record saved successfully!";

    } elseif ($_GET['success'] == "updated") {
        $message = "Collection record updated successfully!";

    } elseif ($_GET['success'] == "deleted") {
        $message = "Collection record deleted successfully!";
    }
}

// Get record being edited
$edit_record = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM collection_records WHERE record_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_record = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Get completed schedules without existing records
$completed_schedules = $conn->query(
    "SELECT schedules.schedule_id,
            locations.location_name,
            teams.team_name,
            schedules.scheduled_date
     FROM schedules
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     LEFT JOIN collection_records
        ON schedules.schedule_id = collection_records.schedule_id
     WHERE schedules.status = 'Completed'
       AND collection_records.record_id IS NULL
     ORDER BY schedules.scheduled_date DESC"
);

// Get all collection records
$records = $conn->query(
    "SELECT collection_records.*,
            locations.location_name,
            teams.team_name
     FROM collection_records
     INNER JOIN schedules
        ON collection_records.schedule_id = schedules.schedule_id
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     ORDER BY collection_records.actual_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Collection Records - WCMS</title>

    <link rel="stylesheet" href="/waste_management/assets/css/style.css?v=5">
</head>

<body class="dashboard-body">

<div class="dashboard-container">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-main">

        <?php include '../includes/header.php'; ?>

        <!-- RECORD FORM -->
        <section class="dashboard-section">

            <h2>
                <?php echo $edit_record ? "Edit Collection Record" : "Record Waste Collection"; ?>
            </h2>

            <?php if (!empty($message)): ?>
                <p class="<?php echo $message_type; ?>-message">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="records.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="action"
                       value="<?php echo $edit_record ? 'update' : 'add'; ?>">

                <?php if ($edit_record): ?>

                    <input type="hidden" name="record_id"
                           value="<?php echo $edit_record['record_id']; ?>">

                    <p>
                        Editing record #<?php echo $edit_record['record_id']; ?>
                    </p>

                <?php else: ?>

                    <label>Select Completed Schedule</label>

                    <select name="schedule_id" required>

                        <option value="">Choose Schedule</option>

                        <?php while ($schedule = $completed_schedules->fetch_assoc()): ?>

                            <option value="<?php echo $schedule['schedule_id']; ?>">
                                <?php echo htmlspecialchars(
                                    $schedule['location_name'] . " - " .
                                    $schedule['team_name'] . " (Scheduled: " .
                                    $schedule['scheduled_date'] . ")"
                                ); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                <?php endif; ?>

                <label>Actual Collection Date</label>

                <input type="date" name="actual_date"
                       value="<?php echo htmlspecialchars($edit_record['actual_date'] ?? ''); ?>"
                       required>

                <label>Actual Collection Time</label>

                <input type="time" name="actual_time"
                       value="<?php echo htmlspecialchars($edit_record['actual_time'] ?? ''); ?>"
                       required>

                <label>Collection Notes</label>

                <textarea name="notes" rows="4"
                    placeholder="Enter collection details..."><?php echo htmlspecialchars($edit_record['notes'] ?? ''); ?></textarea>

                <button type="submit">
                    <?php echo $edit_record ? "Update Record" : "Save Collection Record"; ?>
                </button>

                <?php if ($edit_record): ?>
                    <a href="records.php" class="cancel-link">Cancel</a>
                <?php endif; ?>

            </form>

        </section>

        <!-- COLLECTION HISTORY -->
        <section class="dashboard-section">

            <h2>Collection History</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Location</th>
                            <th>Team</th>
                            <th>Actual Date</th>
                            <th>Actual Time</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($records && $records->num_rows > 0): ?>

                        <?php while ($record = $records->fetch_assoc()): ?>

                            <tr>

                                <td><?php echo $record['record_id']; ?></td>

                                <td><?php echo htmlspecialchars($record['location_name']); ?></td>

                                <td><?php echo htmlspecialchars($record['team_name']); ?></td>

                                <td><?php echo htmlspecialchars($record['actual_date']); ?></td>

                                <td><?php echo htmlspecialchars($record['actual_time']); ?></td>

                                <td><?php echo htmlspecialchars($record['notes'] ?? ''); ?></td>

                                <td>

                                    <a class="edit-link"
                                       href="records.php?edit=<?php echo $record['record_id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="records.php"
                                          class="delete-form"
                                          onsubmit="return confirm('Are you sure you want to delete this collection record?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="record_id"
                                               value="<?php echo $record['record_id']; ?>">

                                        <button type="submit" class="delete-button">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">No collection records available yet.</td>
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
