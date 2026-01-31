<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';
$sort = $_GET['sort'] ?? '';


$sql = "SELECT 
            p.Product_ID, 
            p.Product_Name,
            p.KGs_per_Bag,
            COALESCE(SUM(pur.Quantity_In_Bags), 0) as Total_Purchased_Bags,
            (
                SELECT COALESCE(SUM(sal.Quantity_In_Bags), 0)
                FROM daily_sales_transaction sal
                WHERE sal.Product_ID = p.Product_ID
            ) as Total_Sold_Bags
        FROM product_list p
        LEFT JOIN purchase_statement pur ON p.Product_ID = pur.Product_ID
        WHERE p.Product_Name LIKE ?
        GROUP BY p.Product_ID, p.Product_Name, p.KGs_per_Bag";

$search_term = "%$search%";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $search_term);
$stmt->execute();
$result = $stmt->get_result();

$inventory = [];
while ($row = $result->fetch_assoc()) {
    $row['Stock_Bags'] = max(0, $row['Total_Purchased_Bags'] - $row['Total_Sold_Bags']);
    $row['Stock_KG'] = $row['Stock_Bags'] * $row['KGs_per_Bag'];

    if ($row['Stock_Bags'] > 10) {
        $row['Status'] = 'In Stock';
    } elseif ($row['Stock_Bags'] > 0) {
        $row['Status'] = 'Low Stock (<=10)';
    } else {
        $row['Status'] = 'Out of Stock';
    }

    if ($filter == 'instock' && $row['Stock_Bags'] <= 0)
        continue;
    if ($filter == 'outstock' && $row['Stock_Bags'] > 0)
        continue;

    if ($filter == 'lowstock' && ($row['Stock_Bags'] <= 0 || $row['Stock_Bags'] > 10))
        continue;

    $inventory[] = $row;
}

if ($sort == 'asc') {
    usort($inventory, function ($a, $b) {
        return $a['Stock_Bags'] <=> $b['Stock_Bags'];
    });
} elseif ($sort == 'desc') {
    usort($inventory, function ($a, $b) {
        return $b['Stock_Bags'] <=> $a['Stock_Bags'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Inventory - ImportTrackDB</title>
    <link rel="stylesheet" href="style.css?v=10">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .page-container {
            width: 98%;
            max-width: 1800px;
            height: 85vh;
            overflow-y: auto;
            margin: 30px auto;
            background: var(--panel-bg);
            padding: 30px;
            border-radius: 20px;
            border: var(--panel-border);
            box-shadow: var(--shadow);
        }

        .header-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            display: flex;
            gap: 10px;
        }

        .search-box input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 200px;
        }

        .search-box select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: var(--primary-color);
            color: white;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }

        .status-in {
            background-color: #2ecc71;
        }

        .status-low {
            background-color: #f39c12;
        }

        .status-out {
            background-color: #e74c3c;
        }
    </style>
</head>

<body>

    <div class="page-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <h2 style="text-align: center; margin-bottom: 20px;"><i class="fas fa-boxes"></i> Inventory Report</h2>

        <div class="header-controls">
            <form method="get" class="search-box">
                <input type="text" name="search" placeholder="Search products..."
                    value="<?php echo htmlspecialchars($search); ?>">
                <select name="filter">
                    <option value="all" <?php echo ($filter == 'all' ? 'selected' : ''); ?>>
                        All Items
                    </option>
                    <option value="instock" <?php echo ($filter == 'instock' ? 'selected' : ''); ?>>
                        In Stock
                    </option>
                    <option value="outstock" <?php echo ($filter == 'outstock' ? 'selected' : ''); ?>>
                        Out of Stock
                    </option>
                    <option value="lowstock" <?php echo ($filter == 'lowstock' ? 'selected' : ''); ?>>
                        Low Stock (<=10) </option>
                </select>

                <select name="sort">
                    <option value="">Default Order</option>
                    <option value="asc" <?php if ($sort == 'asc')
                        echo 'selected'; ?>>Stock: Low to High</option>
                    <option value="desc" <?php if ($sort == 'desc')
                        echo 'selected'; ?>>Stock: High to Low</option>
                </select>
                <button type="submit" class="btn btn-primary" style="padding: 10px 20px; margin: 0;">Search &
                    Apply</button>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Stock Available</th>
                    <th>Weight (KG/Bag)</th>
                    <th>Total Weight (KG)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($inventory) > 0): ?>
                    <?php foreach ($inventory as $item): ?>
                        <tr>
                            <td><strong>
                                    <?php echo htmlspecialchars($item['Product_Name']); ?>
                                </strong></td>
                            <td style="font-weight: bold; color: <?php
                            if ($item['Stock_Bags'] > 10)
                                echo '#27ae60';
                            elseif ($item['Stock_Bags'] > 0)
                                echo '#f39c12';
                            else
                                echo '#c0392b';
                            ?>;">
                                <?php echo number_format($item['Stock_Bags']); ?> Bags
                            </td>
                            <td>
                                <?php echo number_format($item['KGs_per_Bag'], 2); ?> KG
                            </td>
                            <td>
                                <?php echo number_format($item['Stock_KG']); ?> KG
                            </td>
                            <td>
                                <span class=" status-badge <?php
                                if ($item['Status'] == 'In Stock')
                                    echo 'status-in';
                                elseif (strpos($item['Status'], 'Low Stock') !== false)
                                    echo 'status-low';
                                else
                                    echo 'status-out';
                                ?>">
                                    <?php echo $item['Status']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px;">No products found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>

</html>