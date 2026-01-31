<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$tab = $_GET['tab'] ?? 'purchases';

$purchases = $conn->query("
    SELECT ps.Purchase_No, ps.Date, ps.Quantity_In_Bags, ps.Cost, pl.Party_Name AS SupplierName, pr.Product_Name, pr.KGs_per_Bag, pm.Method_Name 
    FROM purchase_statement ps
    JOIN product_list pr ON ps.Product_ID = pr.Product_ID
    LEFT JOIN party_list pl ON ps.Party_ID = pl.Party_ID
    LEFT JOIN payment_method pm ON ps.Method_ID = pm.Method_ID
    ORDER BY ps.Purchase_No DESC
");

$sales = $conn->query("
    SELECT dt.isbn, dt.Date, dt.Quantity_In_Bags, dt.Cash_Payment, dt.Due_Cash, pl.Party_Name AS CustomerName, pr.Product_Name, pr.KGs_per_Bag, pm.Method_Name 
    FROM daily_sales_transaction dt
    JOIN product_list pr ON dt.Product_ID = pr.Product_ID
    LEFT JOIN party_list pl ON dt.Party_ID = pl.Party_ID
    LEFT JOIN payment_method pm ON dt.Method_ID = pm.Method_ID
    ORDER BY dt.isbn DESC
");

$expenses = $conn->query("
    SELECT de.id, de.Date, de.Amount, de.Description, eh.Expense_Title, pm.Method_Name
    FROM daily_expense de
    JOIN expense_head eh ON de.Expense_ID = eh.Expense_ID
    LEFT JOIN payment_method pm ON de.Method_ID = pm.Method_ID
    ORDER BY de.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Transactions - ImportTrackDB</title>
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
            position: relative;
        }

        .header-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .tabs {
            display: flex;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }

        .tab {
            padding: 10px 20px;
            text-decoration: none;
            color: #666;
            font-weight: bold;
            border-bottom: 3px solid transparent;
            transform: translateY(2px);
        }

        .tab:hover {
            background: #f9f9f9;
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 16px;
            word-wrap: break-word;
        }

        th {
            background: #f1f1f1;
        }

        .pur-table th:nth-child(1) {
            width: 25%;
        }

        .pur-table th:nth-child(2) {
            width: 20%;
        }

        .pur-table th:nth-child(3) {
            width: 10%;
        }

        .pur-table th:nth-child(4) {
            width: 15%;
        }

        .pur-table th:nth-child(5) {
            width: 15%;
        }

        .pur-table th:nth-child(6) {
            width: 15%;
        }


        .sal-table th:nth-child(1) {
            width: 20%;
        }

        .sal-table th:nth-child(2) {
            width: 18%;
        }

        .sal-table th:nth-child(3) {
            width: 10%;
        }

        .sal-table th:nth-child(4) {
            width: 12%;
        }

        .sal-table th:nth-child(5) {
            width: 15%;
        }

        .sal-table th:nth-child(6) {
            width: 12%;
        }

        .sal-table th:nth-child(7) {
            width: 13%;
        }


        .exp-table th:nth-child(1) {
            width: 25%;
        }

        .exp-table th:nth-child(2) {
            width: 35%;
        }

        .exp-table th:nth-child(3) {
            width: 20%;
        }

        .exp-table th:nth-child(4) {
            width: 20%;
        }
    </style>
</head>

<body>
    <div class="page-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <h2 style="text-align: center; margin-bottom: 30px;"><i class="fas fa-history"></i> Transaction History</h2>

        <div class="header-controls">
        </div>

        <div class="tabs">
            <a href="?tab=purchases" class="tab <?php echo $tab == 'purchases' ? 'active' : ''; ?>"
                style="color: <?php echo $tab == 'purchases' ? '' : '#e67e22'; ?>">Purchase History</a>
            <a href="?tab=sales" class="tab <?php echo $tab == 'sales' ? 'active' : ''; ?>"
                style="color: <?php echo $tab == 'sales' ? '' : '#27ae60'; ?>">Sales History</a>
            <a href="?tab=expenses" class="tab <?php echo $tab == 'expenses' ? 'active' : ''; ?>"
                style="color: <?php echo $tab == 'expenses' ? '' : '#c0392b'; ?>">Expense History</a>
        </div>

        <?php if ($tab == 'purchases'): ?>
            <?php
            $grouped_purchases = [];
            while ($row = $purchases->fetch_assoc()) {
                $grouped_purchases[$row['Date']][] = $row;
            }
            ?>

            <?php foreach ($grouped_purchases as $date => $daily_rows): ?>
                <div style="margin-bottom: 20px;">
                    <div
                        style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #e67e22; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                    </div>
                    <table class="pur-table" style="margin-top:10px;">
                        <thead>
                            <tr>
                                <th>Supplier</th>
                                <th>Product</th>
                                <th>Quantity (Bags)</th>
                                <th>Quantity (KG)</th>
                                <th>Payment</th>
                                <th>Total Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_rows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['SupplierName'] ?? 'N/A'); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['Product_Name']); ?></strong></td>
                                    <td><?php echo number_format($row['Quantity_In_Bags']); ?></td>
                                    <td><?php echo number_format($row['Quantity_In_Bags'] * $row['KGs_per_Bag'], 2); ?></td>
                                    <td><?php echo $row['Method_Name'] ?: 'N/A'; ?></td>
                                    <td><?php echo number_format($row['Cost']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (empty($grouped_purchases)): ?>
                <p style="text-align:center; padding:20px; color:#999;">No purchases found in history.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($tab == 'sales'): ?>
            <?php
            $grouped_sales = [];
            while ($row = $sales->fetch_assoc()) {
                $grouped_sales[$row['Date']][] = $row;
            }
            ?>

            <?php foreach ($grouped_sales as $date => $daily_rows): ?>
                <div style="margin-bottom: 20px;">
                    <div
                        style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #27ae60; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                    </div>
                    <table class="sal-table" style="margin-top:10px;">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Quantity (Bags)</th>
                                <th>Quantity (KG)</th>
                                <th>Payment</th>
                                <th>Paid</th>
                                <th>Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_rows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['CustomerName'] ?? 'N/A'); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['Product_Name']); ?></strong></td>
                                    <td><?php echo number_format($row['Quantity_In_Bags']); ?></td>
                                    <td><?php echo number_format($row['Quantity_In_Bags'] * $row['KGs_per_Bag'], 2); ?></td>
                                    <td><?php echo $row['Method_Name'] ?: 'N/A'; ?></td>
                                    <td><?php echo number_format($row['Cash_Payment']); ?></td>
                                    <td style="color:red;">
                                        <?php echo ($row['Due_Cash'] > 0) ? number_format($row['Due_Cash']) : '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (empty($grouped_sales)): ?>
                <p style="text-align:center; padding:20px; color:#999;">No sales found in history.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($tab == 'expenses'): ?>
            <?php
            $grouped_expenses = [];
            while ($row = $expenses->fetch_assoc()) {
                $grouped_expenses[$row['Date']][] = $row;
            }
            ?>

            <?php foreach ($grouped_expenses as $date => $daily_rows): ?>
                <div style="margin-bottom: 20px;">
                    <div
                        style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #c0392b; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                    </div>
                    <table class="exp-table" style="margin-top:10px;">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Payment</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_rows as $row): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['Expense_Title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['Description'] ?: '-'); ?></td>
                                    <td><?php echo $row['Method_Name'] ?: 'N/A'; ?></td>
                                    <td style="color:#c0392b; font-weight:bold;"><?php echo number_format($row['Amount']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (empty($grouped_expenses)): ?>
                <p style="text-align:center; padding:20px; color:#999;">No expenses found in history.</p>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</body>

</html>