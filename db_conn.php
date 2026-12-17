
<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "waste_management_db";

// Create database connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

?>
