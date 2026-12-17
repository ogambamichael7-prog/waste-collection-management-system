
<?php
session_start();

include 'config/db_conn.php';

// Only Main Admin can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] !== 'Main Admin') {
    header("Location: pages/dashboard.php");
    exit();
}

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($full_name) || empty($email) ||
        empty($password) || empty($confirm_password)) {

        $message = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";

    } else {

        // Check whether email already exists
        $stmt = $conn->prepare(
            "SELECT admin_id FROM admins WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered.";

        } else {

            // Securely hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Register Staff Admin
            $stmt = $conn->prepare(
                "INSERT INTO admins
                (full_name, email, password, role)
                VALUES (?, ?, ?, 'Staff Admin')"
            );

            $stmt->bind_param(
                "sss",
                $full_name,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {

                $message = "Staff Admin registered successfully!";
                $success = true;

            } else {

                $message = "Registration failed. Please try again.";
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>WCMS | Register Staff Admin</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="login-container">

    <div class="login-box">

        <h1>WCMS</h1>

        <h2>Register Staff Admin</h2>

        <p>Create a new staff administrator account.</p>

        <?php if (!empty($message)) : ?>

            <div class="<?php echo $success ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <label>Full Name</label>

            <input
                type="text"
                name="full_name"
                placeholder="Enter full name"
                required
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter email address"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Create password"
                minlength="8"
                required
            >

            <label>Confirm Password</label>

            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm password"
                minlength="8"
                required
            >

            <button type="submit">
                Register Staff Admin
            </button>

        </form>

        <p class="login-footer">
            <a href="pages/dashboard.php">Back to Dashboard</a>
        </p>

    </div>

</div>

</body>
</html>
