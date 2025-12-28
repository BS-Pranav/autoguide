<?php
session_start();
require_once "db.php"; // Make sure db.php creates $conn with your MySQL connection

header('Content-Type: application/json'); // Return JSON response

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to list a car.']);
    exit;
}

// Validate required POST fields
$required_fields = ['carBrand', 'carModel', 'year', 'kmDriven', 'price', 'location', 'ownerNumber'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

// Sanitize and assign variables
$make = trim($_POST['carBrand']);
$model = trim($_POST['carModel']);
$year = (int) $_POST['year'];
$km_driven = (int) $_POST['kmDriven'];
$price = (float) $_POST['price'];
$location = trim($_POST['location']);
$owner_number = trim($_POST['ownerNumber']);
$user_id = $_SESSION['userid'];

// Prepare insert statement
$stmt = $conn->prepare("INSERT INTO second_hand_cars (make, model, year, km_driven, price, location, owner_number, type, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, 'Used', ?)");

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ssiidssi", $make, $model, $year, $km_driven, $price, $location, $owner_number, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Car details submitted successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
