<?php
session_start();
require_once "db.php"; // Include your database connection

// Fetch first-hand cars from the database
$result = $conn->query("SELECT * FROM cars WHERE type = 'New'"); // Adjust the table name and condition as needed
$first_hand_cars = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $first_hand_cars[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First-Hand Cars</title>
    <!-- Include your CSS files here -->
</head>
<body>
    <h1>First-Hand Cars</h1>
    <div class="car-list">
        <?php foreach ($first_hand_cars as $car): ?>
            <div class="car-item">
                <h2><?php echo htmlspecialchars($car['model']); ?></h2>
                <p>Brand: <?php echo htmlspecialchars($car['make']); ?></p>
                <p>Price: ₹<?php echo htmlspecialchars($car['price']); ?></p>
                <p>Year: <?php echo htmlspecialchars($car['year']); ?></p>
                <p>Location: <?php echo htmlspecialchars($car['location']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
