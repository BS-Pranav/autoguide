<?php
session_start();
require_once "db.php";

// --- Handle Login/Signup ---
$login_error = '';
$signup_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        $username = trim($_POST['login_username'] ?? '');
        $password = $_POST['login_password'] ?? '';
        if (empty($username) || empty($password)) {
            $login_error = "Please fill in all login fields.";
        } else {
            $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($id, $user, $hash);
                $stmt->fetch();
                if (password_verify($password, $hash)) {
                    $_SESSION['userid'] = $id;
                    $_SESSION['username'] = $user;
                    header("Location: index.php");
                    exit;
                } else {
                    $login_error = "Invalid username or password.";
                }
            } else {
                $login_error = "Invalid username or password.";
            }
            $stmt->close();
        }
    }
    if ($_POST['action'] === 'signup') {
        $username = trim($_POST['signup_username'] ?? '');
        $password = $_POST['signup_password'] ?? '';
        $password_confirm = $_POST['signup_password_confirm'] ?? '';
        if (empty($username) || empty($password) || empty($password_confirm)) {
            $signup_error = "Please fill in all signup fields.";
        } elseif ($password !== $password_confirm) {
            $signup_error = "Passwords do not match.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $signup_error = "Username already taken.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt->close();
                $stmt2 = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
                $stmt2->bind_param("ss", $username, $password_hash);
                if ($stmt2->execute()) {
                    $_SESSION['username'] = $username;
                    header("Location: index.php");
                    exit;
                } else {
                    $signup_error = "Error creating user.";
                }
                $stmt2->close();
            }
            $stmt->close();
        }
    }
}

// --- Handle Sell Car Form Submission ---
$sell_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'sell') {
    $make = trim($_POST['carBrand'] ?? '');
    $model = trim($_POST['carModel'] ?? '');
    $year = intval($_POST['year'] ?? 0);
    $kmDriven = intval($_POST['kmDriven'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $fuelType = trim($_POST['fuelType'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $carType = trim($_POST['carType'] ?? '');
    $ownerNumber = trim($_POST['ownerNumber'] ?? '');
    if ($make && $model && $year && $kmDriven && $price && $location && $fuelType && $transmission && $carType && $ownerNumber) {
        $stmt = $conn->prepare("INSERT INTO second_hand_cars (make, model, year, km_driven, price, location, fuel_type, transmission, car_type, owner_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiissssss", $make, $model, $year, $kmDriven, $price, $location, $fuelType, $transmission, $carType, $ownerNumber);
        if ($stmt->execute()) {
            $sell_msg = "Car listed successfully!";
            echo "<script>window.onload = function(){alert('Car listed successfully!');}</script>";
        } else {
            $sell_msg = "Failed to list car.";
        }
        $stmt->close();
    } else {
        $sell_msg = "Please fill all fields.";
    }
    // Add similar logic for new car listing if needed
    if (isset($_POST['isNewCar']) && $_POST['isNewCar'] === '1') {
        $make = trim($_POST['carBrand'] ?? '');
        $model = trim($_POST['carModel'] ?? '');
        $year = intval($_POST['year'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $location = trim($_POST['location'] ?? '');
        $fuelType = trim($_POST['fuelType'] ?? '');
        $transmission = trim($_POST['transmission'] ?? '');
        $carType = trim($_POST['carType'] ?? '');
        if ($make && $model && $year && $price && $location && $fuelType && $transmission && $carType) {
            $stmt = $conn->prepare("INSERT INTO new_cars (make, model, year, price, location, fuel_type, transmission, car_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiissss", $make, $model, $year, $price, $location, $fuelType, $transmission, $carType);
            if ($stmt->execute()) {
                $sell_msg = "New car listed successfully!";
                echo "<script>window.onload = function(){alert('New car listed successfully!');}</script>";
            } else {
                $sell_msg = "Failed to list new car.";
            }
            $stmt->close();
        } else {
            $sell_msg = "Please fill all fields for new car.";
        }
    }
}

// --- Fetch Second Hand Cars ---
$second_hand_cars = [];
$res = $conn->query("SELECT * FROM second_hand_cars ORDER BY id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $second_hand_cars[] = $row;
    }
}

// --- Fetch New Cars ---
$new_cars = [];
$res2 = $conn->query("SELECT * FROM new_cars ORDER BY id DESC");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $new_cars[] = $row;
    }
}
$username = $_SESSION['username'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>AutoGuide - Buy, Sell & Spec Cars</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-image: url('car.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            /* Enable scrolling for the whole page */
            overflow-y: auto;
        }
        .navbar {
            background: #007bff;
            color: #fff;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .navbar .logo {
            font-size: 1.5em;
            font-weight: bold;
            letter-spacing: 2px;
        }
        .navbar nav a {
            color: #fff;
            text-decoration: none;
            margin: 0 12px;
            font-weight: 500;
            transition: text-decoration 0.2s;
        }
        .navbar nav a:hover {
            text-decoration: underline;
        }
        .container {
            background-color: rgba(255,255,255,0.97);
            max-width: 700px;
            margin: 40px auto 30px auto;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px;
            /* Add scroll if content overflows */
            max-height: 80vh;
            overflow-y: auto;
            /* Add extra bottom padding to avoid footer overlap */
            padding-bottom: 80px;
        }
        .hidden { display: none !important; }
        .button {
            background: #007bff;
            color: #fff;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1em;
            margin: 10px 0;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }
        .button:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }
        .back-button {
            background: #6c757d;
        }
        .back-button:hover {
            background: #5a6268;
        }
        h1, h2 {
            color: #223915;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }
        label {
            font-weight: 500;
            color: #333;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-top: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .car-listing {
            background: #f9f9f9;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .car-listing h3 {
            margin: 0 0 5px 0;
            color: #007bff;
        }
        .car-listing p {
            margin: 5px 0;
            color: #555;
        }
        .contact-btn {
            background-color: #28a745;
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
        }
        .contact-btn:hover {
            background-color: #218838;
        }
        .form-error {
            color: red;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .footer {
            background: #222;
            color: #fff;
            text-align: center;
            padding: 18px 0;
            position: fixed;
            width: 100%;
            bottom: 0;
            left: 0;
            z-index: 200;
            /* Add pointer-events: none to allow clicks through footer except for its children */
            pointer-events: none;
        }
        .footer * {
            pointer-events: auto;
        }
        .header-login {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .sign-in-btn {
            background-color: white;
            color: #4285F4;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
            user-select: none;
        }
        .sign-in-btn:hover {
            background-color: #f1f1f1;
        }
        .google-icon {
            width: 18px;
            height: 18px;
        }
        .form-link {
            cursor: pointer;
            color: #007bff;
            text-decoration: underline;
            user-select: none;
        }
        .form-link:hover {
            color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <span class="logo">AutoGuide</span>
        <nav>
            <a href="#" id="navHome">Home</a>
            <a href="#" id="navBuy">Buy</a>
            <a href="#" id="navSell">Sell</a>
            <a href="#" id="navSpec">Spec</a>
        </nav>
        <div class="header-login">
            <?php if ($username): ?>
                <span style="color:#fff; font-weight:bold;">Welcome, <?=htmlspecialchars($username)?></span>
                <a href="logout.php" style="color:#fff; text-decoration:none;">Logout</a>
            <?php else: ?>
                <button class="sign-in-btn" id="showLoginBtn">
                    <img src="google.jpg" alt="Google" class="google-icon" />
                    Sign In / Sign Up
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="container">
        <!-- Login Form -->
        <div id="loginForm" class="hidden">
            <h2>Login to AutoConnect</h2>
            <?php if(!empty($login_error)): ?>
            <div class="form-error"><?=htmlspecialchars($login_error)?></div>
            <?php endif; ?>
            <form method="POST" id="loginFormInner">
                <input type="hidden" name="action" value="login" />
                <input type="text" name="login_username" placeholder="Username" required autofocus />
                <input type="password" name="login_password" placeholder="Password" required />
                <button type="submit" class="button">Login</button>
            </form>
            <p>Don't have an account? <span class="form-link" id="toSignup">Sign up here</span></p>
            <button class="button back-button" id="loginBackBtn">Back</button>
        </div>
        <!-- Signup Form -->
        <div id="signupForm" class="hidden">
            <h2>Sign Up for AutoConnect</h2>
            <?php if(!empty($signup_error)): ?>
            <div class="form-error"><?=htmlspecialchars($signup_error)?></div>
            <?php endif; ?>
            <form method="POST" id="signupFormInner">
                <input type="hidden" name="action" value="signup" />
                <input type="text" name="signup_username" placeholder="Username" required autocomplete="username" autofocus />
                <input type="password" name="signup_password" placeholder="Password" required autocomplete="new-password" />
                <input type="password" name="signup_password_confirm" placeholder="Confirm Password" required autocomplete="new-password" />
                <button type="submit" class="button">Sign Up</button>
            </form>
            <p>Already have an account? <span class="form-link" id="toLogin">Login here</span></p>
            <button class="button back-button" id="signupBackBtn">Back</button>
        </div>
        <!-- Main Menu -->
        <div id="mainMenu">
            <h1>Welcome to AutoConnect</h1>
            <button class="button" id="buyBtn">Buy a Car</button>
            <button class="button" id="sellBtn">Sell a Car</button>
            <button class="button" id="specBtn">Spec a Car</button>
        </div>
        <!-- Buy Flow -->
        <div id="buyStep1" class="hidden">
            <h2>What type of car do you want?</h2>
            <button class="button" id="buyFirstHandBtn">First-hand (New)</button>
            <button class="button" id="buySecondHandBtn">Second-hand</button>
            <button class="button" id="buyBothBtn">Both</button>
            <button class="button back-button" id="buyBackBtn">Back</button>
        </div>
        <div id="buyStep2" class="hidden">
            <h2>Enter Your Preferences</h2>
            <form id="buyFilterForm">
                <div class="form-group">
                    <label>Budget (₹):</label>
                    <input type="number" name="minBudget" placeholder="Min" min="50000" step="10000" />
                    <input type="number" name="maxBudget" placeholder="Max" min="50000" step="10000" />
                </div>
                <div class="form-group">
                    <label>Car Type:</label>
                    <select name="carType">
                        <option value="">Any</option>
                        <option value="Hatchback">Hatchback</option>
                        <option value="Sedan">Sedan</option>
                        <option value="SUV">SUV</option>
                        <option value="MPV">MPV</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fuel Type:</label>
                    <select name="fuelType">
                        <option value="">Any</option>
                        <option value="Petrol">Petrol</option>
                        <option value="Diesel">Diesel</option>
                        <option value="Electric">Electric</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Transmission:</label>
                    <select name="transmission">
                        <option value="">Any</option>
                        <option value="Manual">Manual</option>
                        <option value="Automatic">Automatic</option>
                    </select>
                </div>
                <button type="submit" class="button">Show Results</button>
                <button type="button" class="button back-button" id="buyFilterBackBtn">Back</button>
            </form>
        </div>
        <div id="buyResults" class="hidden">
            <h2>Matching Cars</h2>
            <div id="buyResultsList"></div>
            <button class="button back-button" id="buyResultsBackBtn">Back</button>
        </div>
        <!-- New Car Results -->
        <div id="newCarResults" class="hidden">
            <h2>New Cars</h2>
            <div id="newCarResultsList"></div>
            <button class="button back-button" id="newCarResultsBackBtn">Back</button>
        </div>
        <!-- Second Hand Cars Results -->
        <div id="secondHandResults" class="hidden">
            <h2>Second-hand Cars</h2>
            <div id="secondHandResultsList"></div>
            <button class="button back-button" id="secondHandResultsBackBtn">Back</button>
        </div>
        <!-- Sell Flow -->
        <div id="sellFormDiv" class="hidden">
            <h2>Sell Your Car</h2>
            <?php if ($sell_msg): ?>
                <div class="form-error"><?= htmlspecialchars($sell_msg) ?></div>
            <?php endif; ?>
            <form method="POST" id="sellCarForm">
                <input type="hidden" name="action" value="sell" />
                <div class="form-group">
                    <label>Brand:</label>
                    <input type="text" name="carBrand" required />
                </div>
                <div class="form-group">
                    <label>Model:</label>
                    <input type="text" name="carModel" required />
                </div>
                <div class="form-group">
                    <label>Year:</label>
                    <input type="number" name="year" min="2000" max="2024" required />
                </div>
                <div class="form-group">
                    <label>Kilometers Driven:</label>
                    <input type="number" name="kmDriven" min="0" required />
                </div>
                <div class="form-group">
                    <label>Price (₹):</label>
                    <input type="number" name="price" min="10000" required />
                </div>
                <div class="form-group">
                    <label>Location:</label>
                    <input type="text" name="location" required />
                </div>
                <div class="form-group">
                    <label>Fuel Type:</label>
                    <select name="fuelType" required>
                        <option value="">Select</option>
                        <option value="Petrol">Petrol</option>
                        <option value="Diesel">Diesel</option>
                        <option value="Electric">Electric</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Transmission:</label>
                    <select name="transmission" required>
                        <option value="">Select</option>
                        <option value="Manual">Manual</option>
                        <option value="Automatic">Automatic</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Car Type:</label>
                    <select name="carType" required>
                        <option value="">Select</option>
                        <option value="Hatchback">Hatchback</option>
                        <option value="Sedan">Sedan</option>
                        <option value="SUV">SUV</option>
                        <option value="MPV">MPV</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Contact Number:</label>
                    <input type="tel" name="ownerNumber" required />
                </div>
                <button type="submit" class="button">List My Car</button>
                <button type="button" class="button back-button" id="sellBackBtn">Back</button>
            </form>
        </div>
        <!-- Spec Flow -->
        <div id="specDiv" class="hidden">
            <h2>Spec a Car</h2>
            <div id="specResultsList">
                <?php if (empty($second_hand_cars) && empty($new_cars)): ?>
                    <p>No cars available.</p>
                <?php else: ?>
                    <?php if (!empty($new_cars)): ?>
                        <h3>New Cars</h3>
                        <?php foreach ($new_cars as $car): ?>
                            <div class="car-listing">
                                <h3><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h3>
                                <p><strong>Year:</strong> <?= htmlspecialchars($car['year']) ?></p>
                                <p><strong>Fuel Type:</strong> <?= htmlspecialchars($car['fuel_type'] ?? 'N/A') ?></p>
                                <p><strong>Transmission:</strong> <?= htmlspecialchars($car['transmission'] ?? 'N/A') ?></p>
                                <p><strong>Car Type:</strong> <?= htmlspecialchars($car['car_type'] ?? 'N/A') ?></p>
                                <p><strong>Price:</strong> ₹<?= number_format($car['price'], 2) ?></p>
                                <p><strong>Location:</strong> <?= htmlspecialchars($car['location']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if (!empty($second_hand_cars)): ?>
                        <h3>Second-hand Cars</h3>
                        <?php foreach ($second_hand_cars as $car): ?>
                            <div class="car-listing">
                                <h3><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h3>
                                <p><strong>Year:</strong> <?= htmlspecialchars($car['year']) ?></p>
                                <p><strong>Kilometers Driven:</strong> <?= htmlspecialchars($car['km_driven']) ?> km</p>
                                <p><strong>Fuel Type:</strong> <?= htmlspecialchars($car['fuel_type'] ?? 'N/A') ?></p>
                                <p><strong>Transmission:</strong> <?= htmlspecialchars($car['transmission'] ?? 'N/A') ?></p>
                                <p><strong>Car Type:</strong> <?= htmlspecialchars($car['car_type'] ?? 'N/A') ?></p>
                                <p><strong>Price:</strong> ₹<?= number_format($car['price'], 2) ?></p>
                                <p><strong>Location:</strong> <?= htmlspecialchars($car['location']) ?></p>
                                <p><strong>Contact:</strong> <?= htmlspecialchars($car['owner_number']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <button class="button back-button" id="specBackBtn">Back</button>
        </div>
        <!-- Second Hand Cars List (for demo) -->
        <div id="secondHandList" class="hidden">
            <h2>Second-hand Cars</h2>
            <?php if (empty($second_hand_cars)): ?>
                <p>No second-hand cars available.</p>
            <?php else: ?>
                <?php foreach ($second_hand_cars as $car): ?>
                    <div class="car-listing">
                        <h3><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?></h3>
                        <p><strong>Year:</strong> <?= htmlspecialchars($car['year']) ?></p>
                        <p><strong>Kilometers Driven:</strong> <?= htmlspecialchars($car['km_driven']) ?> km</p>
                        <p><strong>Fuel Type:</strong> <?= htmlspecialchars($car['fuel_type'] ?? 'N/A') ?></p>
                        <p><strong>Transmission:</strong> <?= htmlspecialchars($car['transmission'] ?? 'N/A') ?></p>
                        <p><strong>Price:</strong> ₹<?= number_format($car['price'], 2) ?></p>
                        <p><strong>Location:</strong> <?= htmlspecialchars($car['location']) ?></p>
                        <p><strong>Contact:</strong> <?= htmlspecialchars($car['owner_number']) ?></p>
                        <button class="contact-btn" onclick="alert('Contact the seller for more details!')">Contact Seller</button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <button class="button back-button" id="secondHandBackBtn">Back</button>
        </div>
    </div>
    <div class="footer">
        <p>&copy; <?= date('Y') ?> AutoConnect. All rights reserved.</p>
        <p>
            <a href="#" style="color: white; text-decoration: underline;">Privacy Policy</a> |
            <a href="#" style="color: white; text-decoration: underline;">Terms of Service</a>
        </p>
    </div>
    <script>
        // Navigation logic
        const mainMenu = document.getElementById('mainMenu');
        const buyBtn = document.getElementById('buyBtn');
        const sellBtn = document.getElementById('sellBtn');
        const specBtn = document.getElementById('specBtn');
        const buyStep1 = document.getElementById('buyStep1');
        const buyStep2 = document.getElementById('buyStep2');
        const buyResults = document.getElementById('buyResults');
        const buyResultsList = document.getElementById('buyResultsList');
        const sellFormDiv = document.getElementById('sellFormDiv');
        const specDiv = document.getElementById('specDiv');
        const secondHandList = document.getElementById('secondHandList');
        // Navbar
        document.getElementById('navHome').onclick = () => showScreen(mainMenu);
        document.getElementById('navBuy').onclick = () => showScreen(buyStep1);
        document.getElementById('navSell').onclick = () => showScreen(sellFormDiv);
        document.getElementById('navSpec').onclick = () => showScreen(specDiv);

        buyBtn.onclick = () => showScreen(buyStep1);
        sellBtn.onclick = () => showScreen(sellFormDiv);
        specBtn.onclick = () => showScreen(specDiv);

        document.getElementById('buyBackBtn').onclick = () => showScreen(mainMenu);
        document.getElementById('buyFilterBackBtn').onclick = () => showScreen(buyStep1);
        document.getElementById('buyResultsBackBtn').onclick = () => showScreen(buyStep2);
        document.getElementById('sellBackBtn').onclick = () => showScreen(mainMenu);
        document.getElementById('specBackBtn').onclick = () => showScreen(mainMenu);
        document.getElementById('secondHandBackBtn').onclick = () => showScreen(mainMenu);

        // Buy flow
        let buyType = "both";
        document.getElementById('buyFirstHandBtn').onclick = () => { buyType = "first"; showScreen(buyStep2); };
        document.getElementById('buySecondHandBtn').onclick = () => { buyType = "second"; showScreen(buyStep2); };
        document.getElementById('buyBothBtn').onclick = () => { buyType = "both"; showScreen(buyStep2); };

        // Show second hand cars list (for demo)
        // document.getElementById('navBuy').onclick = () => showScreen(secondHandList);

        function showScreen(screen) {
            // Hide all main screens and all result screens
            [
                mainMenu, buyStep1, buyStep2, buyResults, sellFormDiv, specDiv, secondHandList, loginForm, signupForm,
                document.getElementById('newCarResults'),
                document.getElementById('secondHandResults')
            ].forEach(s => s && s.classList.add('hidden'));
            screen.classList.remove('hidden');
        }

        // Buy filter logic (separate new and second hand cars)
        document.getElementById('buyFilterForm').onsubmit = function(e) {
            e.preventDefault();
            // Hide all results before showing new ones
            document.getElementById('buyResults').classList.add('hidden');
            document.getElementById('newCarResults').classList.add('hidden');
            document.getElementById('secondHandResults').classList.add('hidden');
            const minBudget = parseInt(this.minBudget.value) || 0;
            const maxBudget = parseInt(this.maxBudget.value) || 99999999;
            const carType = this.carType.value;
            const fuelType = this.fuelType.value;
            const transmission = this.transmission.value;

            let secondHandCars = <?= json_encode($second_hand_cars); ?>;
            let newCars = <?= json_encode($new_cars); ?>;

            // Filter logic
            let filterFn = function(car) {
                if (minBudget && Number(car.price) < minBudget) return false;
                if (maxBudget && Number(car.price) > maxBudget) return false;
                if (carType && carType !== "" && (car.car_type ? car.car_type.toLowerCase() : "") !== carType.toLowerCase()) return false;
                if (fuelType && fuelType !== "" && (car.fuel_type ? car.fuel_type.toLowerCase() : "") !== fuelType.toLowerCase()) return false;
                if (transmission && transmission !== "" && (car.transmission ? car.transmission.toLowerCase() : "") !== transmission.toLowerCase()) return false;
                return true;
            };

            let filteredSecondHand = secondHandCars.filter(filterFn);
            let filteredNew = newCars.filter(filterFn);

            // Show results based on buyType
            if (buyType === "second") {
                showSecondHandResults(filteredSecondHand);
            } else if (buyType === "first") {
                showNewCarResults(filteredNew);
            } else {
                showBothResults(filteredNew, filteredSecondHand);
            }
        };

        function showSecondHandResults(cars) {
            document.getElementById('secondHandResultsList').innerHTML = cars.length ? cars.map(car => `
                <div class="car-listing">
                    <h3>${car.make} ${car.model}</h3>
                    <p><strong>Year:</strong> ${car.year}</p>
                    <p><strong>Kilometers Driven:</strong> ${car.km_driven} km</p>
                    <p><strong>Fuel Type:</strong> ${car.fuel_type || 'N/A'}</p>
                    <p><strong>Transmission:</strong> ${car.transmission || 'N/A'}</p>
                    <p><strong>Car Type:</strong> ${car.car_type || 'N/A'}</p>
                    <p><strong>Price:</strong> ₹${Number(car.price).toLocaleString()}</p>
                    <p><strong>Location:</strong> ${car.location}</p>
                    <p><strong>Contact:</strong> ${car.owner_number}</p>
                    <button class="contact-btn" onclick="alertAndGoHome('Contact the seller for more details!')">Contact Seller</button>
                </div>
            `).join('') : '<p>No second-hand cars found matching your criteria.</p>';
            showScreen(document.getElementById('secondHandResults'));
        }

        function showNewCarResults(cars) {
            document.getElementById('newCarResultsList').innerHTML = cars.length ? cars.map(car => `
                <div class="car-listing">
                    <h3>${car.make} ${car.model}</h3>
                    <p><strong>Year:</strong> ${car.year}</p>
                    <p><strong>Fuel Type:</strong> ${car.fuel_type || 'N/A'}</p>
                    <p><strong>Transmission:</strong> ${car.transmission || 'N/A'}</p>
                    <p><strong>Car Type:</strong> ${car.car_type || 'N/A'}</p>
                    <p><strong>Price:</strong> ₹${Number(car.price).toLocaleString()}</p>
                    <p><strong>Location:</strong> ${car.location}</p>
                    <button class="contact-btn" onclick="alertAndGoHome('Contact the dealer for more details!')">Contact Dealer</button>
                </div>
            `).join('') : '<p>No new cars found matching your criteria.</p>';
            showScreen(document.getElementById('newCarResults'));
        }

        function showBothResults(newCars, secondHandCars) {
            let html = '';
            if (newCars.length) {
                html += `<h3>New Cars</h3>` + newCars.map(car => `
                    <div class="car-listing">
                        <h3>${car.make} ${car.model}</h3>
                        <p><strong>Year:</strong> ${car.year}</p>
                        <p><strong>Fuel Type:</strong> ${car.fuel_type || 'N/A'}</p>
                        <p><strong>Transmission:</strong> ${car.transmission || 'N/A'}</p>
                        <p><strong>Car Type:</strong> ${car.car_type || 'N/A'}</p>
                        <p><strong>Price:</strong> ₹${Number(car.price).toLocaleString()}</p>
                        <p><strong>Location:</strong> ${car.location}</p>
                        <button class="contact-btn" onclick="alertAndGoHome('Contact the dealer for more details!')">Contact Dealer</button>
                    </div>
                `).join('');
            }
            if (secondHandCars.length) {
                html += `<h3>Second-hand Cars</h3>` + secondHandCars.map(car => `
                    <div class="car-listing">
                        <h3>${car.make} ${car.model}</h3>
                        <p><strong>Year:</strong> ${car.year}</p>
                        <p><strong>Kilometers Driven:</strong> ${car.km_driven} km</p>
                        <p><strong>Fuel Type:</strong> ${car.fuel_type || 'N/A'}</p>
                        <p><strong>Transmission:</strong> ${car.transmission || 'N/A'}</p>
                        <p><strong>Car Type:</strong> ${car.car_type || 'N/A'}</p>
                        <p><strong>Price:</strong> ₹${Number(car.price).toLocaleString()}</p>
                        <p><strong>Location:</strong> ${car.location}</p>
                        <p><strong>Contact:</strong> ${car.owner_number}</p>
                        <button class="contact-btn" onclick="alertAndGoHome('Contact the seller for more details!')">Contact Seller</button>
                    </div>
                `).join('');
            }
            if (!newCars.length && !secondHandCars.length) {
                html = '<p>No cars found matching your criteria.</p>';
            }
            document.getElementById('buyResultsList').innerHTML = html;
            showScreen(document.getElementById('buyResults'));
        }

        // Add this function to handle alert and go home to buy section
        function alertAndGoHome(msg) {
            alert(msg);
            showScreen(buyStep1);
        }

        // Back buttons for new/second hand results
        document.getElementById('newCarResultsBackBtn').onclick = () => showScreen(buyStep2);
        document.getElementById('secondHandResultsBackBtn').onclick = () => showScreen(buyStep2);

        // Sell form: reload on submit to show message
        document.getElementById('sellCarForm').onsubmit = function() {
            setTimeout(() => location.reload(), 500);
        };

        // Login/Signup navigation
        const showLoginBtn = document.getElementById('showLoginBtn');
        const loginForm = document.getElementById('loginForm');
        const signupForm = document.getElementById('signupForm');
        const toSignup = document.getElementById('toSignup');
        const toLogin = document.getElementById('toLogin');
        const loginBackBtn = document.getElementById('loginBackBtn');
        const signupBackBtn = document.getElementById('signupBackBtn');

        showLoginBtn?.addEventListener('click', () => showScreen(loginForm));
        toSignup?.addEventListener('click', () => showScreen(signupForm));
        toLogin?.addEventListener('click', () => showScreen(loginForm));
        loginBackBtn?.addEventListener('click', () => showScreen(mainMenu));
        signupBackBtn?.addEventListener('click', () => showScreen(mainMenu));
    </script>
</body>
</html>