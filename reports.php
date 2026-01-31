<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$start_date = $_GET['start'] ?? date('Y-m-01');
$end_date = $_GET['end'] ?? date('Y-m-d');
$type = $_GET['type'] ?? 'sales';

$data = [];
$title = "";

if ($type == 'sales') {
    $title = "Sales Report";

    $sql = "SELECT dt.isbn, dt.Date, dt.Party_ID, pl.Party_Name as Customer, pr.Product_Name, pr.KGs_per_Bag, dt.Quantity_In_Bags, dt.Cash_Payment, dt.Due_Cash, pm.Method_Name 
            FROM daily_sales_transaction dt 
            JOIN product_list pr ON dt.Product_ID = pr.Product_ID 
            LEFT JOIN party_list pl ON dt.Party_ID = pl.Party_ID 
            LEFT JOIN payment_method pm ON dt.Method_ID = pm.Method_ID
            WHERE dt.Date BETWEEN '$start_date' AND '$end_date' ORDER BY dt.Date DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
} elseif ($type == 'purchases') {
    $title = "Purchase Report";
    $sql = "SELECT ps.Date, pl.Party_Name as Supplier, pr.Product_Name, pr.KGs_per_Bag, ps.Quantity_In_Bags, ps.Cost, pm.Method_Name 
            FROM purchase_statement ps 
            JOIN product_list pr ON ps.Product_ID = pr.Product_ID 
            LEFT JOIN party_list pl ON ps.Party_ID = pl.Party_ID 
            LEFT JOIN payment_method pm ON ps.Method_ID = pm.Method_ID
            WHERE ps.Date BETWEEN '$start_date' AND '$end_date' ORDER BY ps.Date DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'expenses') {
    $title = "Expense Report";
    $sql = "SELECT de.Date, eh.Expense_Title, de.Amount, de.Description 
            FROM daily_expense de 
            JOIN expense_head eh ON de.Expense_ID = eh.Expense_ID 
            WHERE de.Date BETWEEN '$start_date' AND '$end_date' ORDER BY de.Date DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'profit') {
    $title = "Profit & Financial Summary";
    $t_sales = $conn->query("SELECT SUM(Cash_Payment + Due_Cash) as t FROM daily_sales_transaction WHERE Date BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['t'] ?? 0;

    $t_expenses = $conn->query("SELECT SUM(Amount) as t FROM daily_expense WHERE Date BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['t'] ?? 0;

    $t_purchases = $conn->query("SELECT SUM(Cost) as t FROM purchase_statement WHERE Date BETWEEN '$start_date' AND '$end_date'")->fetch_assoc()['t'] ?? 0;

    $net_profit = $t_sales - ($t_purchases + $t_expenses);


    $prods = $conn->query("SELECT Product_ID FROM product_list");
    $total_inventory_value = 0;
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
} elseif ($type == 'analytics_products') {
    $title = "Best Selling Products";
    $sql = "SELECT pr.Product_Name, SUM(dt.Quantity_In_Bags) as Total_Bags, SUM(dt.Cash_Payment + dt.Due_Cash) as Total_Revenue
            FROM daily_sales_transaction dt
            JOIN product_list pr ON dt.Product_ID = pr.Product_ID
            WHERE dt.Date BETWEEN '$start_date' AND '$end_date' 
            GROUP BY pr.Product_ID 
            ORDER BY Total_Bags DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'analytics_customers') {
    $title = "Top Buying Customers";
    $sql = "SELECT pl.Party_Name as Customer, SUM(dt.Quantity_In_Bags) as Total_Bags, SUM(dt.Quantity_In_Bags * pr.KGs_per_Bag) as Total_KG, SUM(dt.Cash_Payment + dt.Due_Cash) as Total_Spend
            FROM daily_sales_transaction dt
            JOIN product_list pr ON dt.Product_ID = pr.Product_ID
            LEFT JOIN party_list pl ON dt.Party_ID = pl.Party_ID
            WHERE dt.Date BETWEEN '$start_date' AND '$end_date' 
            GROUP BY dt.Party_ID 
            ORDER BY Total_Spend DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'analytics_suppliers') {
    $title = "Top Supplying Parties";
    $sql = "SELECT pl.Party_Name as Supplier, SUM(ps.Quantity_In_Bags) as Total_Bags, SUM(ps.Quantity_In_Bags * pr.KGs_per_Bag) as Total_KG, SUM(ps.Cost) as Total_Supplied_Value
            FROM purchase_statement ps
            JOIN product_list pr ON ps.Product_ID = pr.Product_ID
            LEFT JOIN party_list pl ON ps.Party_ID = pl.Party_ID
            WHERE ps.Date BETWEEN '$start_date' AND '$end_date' 
            GROUP BY ps.Party_ID 
            ORDER BY Total_Supplied_Value DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'payment_summary') {
    $title = "Financial Summary";

    $sql = "SELECT 
                pm.Method_Name,
                (SELECT SUM(Cash_Payment) FROM daily_sales_transaction WHERE Method_ID = pm.Method_ID AND Date BETWEEN '$start_date' AND '$end_date') as Total_Sales,
                (SELECT SUM(Cost) FROM purchase_statement WHERE Method_ID = pm.Method_ID AND Date BETWEEN '$start_date' AND '$end_date') as Total_Purchases,
                (SELECT SUM(Amount) FROM daily_expense WHERE Method_ID = pm.Method_ID AND Date BETWEEN '$start_date' AND '$end_date') as Total_Expenses
            FROM payment_method pm";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $row['Net_Flow'] = ($row['Total_Sales'] ?? 0) - (($row['Total_Purchases'] ?? 0) + ($row['Total_Expenses'] ?? 0));
        $data[] = $row;
    }
} elseif ($type == 'daily_sales_summary') {
    $title = "Daily Sales Summary";
    $sql = "SELECT 
                dt.Date, 
                SUM(dt.Cash_Payment + dt.Due_Cash) as Total_Sell, 
                (SUM(dt.Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Date = dt.Date),0)) as Daily_Net_Due_Change, 
                SUM(dt.Due_Cash) as Total_Due_Generated,
                IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Date = dt.Date), 0) as Total_Collected
            FROM daily_sales_transaction dt
            WHERE dt.Date BETWEEN '$start_date' AND '$end_date' 
            GROUP BY dt.Date 
            ORDER BY dt.Date DESC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc())
        $data[] = $row;
} elseif ($type == 'detailed_dues_statement') {
    $title = "Detailed Dues Statement";

    $party_payments = [];
    $pay_res = $conn->query("SELECT Party_ID, SUM(Amount) as TotalPaid FROM due_payments GROUP BY Party_ID");
    while ($p = $pay_res->fetch_assoc()) {
        $party_payments[$p['Party_ID']] = (float) $p['TotalPaid'];
    }

    $all_dues_res = $conn->query("
        SELECT dt.isbn, dt.Date, dt.Party_ID, pl.Party_Name, pr.Product_Name, dt.Quantity_In_Bags, dt.Due_Cash, dt.Cash_Payment 
        FROM daily_sales_transaction dt
        JOIN product_list pr ON dt.Product_ID = pr.Product_ID
        LEFT JOIN party_list pl ON dt.Party_ID = pl.Party_ID
        WHERE dt.Due_Cash > 0
        ORDER BY dt.Party_ID, dt.Date ASC, dt.isbn ASC
    ");

    $processed_rows = [];
    while ($txn = $all_dues_res->fetch_assoc()) {
        $pid = $txn['Party_ID'];
        $original_due = (float) $txn['Due_Cash'];
        $available_payment = $party_payments[$pid] ?? 0;

        $status = 'Unpaid';
        $remaining = $original_due;

        if ($available_payment >= $original_due) {
            $status = 'Paid';
            $remaining = 0;
            $paid = $original_due;
            $party_payments[$pid] -= $original_due;
        } elseif ($available_payment > 0) {
            $status = 'Partial';
            $remaining = $original_due - $available_payment;
            $paid = $available_payment;
            $party_payments[$pid] = 0;
        } else {
            $paid = 0;
        }


        if ($txn['Date'] >= $start_date && $txn['Date'] <= $end_date) {
            $txn['Status'] = $status;
            $txn['Remaining_Due'] = $remaining;
            $txn['Paid'] = $paid;
            $processed_rows[$pid][] = $txn;
        }
    }
    $data = $processed_rows;
} elseif ($type == 'lifetime_inventory') {
    $title = "Lifetime Purchase & Sales Report";

    $first_purchase = $conn->query("SELECT MIN(Date) as min_date FROM purchase_statement")->fetch_assoc()['min_date'];
    $first_sale = $conn->query("SELECT MIN(Date) as min_date FROM daily_sales_transaction")->fetch_assoc()['min_date'];
    $last_purchase = $conn->query("SELECT MAX(Date) as max_date FROM purchase_statement")->fetch_assoc()['max_date'];
    $last_sale = $conn->query("SELECT MAX(Date) as max_date FROM daily_sales_transaction")->fetch_assoc()['max_date'];

    $first_data_date = min(array_filter([$first_purchase, $first_sale]));
    $last_data_date = max(array_filter([$last_purchase, $last_sale]));

    $sql = "SELECT 
                p.Product_ID,
                p.Product_Name,
                p.KGs_per_Bag,
                COALESCE(SUM(pur.Quantity_In_Bags), 0) as Total_Purchased_Bags,
                COALESCE(SUM(pur.Cost), 0) as Total_Purchase_Cost,
                (
                    SELECT COALESCE(SUM(sal.Quantity_In_Bags), 0)
                    FROM daily_sales_transaction sal
                    WHERE sal.Product_ID = p.Product_ID
                ) as Total_Sold_Bags,
                (
                    SELECT COALESCE(SUM(sal.Cash_Payment + sal.Due_Cash), 0)
                    FROM daily_sales_transaction sal
                    WHERE sal.Product_ID = p.Product_ID
                ) as Total_Sales_Revenue
            FROM product_list p
            LEFT JOIN purchase_statement pur ON p.Product_ID = pur.Product_ID
            GROUP BY p.Product_ID, p.Product_Name, p.KGs_per_Bag
            ORDER BY p.Product_Name ASC";

    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $row['Remaining_Stock'] = max(0, $row['Total_Purchased_Bags'] - $row['Total_Sold_Bags']);
        $row['Remaining_Stock_KG'] = $row['Remaining_Stock'] * $row['KGs_per_Bag'];

        $row['Avg_Purchase_Price'] = $row['Total_Purchased_Bags'] > 0 ?
            $row['Total_Purchase_Cost'] / $row['Total_Purchased_Bags'] : 0;
        $row['Avg_Selling_Price'] = $row['Total_Sold_Bags'] > 0 ?
            $row['Total_Sales_Revenue'] / $row['Total_Sold_Bags'] : 0;

        $data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reports - ImportTrackDB</title>
    <link rel="stylesheet" href="style.css?v=10">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .report-container {
            width: 98%;
            max-width: 1800px;
            height: 85vh;
            overflow-y: auto;
            margin: 30px auto;
            background: var(--panel-bg);
            padding: 40px;
            border-radius: 20px;
            border: var(--panel-border);
            box-shadow: var(--shadow);
            position: relative;
        }

        .no-print {
            display: flex;
            gap: 15px;
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            align-items: center;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            height: 42px;
            box-sizing: border-box;
            margin: 0;
        }

        .btn-gen {
            background: var(--primary-color);
            color: white;
            padding: 0 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
            height: 42px;
            font-weight: 500;
            font-size: 14px;
            box-sizing: border-box;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            vertical-align: bottom;
        }

        .btn-print {
            background: #34495e;
            color: white;
            padding: 0 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-left: auto;
            transition: 0.3s;
            height: 42px;
            font-weight: 500;
            font-size: 14px;
            box-sizing: border-box;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            margin-left: auto;
            vertical-align: bottom;
        }

        .btn-gen:hover {
            background: var(--secondary-color);
        }

        .btn-print:hover {
            background: #2c3e50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #f1f1f1;
        }

        .summary-box {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }

        .s-card {
            flex: 1;
            text-align: center;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #eee;
            margin: 0 10px;
            border-radius: 8px;
        }

        .s-card h3 {
            margin: 0;
            font-size: 14px;
            color: #666;
        }

        .s-card p {
            margin: 10px 0 0;
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        @media print {

            .no-print,
            .back-link {
                display: none !important;
            }

            .report-container {
                box-shadow: none;
                margin: 0;
                width: 100%;
                max-width: 100%;
                height: auto;
                background: white !important;
            }
        }
    </style>
</head>

<body>
    <div class="report-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <h2 style="text-align: center; margin-bottom: 30px;"><i class="fas fa-file-invoice"></i> Reports</h2>

        <form method="get" class="no-print">
            <div class="form-group">
                <label>Start Date</label>
                <input type="date" name="start" value="<?php echo $start_date; ?>">
            </div>
            <div class="form-group">
                <label>End Date</label>
                <input type="date" name="end" value="<?php echo $end_date; ?>">
            </div>
            <div class="form-group">
                <label>Report Type</label>
                <select name="type">
                    <option value="sales" <?php if ($type == 'sales')
                        echo 'selected'; ?>>Sales Report</option>
                    <option value="purchases" <?php if ($type == 'purchases')
                        echo 'selected'; ?>>Purchase Report</option>
                    <option value="expenses" <?php if ($type == 'expenses')
                        echo 'selected'; ?>>Expense Report</option>
                    <option value="profit" <?php if ($type == 'profit')
                        echo 'selected'; ?>>Profit Summary</option>
                    <option value="analytics_products" <?php if ($type == 'analytics_products')
                        echo 'selected'; ?>>Best
                        Selling Products</option>
                    <option value="analytics_customers" <?php if ($type == 'analytics_customers')
                        echo 'selected'; ?>>Top
                        Customers</option>
                    <option value="analytics_suppliers" <?php if ($type == 'analytics_suppliers')
                        echo 'selected'; ?>>Top
                        Suppliers</option>
                    <option value="payment_summary" <?php if ($type == 'payment_summary')
                        echo 'selected'; ?>>Financial
                        Summary</option>
                    <option value="daily_sales_summary" <?php if ($type == 'daily_sales_summary')
                        echo 'selected'; ?>>Daily
                        Sales Summary</option>
                    <option value="detailed_dues_statement" <?php if ($type == 'detailed_dues_statement')
                        echo 'selected'; ?>>Detailed Dues Statement (Itemized)</option>
                    <option value="lifetime_inventory" <?php if ($type == 'lifetime_inventory')
                        echo 'selected'; ?>>Lifetime Purchase & Sales Report</option>
                </select>
            </div>
            <button type="submit" class="btn-gen">Generate</button>
            <button type="button" class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </form>

        <div style="text-align:center; margin-bottom:20px;">
            <h1><?php echo $title; ?></h1>
            <?php if ($type == 'lifetime_inventory'): ?>
                <p>Period:
                    <?php echo isset($first_data_date) && isset($last_data_date) ? date('d M Y', strtotime($first_data_date)) . ' to ' . date('d M Y', strtotime($last_data_date)) : 'No data available'; ?>
                </p>
            <?php else: ?>
                <p>Period: <?php echo date('d M Y', strtotime($start_date)); ?> to
                    <?php echo date('d M Y', strtotime($end_date)); ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if ($type == 'sales'): ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Qty (Bags)</th>
                    <th>Qty (KG)</th>
                    <th>Payment</th>
                    <th>Paid</th>
                    <th>Due</th>
                </tr>
                <?php $tot = 0;
                $tot_due = 0;
                foreach ($data as $r):
                    $tot += $r['Cash_Payment'];
                    $tot_due += $r['Due_Cash']; ?>
                    <tr>
                        <td><?php echo $r['Date']; ?></td>
                        <td><?php echo $r['Customer']; ?></td>
                        <td><?php echo $r['Product_Name']; ?></td>
                        <td><?php echo $r['Quantity_In_Bags']; ?></td>
                        <td><?php echo number_format($r['Quantity_In_Bags'] * $r['KGs_per_Bag'], 2); ?></td>

                        <td><?php echo $r['Method_Name'] ?: 'N/A'; ?></td>
                        <td><?php echo number_format($r['Cash_Payment']); ?></td>
                        <td><?php echo number_format($r['Due_Cash']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="6" style="text-align:right">Total</th>
                    <th><?php echo number_format($tot); ?></th>
                    <th><?php echo number_format($tot_due); ?></th>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($type == 'purchases'): ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Product</th>
                    <th>Qty (Bags)</th>
                    <th>Qty (KG)</th>
                    <th>Payment</th>
                    <th>Cost</th>
                </tr>
                <?php $tot = 0;
                foreach ($data as $r):
                    $tot += $r['Cost']; ?>
                    <tr>
                        <td><?php echo $r['Date']; ?></td>
                        <td><?php echo $r['Supplier']; ?></td>
                        <td><?php echo $r['Product_Name']; ?></td>
                        <td><?php echo $r['Quantity_In_Bags']; ?></td>
                        <td><?php echo number_format($r['Quantity_In_Bags'] * $r['KGs_per_Bag'], 2); ?></td>

                        <td><?php echo $r['Method_Name'] ?: 'N/A'; ?></td>
                        <td><?php echo number_format($r['Cost']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="6" style="text-align:right">Total Cost</th>
                    <th><?php echo number_format($tot); ?></th>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($type == 'expenses'): ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
                <?php $tot = 0;
                foreach ($data as $r):
                    $tot += $r['Amount']; ?>
                    <tr>
                        <td><?php echo $r['Date']; ?></td>
                        <td><?php echo $r['Expense_Title']; ?></td>
                        <td><?php echo $r['Description']; ?></td>
                        <td><?php echo number_format($r['Amount']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="3" style="text-align:right">Total Expenses</th>
                    <th><?php echo number_format($tot); ?></th>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($type == 'profit'): ?>
            <div class="summary-box">
                <div class="s-card" style="border-top: 4px solid #2ecc71;">
                    <h3>Total Sales</h3>
                    <p><?php echo number_format($t_sales); ?></p>
                </div>
                <div class="s-card" style="border-top: 4px solid #e74c3c;">
                    <h3>Total Purchases</h3>
                    <p><?php echo number_format($t_purchases); ?></p>
                </div>
                <div class="s-card" style="border-top: 4px solid #f39c12;">
                    <h3>Operational Exp.</h3>
                    <p><?php echo number_format($t_expenses); ?></p>
                </div>
                <div class="s-card" style="border-top: 4px solid #3498db;">
                    <h3>Asset Value (Stock)</h3>
                    <p><?php echo number_format($total_inventory_value); ?></p>
                </div>
                <?php
                $profit_color = $net_profit >= 0 ? '#27ae60' : '#c0392b';
                ?>
                <div class="s-card" style="border-top: 4px solid <?php echo $profit_color; ?>;">
                    <h3 style="color: <?php echo $profit_color; ?>;">Net Profit</h3>
                    <p style="color: <?php echo $profit_color; ?>;"><?php echo number_format($net_profit); ?></p>
                </div>
            </div>

        <?php endif; ?>

        <?php if ($type == 'analytics_products'): ?>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Product Name</th>
                    <th>Total Bags Sold</th>
                    <th>Total Revenue</th>
                </tr>
                <?php $rank = 1;
                foreach ($data as $r): ?>
                    <tr>
                        <td><?php echo $rank++; ?></td>
                        <td><?php echo $r['Product_Name']; ?></td>
                        <td><?php echo number_format($r['Total_Bags']); ?></td>
                        <td><?php echo number_format($r['Total_Revenue']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($type == 'analytics_customers'): ?>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Customer Name</th>
                    <th>Total Bags Purchased</th>
                    <th>Total Weight (KG)</th>
                    <th>Total Contribution</th>
                </tr>
                <?php $rank = 1;
                foreach ($data as $r): ?>
                    <tr>
                        <td><?php echo $rank++; ?></td>
                        <td><?php echo $r['Customer'] ?: 'Walking Customer'; ?></td>
                        <td><?php echo number_format($r['Total_Bags']); ?></td>
                        <td><?php echo number_format($r['Total_KG'], 2); ?></td>
                        <td><?php echo number_format($r['Total_Spend']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($type == 'analytics_suppliers'): ?>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Supplier Name</th>
                    <th>Total Bags Supplied</th>
                    <th>Total Weight (KG)</th>
                    <th>Total Order Value</th>
                </tr>
                <?php $rank = 1;
                foreach ($data as $r): ?>
                    <tr>
                        <td><?php echo $rank++; ?></td>
                        <td><?php echo $r['Supplier'] ?: 'Unknown/Direct'; ?></td>
                        <td><?php echo number_format($r['Total_Bags']); ?></td>
                        <td><?php echo number_format($r['Total_KG'], 2); ?></td>
                        <td><?php echo number_format($r['Total_Supplied_Value']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($type == 'payment_summary'): ?>
            <table>
                <tr>
                    <th>Payment Method</th>
                    <th>Inflow (Sales)</th>
                    <th>Outflow (Purchases)</th>
                    <th>Outflow (Expenses)</th>
                    <th>Net Balance</th>
                </tr>
                <?php
                $total_inflow = 0;
                $total_purchases = 0;
                $total_expenses = 0;
                $grand_total = 0;
                foreach ($data as $r):
                    $total_inflow += ($r['Total_Sales'] ?? 0);
                    $total_purchases += ($r['Total_Purchases'] ?? 0);
                    $total_expenses += ($r['Total_Expenses'] ?? 0);
                    $grand_total += $r['Net_Flow'];
                    ?>
                    <tr>
                        <td><?php echo $r['Method_Name']; ?></td>
                        <td><?php echo number_format($r['Total_Sales'] ?? 0); ?></td>
                        <td><?php echo number_format($r['Total_Purchases'] ?? 0); ?></td>
                        <td><?php echo number_format($r['Total_Expenses'] ?? 0); ?></td>
                        <td style="font-weight:bold; color: <?php echo $r['Net_Flow'] >= 0 ? '#27ae60' : '#c0392b'; ?>;">
                            <?php echo number_format($r['Net_Flow']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:#f1f1f1; font-size: 1.1em; font-weight: bold;">
                    <td>Total</td>
                    <td><?php echo number_format($total_inflow); ?></td>
                    <td><?php echo number_format($total_purchases); ?></td>
                    <td><?php echo number_format($total_expenses); ?></td>
                    <td style="color: <?php echo $grand_total >= 0 ? '#27ae60' : '#c0392b'; ?>;">
                        <?php echo number_format($grand_total); ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($type == 'daily_sales_summary'): ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Total Sell</th>
                    <th>Total Due Generated</th>
                    <th>Total Collected</th>
                </tr>
                <?php
                $ts = 0;
                $td = 0;
                $tc = 0;
                foreach ($data as $r):
                    $ts += $r['Total_Sell'];
                    $td += $r['Total_Due_Generated'];
                    $tc += $r['Total_Collected'];
                    ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($r['Date'])); ?></td>
                        <td style="font-weight:bold;"><?php echo number_format($r['Total_Sell']); ?></td>
                        <td style="color:red;"><?php echo number_format($r['Total_Due_Generated']); ?></td>
                        <td style="color:green; font-weight:bold;"><?php echo number_format($r['Total_Collected']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:#f1f1f1; font-weight:bold;">
                    <td>Total</td>
                    <td><?php echo number_format($ts); ?></td>
                    <td style="color:red;"><?php echo number_format($td); ?></td>
                    <td style="color:green;"><?php echo number_format($tc); ?></td>
                </tr>
            </table>
        <?php endif; ?>

        <?php if ($type == 'detailed_dues_statement'): ?>
            <?php foreach ($data as $party_id => $rows): ?>
                <div style="margin-bottom: 40px; background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
                    <h3 style="margin-top:0; border-bottom:2px solid #eee; padding-bottom:10px; color:#2c3e50;">
                        <?php echo htmlspecialchars($rows[0]['Party_Name'] ?: 'Unknown Customer'); ?>
                    </h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Product Item</th>
                                <th>Quantity (Bags)</th>
                                <th>Payment</th>
                                <th>Org. Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($r['Date'])); ?></td>
                                    <td><?php echo $r['Product_Name']; ?></td>
                                    <td><?php echo $r['Quantity_In_Bags']; ?></td>
                                    <td><?php echo number_format($r['Cash_Payment']); ?></td>
                                    <td style="color:red; font-weight:bold;"><?php echo number_format($r['Due_Cash']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (empty($data)): ?>
                <p style="text-align:center; padding:20px; color:#999;">No due transactions found for this period.</p>
            <?php endif; ?>
        <?php endif; ?>


        <?php if ($type == 'lifetime_inventory'): ?>
            <table>
                <thead>
                    <tr>
                        <th rowspan="2">Product Name</th>
                        <th colspan="3" style="background: #e8f5e9; color: #2e7d32;">Purchases (Lifetime)</th>
                        <th colspan="3" style="background: #e3f2fd; color: #1565c0;">Sales (Lifetime)</th>
                    </tr>
                    <tr>
                        <th style="background: #e8f5e9;">Total Bags</th>
                        <th style="background: #e8f5e9;">Total KG</th>
                        <th style="background: #e8f5e9;">Avg Price/Bag</th>
                        <th style="background: #e3f2fd;">Total Bags</th>
                        <th style="background: #e3f2fd;">Total KG</th>
                        <th style="background: #e3f2fd;">Avg Price/Bag</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grand_purchased_bags = 0;
                    $grand_purchased_kg = 0;
                    $grand_purchased_cost = 0;
                    $grand_sold_bags = 0;
                    $grand_sold_kg = 0;
                    $grand_sold_revenue = 0;
                    $grand_stock_bags = 0;
                    $grand_stock_kg = 0;

                    foreach ($data as $r):
                        $purchased_kg = $r['Total_Purchased_Bags'] * $r['KGs_per_Bag'];
                        $sold_kg = $r['Total_Sold_Bags'] * $r['KGs_per_Bag'];

                        $grand_purchased_bags += $r['Total_Purchased_Bags'];
                        $grand_purchased_kg += $purchased_kg;
                        $grand_purchased_cost += $r['Total_Purchase_Cost'];
                        $grand_sold_bags += $r['Total_Sold_Bags'];
                        $grand_sold_kg += $sold_kg;
                        $grand_sold_revenue += $r['Total_Sales_Revenue'];
                        $grand_stock_bags += $r['Remaining_Stock'];
                        $grand_stock_kg += $r['Remaining_Stock_KG'];
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['Product_Name']); ?></strong></td>
                            <td style="background: #f1f8f4;"><?php echo number_format($r['Total_Purchased_Bags']); ?></td>
                            <td style="background: #f1f8f4;"><?php echo number_format($purchased_kg, 2); ?></td>
                            <td style="background: #f1f8f4;"><?php echo number_format($r['Avg_Purchase_Price'], 2); ?></td>
                            <td style="background: #f1f8fe;"><?php echo number_format($r['Total_Sold_Bags']); ?></td>
                            <td style="background: #f1f8fe;"><?php echo number_format($sold_kg, 2); ?></td>
                            <td style="background: #f1f8fe;"><?php echo number_format($r['Avg_Selling_Price'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold; font-size: 1.05em;">
                        <td>GRAND TOTAL</td>
                        <td style="background: #e8f5e9;"><?php echo number_format($grand_purchased_bags); ?></td>
                        <td style="background: #e8f5e9;"><?php echo number_format($grand_purchased_kg, 2); ?></td>
                        <td style="background: #e8f5e9;">
                            <?php echo number_format($grand_purchased_bags > 0 ? $grand_purchased_cost / $grand_purchased_bags : 0, 2); ?>
                        </td>
                        <td style="background: #e3f2fd;"><?php echo number_format($grand_sold_bags); ?></td>
                        <td style="background: #e3f2fd;"><?php echo number_format($grand_sold_kg, 2); ?></td>
                        <td style="background: #e3f2fd;">
                            <?php echo number_format($grand_sold_bags > 0 ? $grand_sold_revenue / $grand_sold_bags : 0, 2); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>

            <div class="summary-box" style="margin-top: 30px;">
                <div class="s-card" style="border-top: 4px solid #2e7d32;">
                    <h3>Total Purchased</h3>
                    <p><?php echo number_format($grand_purchased_bags); ?> Bags</p>
                    <p style="font-size: 14px; color: #666; margin-top: 5px;">
                        <?php echo number_format($grand_purchased_kg, 2); ?> KG
                    </p>
                </div>
                <div class="s-card" style="border-top: 4px solid #1565c0;">
                    <h3>Total Sold</h3>
                    <p><?php echo number_format($grand_sold_bags); ?> Bags</p>
                    <p style="font-size: 14px; color: #666; margin-top: 5px;">
                        <?php echo number_format($grand_sold_kg, 2); ?> KG
                    </p>
                </div>
                <div class="s-card" style="border-top: 4px solid #8e24aa;">
                    <h3>Total Products</h3>
                    <p><?php echo count($data); ?></p>
                    <p style="font-size: 14px; color: #666; margin-top: 5px;">
                        Different Items
                    </p>
                </div>
            </div>
        <?php endif; ?>



        <div style="margin-top:40px; text-align:center; color:#999; font-size:12px;">
            Generated using ImportTrackDB on <?php echo date('Y-m-d H:i'); ?>
        </div>
    </div>
</body>

</html>