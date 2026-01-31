<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";
$username = $_SESSION['username'];

$stmt = $conn->prepare("SELECT username, full_name, email, phone, business_name FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $business_name = trim($_POST['business_name']);

    $update_stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=?, business_name=? WHERE username=?");
    $update_stmt->bind_param("sssss", $full_name, $email, $phone, $business_name, $username);

    if ($update_stmt->execute()) {
        $message = "Profile details updated successfully!";
        $user['full_name'] = $full_name;
        $user['email'] = $email;
        $user['phone'] = $phone;
        $user['business_name'] = $business_name;
    } else {
        $error = "Error updating profile.";
    }
}

if (isset($_POST['delete_account'])) {
    $delete_pass = $_POST['delete_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    $verified = false;
    if (password_verify($delete_pass, $row['password'])) {
        $verified = true;
    } elseif ($delete_pass === $row['password']) {
        $verified = true;
    }

    if ($verified) {
        $stmt = $conn->prepare("DELETE FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        if ($stmt->execute()) {
            session_destroy();
            header("Location: login.php");
            exit();
        } else {
            $error = "Error deleting account.";
        }
    } else {
        $error = "Incorrect password. Cannot delete account.";
    }
}

if (isset($_POST['update_password'])) {
    $new_password = $_POST['new_password'];

    if (strlen($new_password) > 6) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->bind_param("ss", $hashed_password, $username);

        if ($stmt->execute()) {
            $message = "Password updated successfully!";
        } else {
            $error = "Error updating password.";
        }
    } else {
        $error = "Password must be > 6 characters.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Profile Settings - ImportTrackDB</title>
    <link rel="stylesheet" href="style.css?v=10">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .settings-card {
            background: var(--panel-bg);
            padding: 30px;
            border-radius: 20px;
            border: var(--panel-border);
            box-shadow: var(--shadow);
            width: 98%;
            max-width: 1800px;
            margin: auto;
            text-align: left;
            position: relative;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }



        .delete-btn {
            background: #ff4d4d;
            margin-top: 10px;
        }

        .delete-btn:hover {
            background: #cc0000;
        }

        .section-title {
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
            margin-top: 10px;
            color: var(--primary-color);
        }

        .row {
            display: flex;
            gap: 15px;
        }

        .col {
            flex: 1;
        }

        label {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 5px;
            display: block;
        }
    </style>
</head>

<body>

    <div class="settings-card">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h2 style="text-align: center; margin-bottom: 30px;">Profile Settings</h2>

        <?php if ($message): ?>
            <div class="custom-alert success show" style="position: static; transform: none; margin-bottom: 15px;">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="custom-alert error show" style="position: static; transform: none; margin-bottom: 15px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <div class="profile-section">
                <h3 class="section-title"><i class="fas fa-user-edit"></i> Personal & Business Details</h3>
                <form method="post">
                    <div class="row">
                        <div class="col form-group">
                            <label>Username (Cannot Change)</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled
                                style="background: #eee;">
                        </div>
                        <div class="col form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name"
                                value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                                placeholder="John Doe">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col form-group">
                            <label>Email Address</label>
                            <input type="email" name="email"
                                value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                placeholder="john@example.com">
                        </div>
                        <div class="col form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone"
                                value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                placeholder="+880 1700...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Business Name</label>
                        <input type="text" name="business_name"
                            value="<?php echo htmlspecialchars($user['business_name'] ?? ''); ?>"
                            placeholder="My Import Business Ltd.">
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                </form>
            </div>

            <div class="security-section">
                <h3 class="section-title"><i class="fas fa-lock"></i> Security</h3>
                <form method="post">
                    <div class="form-group">
                        <label>New Password</label>
                        <div style="position: relative;">
                            <input type="password" name="new_password" placeholder="Enter new password to change"
                                required style="width: 100%; box-sizing: border-box;">
                        </div>
                    </div>
                    <button type="submit" name="update_password" class="btn btn-primary"
                        style="background: #4895ef; width: 100%;">Update
                        Password</button>
                </form>

                <form method="post" style="margin-top: 40px;">
                    <div class="form-group">
                        <div style="position: relative;">
                            <input type="password" name="delete_password" placeholder="Enter password to confirm"
                                required style="border: 1px solid #ff4d4d; width: 100%; box-sizing: border-box;">
                        </div>
                    </div>
                    <button type="submit" name="delete_account" class="btn delete-btn" style="width: 100%;">Delete
                        My
                        Account</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>