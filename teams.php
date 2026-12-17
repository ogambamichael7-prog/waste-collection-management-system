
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

function validTeamToken() {
    return isset($_POST['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// Handle form actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!validTeamToken()) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST['action'] ?? '';

    // ADD TEAM
    if ($action == "add") {

        $team_name = trim($_POST['team_name']);
        $contact_person = trim($_POST['contact_person']);
        $phone = trim($_POST['phone']);

        if ($team_name == "") {
            $message = "Team name is required.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO teams (team_name, contact_person, phone)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $team_name, $contact_person, $phone);

            if ($stmt->execute()) {
                header("Location: teams.php?success=added");
                exit();
            } else {
                $message = "Failed to add team.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // UPDATE TEAM
    if ($action == "update") {

        $team_id = (int)$_POST['team_id'];
        $team_name = trim($_POST['team_name']);
        $contact_person = trim($_POST['contact_person']);
        $phone = trim($_POST['phone']);

        if ($team_id <= 0 || $team_name == "") {
            $message = "Please provide a valid team name.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare(
                "UPDATE teams
                 SET team_name = ?, contact_person = ?, phone = ?
                 WHERE team_id = ?"
            );

            $stmt->bind_param(
                "sssi",
                $team_name,
                $contact_person,
                $phone,
                $team_id
            );

            if ($stmt->execute()) {
                header("Location: teams.php?success=updated");
                exit();
            } else {
                $message = "Failed to update team.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // DELETE TEAM
    if ($action == "delete") {

        $team_id = (int)$_POST['team_id'];

        $stmt = $conn->prepare(
            "DELETE FROM teams WHERE team_id = ?"
        );

        $stmt->bind_param("i", $team_id);

        try {
            if ($stmt->execute()) {
                header("Location: teams.php?success=deleted");
                exit();
            }
        } catch (mysqli_sql_exception $e) {
            $message = "This team cannot be deleted because it is assigned to a collection schedule.";
            $message_type = "error";
        }

        if (empty($message)) {
            $message = "Failed to delete team.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// Success messages
if (isset($_GET['success'])) {
    if ($_GET['success'] == "added") {
        $message = "Collection team added successfully!";
    } elseif ($_GET['success'] == "updated") {
        $message = "Collection team updated successfully!";
    } elseif ($_GET['success'] == "deleted") {
        $message = "Collection team deleted successfully!";
    }
}

// Get team for editing
$edit_team = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM teams WHERE team_id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_team = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Fetch all teams
$result = $conn->query(
    "SELECT * FROM teams ORDER BY team_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Collection Teams - WCMS</title>

    <link rel="stylesheet" href="/waste_management/assets/css/style.css?v=5">
</head>

<body class="dashboard-body">

<div class="dashboard-container">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-main">

        <?php include '../includes/header.php'; ?>

        <section class="dashboard-section">

            <h2>
                <?php echo $edit_team ? "Edit Collection Team" : "Add Collection Team"; ?>
            </h2>

            <?php if (!empty($message)): ?>
                <p class="<?php echo $message_type; ?>-message">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="teams.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="action"
                       value="<?php echo $edit_team ? 'update' : 'add'; ?>">

                <?php if ($edit_team): ?>
                    <input type="hidden" name="team_id"
                           value="<?php echo $edit_team['team_id']; ?>">
                <?php endif; ?>

                <label>Team Name</label>
                <input type="text" name="team_name"
                       value="<?php echo htmlspecialchars($edit_team['team_name'] ?? ''); ?>"
                       placeholder="Enter team name" required>

                <label>Contact Person</label>
                <input type="text" name="contact_person"
                       value="<?php echo htmlspecialchars($edit_team['contact_person'] ?? ''); ?>"
                       placeholder="Enter contact person's name">

                <label>Phone Number</label>
                <input type="text" name="phone"
                       value="<?php echo htmlspecialchars($edit_team['phone'] ?? ''); ?>"
                       placeholder="Enter phone number">

                <button type="submit">
                    <?php echo $edit_team ? "Update Team" : "Add Team"; ?>
                </button>

                <?php if ($edit_team): ?>
                    <a href="teams.php" class="cancel-link">Cancel</a>
                <?php endif; ?>

            </form>

        </section>

        <section class="dashboard-section">

            <h2>Registered Collection Teams</h2>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Team Name</th>
                            <th>Contact Person</th>
                            <th>Phone Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($team = $result->fetch_assoc()): ?>

                            <tr>
                                <td><?php echo $team['team_id']; ?></td>

                                <td><?php echo htmlspecialchars($team['team_name']); ?></td>

                                <td><?php echo htmlspecialchars($team['contact_person'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($team['phone'] ?? ''); ?></td>

                                <td>
                                    <a class="edit-link"
                                       href="teams.php?edit=<?php echo $team['team_id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST" action="teams.php"
                                          class="delete-form"
                                          onsubmit="return confirm('Are you sure you want to delete this team?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="team_id"
                                               value="<?php echo $team['team_id']; ?>">

                                        <button type="submit" class="delete-button">
                                            Delete
                                        </button>

                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No collection teams registered yet.</td>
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
