<?php
session_start();
require_once "db.php"; // Include your database connection
// Initialize an empty array for filtered cars
$filtered_cars = [];
// Check if the filter form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get filter values from the query parameters
    $minBudget = isset($_GET['minBudget']) ? intval($_GET['minBudget']) : 0;
    $maxBudget = isset($_GET['maxBudget']) ? intval($_GET['maxBudget']) : PHP_INT_MAX;
    $carBodyType = isset($_GET['carType']) ? $_GET['carType'] : ''; // carType now means body type
    $fuelType = isset($_GET['fuelType']) ? $_GET['fuelType'] : '';
    // Build the SQL query based on filters
    $query = "SELECT * FROM second_hand_cars WHERE price BETWEEN ? AND ?";
    $params = [$minBudget, $maxBudget];
    $types = "ii";
    // Add condition for car body type if set
    if (!empty($carBodyType)) {
        $query .= " AND body_type = ?";
        $params[] = $carBodyType;
        $types .= "s";
    }
    // Add condition for fuel type if set
    if (!empty($fuelType)) {
        $query .= " AND fuel_type = ?";
        $params[] = $fuelType;
        $types .= "s";
    }
    // Prepare and execute the query
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    // Fetch the filtered cars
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
    <title>Filtered Cars</title>
    <!-- Include your CSS files here -->
    <style>
body {
  font-family: Arial, sans-serif;
  background: #f4f4f4;
  margin: 0;
  padding: 20px;
}
.container {
  max-width: 900px;
  margin: auto;
  background: white;
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
h1 {
  color: #007bff;
  border-bottom: 2px solid #007bff;
  padding-bottom: 10px;
}
.section-title {
  color: #333;
  margin-top: 30px;
  padding-bottom: 5px;
  border-bottom: 1px solid #ddd;
}
.new-badge {
  background-color: #007bff;
  color: white;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 0.8em;
  margin-left: 10px;
}
.used-badge {
  background-color: #6c757d;
  color: white;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 0.8em;
  margin-left: 10px;
}
.car-listing {
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 15px;
  background: #fff;
  box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
.car-listing h3 {
  margin: 0 0 10px 0;
  color: #007bff;
}
.car-listing p {
  margin: 5px 0;
  color: #333;
}
.car-price {
  font-weight: bold;
  color: #28a745;
  font-size: 1.2em;
}
.contact-btn {
  background-color: #28a745;
  border: none;
  color: white;
  padding: 8px 15px;
  border-radius: 4px;
  cursor: pointer;
  margin-top: 10px;
  transition: background-color 0.3s;
}
.contact-btn:hover {
  background-color: #218838;
}
.back-link {
  display: inline-block;
  margin-top: 20px;
  text-decoration: none;
  color: #007bff;
  font-weight: bold;
  padding: 8px 15px;
  border: 1px solid #007bff;
  border-radius: 4px;
  transition: all 0.3s;
}
.back-link:hover {
  background-color: #007bff;
  color: white;
  text-decoration: none;
}
.no-results {
  color: #6c757d;
  font-style: italic;
  padding: 15px;
  background: #f8f9fa;
  border-radius: 4px;
}
</style>
</head>
<body>
    <h1>Filtered Cars</h1>
    <div class="car-list">
        <?php if (empty($filtered_cars)): ?>
            <p>No cars found matching your criteria.</p>
        <?php else: ?>
            <?php foreach ($filtered_cars as $car): ?>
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
        <?php endif; ?>
    </div>
</body>
</html>