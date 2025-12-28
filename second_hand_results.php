<?php
session_start();
require_once "db.php"; // Include your database connection

// Initialize an empty array for filtered second-hand cars
$filtered_second_hand_cars = [];

// Check if the filter form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get filter values from the query parameters
    $minBudget = isset($_GET['minBudget']) ? intval($_GET['minBudget']) : 0;
    $maxBudget = isset($_GET['maxBudget']) ? intval($_GET['maxBudget']) : PHP_INT_MAX;
    $fuelType = isset($_GET['fuelType']) ? $_GET['fuelType'] : '';

    // Build the SQL query based on filters
    $query = "SELECT * FROM second_hand_cars WHERE price BETWEEN ? AND ? AND type = 'Used'";
    $params = [$minBudget, $maxBudget];

    if (!empty($fuelType)) {
        $query .= " AND fuel_type = ?"; // Assuming you have a fuel_type column
        $params[] = $fuelType;
    }

    // Prepare and execute the query
    $stmt = $conn->prepare($query);
    if (!empty($fuelType)) {
        $stmt->bind_param("iis", ...$params);
    } else {
        $stmt->bind_param("ii", ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch the filtered second-hand cars
    while ($row = $result->fetch_assoc()) {
        $filtered_second_hand_cars[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Second-Hand Cars Results</title>
    <!-- Include your CSS files here -->
</head>
<body>
    <h1>Second-Hand Cars Results</h1>
    <div class="car-list">
        <?php if (empty($filtered_second_hand_cars)): ?>
            <p>No second-hand cars found matching your criteria.</p>
        <?php else: ?>
            <?php foreach ($filtered_second_hand_cars as $car): ?>
                <div class="car-item">
                    <h2><?php echo htmlspecialchars($car['model']); ?></h2>
                    <p>Brand: <?php echo htmlspecialchars($car['make']); ?></p>
                    <p>Price: ₹<?php echo htmlspecialchars($car['price']); ?></p>
                    <p>Year: <?php echo htmlspecialchars($car['year']); ?></p>
                    <p>Location: <?php echo htmlspecialchars($car['location']); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
