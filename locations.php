
<?php
session_start();
include '../config/db_conn.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check submitted form token
function validToken() {
    return isset($_POST['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// ADD LOCATION
if (isset($_POST['add_location'])) {

    if (!validToken()) {
        die("Invalid request. Please refresh the page.");
    }

    $name = trim($_POST['location_name']);
    $area = trim($_POST['area']);
    $description = trim($_POST['description']);

    if ($name === "" || $area === "") {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO locations (location_name, area, description)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("sss", $name, $area, $description);

        if ($stmt->execute()) {
            header("Location: locations.php?status=added");
            exit();
        } else {
            $message = "Unable to add location.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// UPDATE LOCATION
if (isset($_POST['update_location'])) {

    if (!validToken()) {
        die("Invalid request. Please refresh the page.");
    }

    $id = (int) $_POST['location_id'];
    $name = trim($_POST['location_name']);
    $area = trim($_POST['area']);
    $description = trim($_POST['description']);

    if ($id <= 0 || $name === "" || $area === "") {
        $message = "Please provide valid location details.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare(
            "UPDATE locations
             SET location_name = ?, area = ?, description = ?
             WHERE location_id = ?"
        );

        $stmt->bind_param("sssi", $name, $area, $description, $id);

        if ($stmt->execute()) {
            header("Location: locations.php?status=updated");
            exit();
        } else {
            $message = "Unable to update location.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// DELETE LOCATION
if (isset($_POST['delete_location'])) {

    if (!validToken()) {
        die("Invalid request. Please refresh the page.");
    }

    $id = (int) $_POST['location_id'];

    $stmt = $conn->prepare(
        "DELETE FROM locations WHERE location_id = ?"
    );

    $stmt->bind_param("i", $id);

    try {
        if ($stmt->execute()) {
            header("Location: locations.php?status=deleted");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        $message = "This location cannot be deleted because it has collection schedules attached to it.";
        $message_type = "error";
    }

    $stmt->close();
}

// SUCCESS MESSAGES
if (isset($_GET['status'])) {
    $messages = [
        'added' => 'Location added successfully!',
        'updated' => 'Location updated successfully!',
        'deleted' => 'Location deleted successfully!'
    ];

    if (isset($messages[$_GET['status']])) {
        $message = $messages[$_GET['status']];
        $message_type = "success";
    }
}

// GET LOCATION FOR EDITING
$edit_location = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM locations WHERE location_id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();
    $edit_location = $result->fetch_assoc();

    $stmt->close();
}

// GET ALL LOCATIONS
$locations = $conn->query(
    "SELECT * FROM locations ORDER BY location_id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>WCMS | Locations</title>

    <link rel="stylesheet"
          href="/waste_management/assets/css/style.css?v=5">
</head>

<body class="dashboard-body">

<div class="dashboard-container">

    <aside class="sidebar">

        <h2 class="logo">WCMS</h2>

        <p class="sidebar-label">MAIN MENU</p>

        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="locations.php" class="active">Locations</a>
            <a href="schedules.php">Collection Schedules</a>
            <a href="teams.php">Collection Teams</a>
            <a href="records.php">Collection Records</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout-link">Logout</a>
        </div>

    </aside>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h1>Location Management</h1>
                <p>Manage waste collection locations.</p>
            </div>

            <div class="admin-info">
                <strong>
                    <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </strong>

                <span>
                    <?php echo htmlspecialchars($_SESSION['role']); ?>
                </span>
            </div>

        </header>

        <!-- LOCATION FORM -->
        <section class="dashboard-section">

            <h2>
                <?php echo $edit_location ? "Edit Location" : "Add New Location"; ?>
            </h2>

            <?php if ($message !== ""): ?>
                <p class="<?php echo $message_type === 'error' ? 'error-message' : 'success-message'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="locations.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <?php if ($edit_location): ?>
                    <input type="hidden" name="location_id"
                           value="<?php echo $edit_location['location_id']; ?>">
                <?php endif; ?>

                <label>Location Name *</label>

                <input
                    type="text"
                    name="location_name"
                    placeholder="e.g. Main Campus"
                    value="<?php echo htmlspecialchars($edit_location['location_name'] ?? ''); ?>"
                    required
                >

                <label>Area *</label>

                <input
                    type="text"
                    name="area"
                    placeholder="e.g. Nairobi"
                    value="<?php echo htmlspecialchars($edit_location['area'] ?? ''); ?>"
                    required
                >

                <label>Description</label>

                <textarea
                    name="description"
                    rows="4"
                    placeholder="Enter location details..."
                ><?php echo htmlspecialchars($edit_location['description'] ?? ''); ?></textarea>

                <?php if ($edit_location): ?>

                    <button type="submit" name="update_location">
                        Update Location
                    </button>

                    <a href="locations.php" class="cancel-link">
                        Cancel
                    </a>

                <?php else: ?>

                    <button type="submit" name="add_location">
                        Add Location
                    </button>

                <?php endif; ?>

            </form>

        </section>

        <!-- REGISTERED LOCATIONS -->
        <section class="dashboard-section">

            <h2>Registered Locations</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Location Name</th>
                            <th>Area</th>
                            <th>Description</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($locations && $locations->num_rows > 0): ?>

                            <?php while ($row = $locations->fetch_assoc()): ?>

                                <tr>

                                    <td><?php echo $row['location_id']; ?></td>

                                    <td><?php echo htmlspecialchars($row['location_name']); ?></td>

                                    <td><?php echo htmlspecialchars($row['area']); ?></td>

                                    <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>

                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>

                                    <td>

                                        <a class="edit-link"
                                           href="locations.php?edit=<?php echo $row['location_id']; ?>">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="locations.php"
                                              class="delete-form"
                                              onsubmit="return confirm('Are you sure you want to delete this location?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                            <input type="hidden" name="location_id"
                                                   value="<?php echo $row['location_id']; ?>">

                                            <button type="submit"
                                                    name="delete_location"
                                                    class="delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6">No locations registered yet.</td>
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
