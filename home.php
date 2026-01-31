<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Menu - ImportTrackDB</title>
    <style>
        body {
            font-family: sans-serif;
            margin: 0;
            background: linear-gradient(135deg, #0061ff 0%, #60efff 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 400px;
            text-align: center;
        }

        h2 {
            color: #28a745;
            margin-bottom: 5px;
        }

        p {
            color: #555;
            margin-bottom: 30px;
        }

        .menu-btn {
            display: block;
            width: 100%;
            padding: 12px 0;
            margin-bottom: 10px;
            background: #f0f0f0;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
            border: 1px solid #ddd;
            transition: 0.3s;
        }

        .menu-btn:hover {
            background: #e0e0e0;
        }

        .logout-btn {
            display: block;
            width: 100%;
            padding: 12px 0;
            margin-top: 20px;
            background: #ff4d4d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .logout-btn:hover {
            background: #cc0000;
        }
    </style>
</head>

<body>

    <div class="card">
        <h2>✅ Login Successful!</h2>
        <p>Welcome, <strong><?php echo $_SESSION['username']; ?></strong></p>

        <a href="#" class="menu-btn">📦 Inventory System</a>
        <a href="#" class="menu-btn">💰 Expense Tracker</a>
        <a href="#" class="menu-btn">📊 Transaction Reports</a>

        <a href="logout.php" class="logout-btn">LOGOUT</a>
    </div>

</body>

</html>