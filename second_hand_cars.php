<?php
session_start();
require_once "db.php"; // Include your database connection

// Fetch second-hand cars from the database
$result = $conn->query("SELECT * FROM second_hand_cars WHERE type = 'Used'"); // Adjust the table name and condition as needed
$second_hand_cars = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $second_hand_cars[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Second-Hand Cars</title>
    <!-- Include your CSS files here -->
</head>
<body>
    <h1>Second-Hand Cars</h1>
    <div class="car-list">
        <?php foreach ($second_hand_cars as $car): ?>
            <div class="car-item">
                <h2><?php echo htmlspecialchars($car['model']); ?></h2>
                <p>Brand: <?php echo htmlspecialchars($car['make']); ?></p>
                <p>Price: ₹<?php echo htmlspecialchars($car['price']); ?></p>
                <p>Year: <?php echo htmlspecialchars($car['year']); ?></p>
                <p>Kilometers Driven: <?php echo htmlspecialchars($car['km_driven']); ?></p>
                <p>Location: <?php echo htmlspecialchars($car['location']); ?></p>
                <p>Contact Number: <?php echo htmlspecialchars($car['owner_number']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
            