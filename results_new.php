<?php
session_start();
require_once "db.php";
// Initialize an empty array for filtered cars
$filtered_cars = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $minBudget = isset($_GET['minBudget']) ? intval($_GET['minBudget']) : 0;
    $maxBudget = isset($_GET['maxBudget']) ? intval($_GET['maxBudget']) : PHP_INT_MAX;
    $carBodyType = isset($_GET['carType']) ? $_GET['carType'] : ''; // carType now means body type
    $fuelType = isset($_GET['fuelType']) ? $_GET['fuelType'] : '';
    $query = "SELECT * FROM second_hand_cars WHERE price BETWEEN ? AND ? AND type = 'New'";
    $params = [$minBudget, $maxBudget];
    $types = "ii";
    if (!empty($carBodyType)) {
        $query .= " AND body_type = ?";
        $params[] = $carBodyType;
        $types .= "s";
    }
    if (!empty($fuelType)) {
        $query .= " AND fuel_type = ?";
        $params[] = $fuelType;
        $types .= "s";
    }
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $filtered_cars[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Cars</title>
    <!-- ...existing CSS... -->
</head>
<body>
    <h1>New Cars</h1>
    <div class="car-list">
        <?php if (empty($filtered_cars)): ?>
            <p>No new cars found matching your criteria.</p>
        <?php else: ?>
            <?php foreach ($filtered_cars as $car): ?>
                <div class="car-item">
                    <h2><?php echo htmlspecialchars($car['model']); ?></h2>
                    <p>Brand: <?php echo htmlspecialchars($car['make']); ?></p>
                    <p>Price: ₹<?php echo htmlspecialchars($car['price']); ?></p>
                    <p>Year: <?php echo htmlspecialchars($car['year']); ?></p>
                    <p>Kilometers Driven: <?php echo htmlspecialchars($car['km_driven']); ?></p>
                    <p>Location: <?php echo htmlspecialchars($car['location']); ?></p>
                    <p>Fuel Type: <?php echo htmlspecialchars($car['fuel_type']); ?></p>
                    <p>Contact Number: <?php echo htmlspecialchars($car['owner_number']); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
