<?php
header('Content-Type: application/json');
require_once "db.php";

// Fetch second hand cars from DB
$sql = "SELECT id, make, model, year, type, transmission, price, image_url FROM second_hand_cars";
$result = $conn->query($sql);

$cars = [];

while($row = $result->fetch_assoc()) {
    $cars[] = [
        'id' => $row['id'],
        'make' => $row['make'],
        'model' => $row['model'],
        'year' => $row['year'],
        'type' => $row['type'],
        'fuel type' => $row['fuel_type'],
        'price' => (int)$row['price'],
        'image' => $row['image_url'] ? $row['image_url'] : 'images/car1.jpg',
    ];
}

echo json_encode($cars);
?>
