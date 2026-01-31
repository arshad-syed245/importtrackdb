<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$res = $conn->query("
    SELECT 
    SUM(Cash_Payment + Due_Cash) as total_sales, 
    (SUM(Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments), 0)) as total_dues 
    FROM daily_sales_transaction
");
$row = $res->fetch_assoc();
$total_sales = $row['total_sales'] ?? 0;
$total_dues = $row['total_dues'] ?? 0; 

$res = $conn->query("SELECT SUM(Cost) as total_purchase FROM purchase_statement");
$total_purchase = $res->fetch_assoc()['total_purchase'] ?? 0;

$res = $conn->query("SELECT SUM(Amount) as total_expense FROM daily_expense");
$total_daily_expense = $res->fetch_assoc()['total_expense'] ?? 0;

$grand_total_expenses = $total_purchase + $total_daily_expense;

$net_profit = $total_sales - $grand_total_expenses;

$total_inventory_value = 0;
$prods = $conn->query("SELECT Product_ID FROM product_list");
while ($p = $prods->fetch_assoc()) {
    $pid = $p['Product_ID'];
    $q_pur = $conn->query("SELECT SUM(Quantity_In_Bags) as q, SUM(Cost) as c FROM purchase_statement WHERE Product_ID=$pid")->fetch_assoc();
    $total_qty_pur = $q_pur['q'] ?? 0;
    $total_cost = $q_pur['c'] ?? 0;

    $q_sal = $conn->query("SELECT SUM(Quantity_In_Bags) as q FROM daily_sales_transaction WHERE Product_ID=$pid")->fetch_assoc();
    $total_qty_sold = $q_sal['q'] ?? 0;

    $remaining_stock = $total_qty_pur - $total_qty_sold;

    if ($remaining_stock > 0 && $total_qty_pur > 0) {
        $avg_cost = $total_cost / $total_qty_pur;
        $total_inventory_value += ($remaining_stock * $avg_cost);
    }
}

$dues_list = $conn->query("
    SELECT pl.Party_Name, 
    (SUM(dt.Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Party_ID = dt.Party_ID), 0)) as total_due 
    FROM daily_sales_transaction dt 
    JOIN party_list pl ON dt.Party_ID = pl.Party_ID 
    GROUP BY dt.Party_ID 
    HAVING total_due > 0
    ORDER BY total_due DESC
");

$expense_breakdown = $conn->query("
    SELECT eh.Expense_Title, SUM(de.Amount) as total 
    FROM daily_expense de 
    JOIN expense_head eh ON de.Expense_ID = eh.Expense_ID 
    GROUP BY de.Expense_ID
");

$daily_summary = $conn->query("
    SELECT Date, SUM(Cash_Payment + Due_Cash) as TotalSales, SUM(Due_Cash) as TotalDues 
    FROM daily_sales_transaction 
    GROUP BY Date 
    ORDER BY Date DESC 
    LIMIT 31
");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Financial Report - ImportTrackDB</title>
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

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .summary-card {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            text-align: center;
            border: 1px solid #eee;
        }

        .summary-card h3 {
            margin: 0;
            color: #777;
            font-size: 14px;
            text-transform: uppercase;
        }

        .summary-card p {
            margin: 10px 0 0;
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .pos {
            color: #27ae60 !important;
        }

        .neg {
            color: #e74c3c !important;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .detail-box {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            border: 1px solid #eee;
        }

        .detail-box h3 {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #f5f5f5;
        }

        th {
            color: #666;
            font-size: 12px;
        }
    </style>
</head>

<body>
    <div class="page-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <h2 style="text-align: center; margin-bottom: 30px;"><i class="fas fa-chart-line"></i> Financial Health & Profit
        </h2>

        <div class="summary-grid">
            <div class="summary-card">
                <h3>Total Sales</h3>
                <p>TK
                    <?php echo number_format($total_sales); ?>
                </p>
                <div style="font-size:11px; color:#999;">(Sales + Due)</div>
            </div>
            <div class="summary-card">
                <h3>Total Expenses</h3>
                <p>TK
                    <?php echo number_format($grand_total_expenses); ?>
                </p>
                <div style="font-size:11px; color:#999;">(Purchases + Operational Expenses)</div>
            </div>
            <div class="summary-card">
                <h3>Net Profit</h3>
                <p class="<?php echo $net_profit >= 0 ? 'pos' : 'neg'; ?>">TK
                    <?php echo number_format($net_profit); ?>
                </p>
            </div>
            <div class="summary-card" style="border-color: #fab1a0;">
                <h3 style="color:#d63031;">Total Dues (Receivable)</h3>
                <p style="color:#d63031;">TK
                    <?php echo number_format($total_dues); ?>
                </p>
            </div>
            <div class="summary-card" style="border-color: #3498db;">
                <h3 style="color:#2980b9;">Asset Value (Stock)</h3>
                <p style="color:#2980b9;">TK
                    <?php echo number_format($total_inventory_value); ?>
                </p>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-box">
                <h3><i class="fas fa-user-clock"></i> Customer Dues List</h3>
                <?php if ($dues_list->num_rows > 0): ?>
                    <table>
                        <tr>
                            <th>Customer</th>
                            <th>Amount Due</th>
                        </tr>
                        <?php while ($row = $dues_list->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($row['Party_Name']); ?>
                                </td>
                                <td>
                                    <?php if ($row['total_due'] > 0): ?>
                                        <span style="font-weight:bold; color:#d63031;">TK
                                            <?php echo number_format($row['total_due']); ?></span>
                                    <?php else: ?>
                                        <span
                                            style="background:#d4edda; color:#155724; padding:3px 8px; border-radius:10px; font-size:12px; font-weight:bold;">Fully
                                            Paid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                <?php else: ?>
                    <p style="color:#aaa; text-align:center;">No pending dues!</p>
                <?php endif; ?>
            </div>

            <div class="detail-box">
                <h3><i class="fas fa-receipt"></i> Operational Expenses</h3>
                <?php if ($expense_breakdown->num_rows > 0): ?>
                    <table>
                        <tr>
                            <th>Expense Head</th>
                            <th>Total Spent</th>
                        </tr>
                        <?php while ($row = $expense_breakdown->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($row['Expense_Title']); ?>
                                </td>
                                <td>
                                    <?php echo number_format($row['total']); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                <?php else: ?>
                    <p style="color:#aaa; text-align:center;">No expenses recorded.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="detail-box" style="margin-top: 30px; width: 100%;">
            <h3><i class="fas fa-calendar-alt"></i> Date-wise Sales Summary (Last 30 Days)</h3>
            <?php if ($daily_summary->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Total Sales</th>
                            <th>Total Dues</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $daily_summary->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($row['Date'])); ?></td>
                                <td>TK <?php echo number_format($row['TotalSales']); ?></td>
                                <td>TK <?php echo number_format($row['TotalDues']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color:#aaa; text-align:center; padding:20px;">No transaction data found.</p>
            <?php endif; ?>
        </div>

    </div>
</body>

</html>