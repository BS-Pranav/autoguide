<?php
session_start();
require_once "db.php"; // Database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if(empty($username) || empty($password) || empty($password_confirm)) {
        $error = "Please fill in all fields.";
    } elseif($password !== $password_confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if($stmt->num_rows > 0) {
            $error = "Username already taken.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt->close();

            $stmt2 = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
            $stmt2->bind_param("ss", $username, $password_hash);
            if($stmt2->execute()) {
                $_SESSION['username'] = $username;
                header("Location: index.php"); // Redirect to index.php
                exit;
            } else {
                $error = "Error creating user.";
            }
            $stmt2->close();
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>AUTOGUIDE - Sign Up</title>
    <link rel="stylesheet" href="css/styles.css" />
</head>
<body>
    <div class="container">
        <h2>Sign Up for AutoConnect</h2>
        <?php if(!empty($error)) echo '<p class="error-msg">'.htmlspecialchars($error).'</p>'; ?>
        <form method="POST" action="signup.php">
            <input type="text" name="username" placeholder="Username" required autofocus />
            <input type="password" name="password" placeholder="Password" required />
            <input type="password" name="password_confirm" placeholder="Confirm Password" required />
            <button type="submit">Sign Up</button>
        </form>
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>
</html>