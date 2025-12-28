<?php
// db.php
$servername = "localhost";
$username = "root";  // Set your DB username
$password = "Pranav@123";      // Set your DB password
$dbname = "autoguide";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
