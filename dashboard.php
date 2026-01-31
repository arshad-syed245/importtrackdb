<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ImportTrackDB</title>
    <link rel="stylesheet" href="style.css?v=10">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard-container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .dashboard-header {
            background: var(--panel-bg);
            padding: 20px 40px;
            border-radius: 20px;
            border: var(--panel-border);
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .user-info h2 {
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .user-info p {
            color: var(--text-light);
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
        }

        .feature-card {
            background: #fff;
            padding: 30px;
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-decoration: none;
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border: 1px solid #eee;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(67, 97, 238, 0.2);
            border-color: var(--primary-color);
        }

        .icon-wrapper {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 28px;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.4);
        }

        .feature-card h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .feature-card p {
            font-size: 13px;
            color: var(--text-light);
        }

        .logout-btn-nav {
            background: var(--danger-color);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s;
            box-shadow: 0 4px 15px rgba(247, 37, 133, 0.3);
        }

        .logout-btn-nav:hover {
            background: #d00060;
        }
    </style>
</head>

<body>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="user-info">
                <h2>Hello,
                    <?php echo htmlspecialchars($_SESSION['user']); ?>! 👋
                </h2>
                <p>Welcome to your ImportTrackDB Dashboard</p>
            </div>
            <a href="logout.php" class="logout-btn-nav">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <div class="grid-container">
            <a href="manage_data.php" class="feature-card">
                <div class="icon-wrapper" style="background: linear-gradient(135deg, #f72585, #b5179e);">
                    <i class="fas fa-database"></i>
                </div>
                <h3>Operations Center</h3>
                <p>Manage Products, Parties, Dues Collection, and Daily Expenses.</p>
            </a>

            <a href="inventory.php" class="feature-card">
                <div class="icon-wrapper">
                    <i class="fas fa-boxes"></i>
                </div>
                <h3>Live Inventory</h3>
                <p>Monitor real-time stock levels, bag counts, and automated weight tracking.</p>
            </a>

            <a href="financials.php" class="feature-card">
                <div class="icon-wrapper" style="background: linear-gradient(135deg, #06d6a0, #118ab2);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Financial Insights</h3>
                <p>View Profit/Loss summaries, Net Performance, and Outstanding Dues.</p>
            </a>

            <a href="transactions.php" class="feature-card">
                <div class="icon-wrapper" style="background: linear-gradient(135deg, #ff9e00, #ff0054);">
                    <i class="fas fa-history"></i>
                </div>
                <h3>History & Logs</h3>
                <p>Detailed records of all Sales and Purchase transactions grouped by date.</p>
            </a>
            <a href="reports.php" class="feature-card">
                <div class="icon-wrapper" style="background: linear-gradient(135deg, #06d6a0, #118ab2);">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <h3>Reports & Analytics</h3>
                <p>Generate detailed Sales/Purchase statements and Customer/Supplier analytics.</p>
            </a>
            <a href="profile.php" class="feature-card">
                <div class="icon-wrapper" style="background: linear-gradient(135deg, #5f0f40, #9a031e);">
                    <i class="fas fa-user-cog"></i>
                </div>
                <h3>User Profile</h3>
                <p>Manage your account credentials and personal system settings.</p>
            </a>
        </div>
    </div>
</body>

</html>