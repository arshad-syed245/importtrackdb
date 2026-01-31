<?php
session_start();
include "db_conn.php";

$error = "";
$success = "";

if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (empty($_POST['username']) || empty($_POST['password'])) {
        $error = "Please fill in all fields";
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT username, password FROM users WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            $password_valid = false;
            if (password_verify($password, $row['password'])) {
                $password_valid = true;
            } elseif ($password === $row['password']) {
                $password_valid = true;
            }

            if ($password_valid) {
                $_SESSION['username'] = $row['username'];
                $_SESSION['user'] = $row['username'];
                header("Location: dashboard.php"); 
                exit();
            } else {
                $error = "Incorrect username or password";
            }
        } else {
            $error = "Incorrect username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ImportTrackDB</title>
    <link rel="stylesheet" href="style.css?v=10">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <div id="alertContainer"></div>

    <div class="auth-container">
        <div class="auth-header">
            <h1>Welcome Back!</h1>
            <p>Enter your credentials to access your account</p>
        </div>

        <?php if ($error): ?>
            <div class="custom-alert error show" style="position: static; transform: none; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="custom-alert success show" style="position: static; transform: none; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <div style="position: relative;">
                    <input type="text" id="username" name="username" placeholder="Enter username" required>
                    <i class="fas fa-user" style="position: absolute; right: 15px; top: 15px; color: #8d99ae;"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div style="position: relative;">
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                    <i class="fas fa-lock" style="position: absolute; right: 15px; top: 15px; color: #8d99ae;"></i>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>

        <div class="auth-footer">
            <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
        </div>
    </div>
</body>

</html>