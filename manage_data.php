<?php
session_start();
include "db_conn.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$tab = $_GET['tab'] ?? 'products';
$filter_date = $_GET['filter_date'] ?? date('Y-m-d');
$msg = "";
$err = "";

$confirm_modal = null;
if (isset($_POST['init_delete_product']))
    $confirm_modal = ['action' => 'confirm_delete_product', 'id' => $_POST['id'], 'msg' => 'Delete this Product?'];
if (isset($_POST['init_delete_party']))
    $confirm_modal = ['action' => 'confirm_delete_party', 'id' => $_POST['id'], 'msg' => 'Delete this Party?'];
if (isset($_POST['init_delete_pay']))
    $confirm_modal = ['action' => 'confirm_delete_pay', 'id' => $_POST['id'], 'msg' => 'Delete this Payment Method?'];
if (isset($_POST['init_delete_exp']))
    $confirm_modal = ['action' => 'confirm_delete_exp', 'id' => $_POST['id'], 'msg' => 'Delete this Expense Head?'];
if (isset($_POST['init_delete_purchase']))
    $confirm_modal = ['action' => 'confirm_delete_purchase', 'id' => $_POST['id'], 'msg' => 'Delete this Purchase?'];
if (isset($_POST['init_delete_sale']))
    $confirm_modal = ['action' => 'confirm_delete_sale', 'id' => $_POST['id'], 'msg' => 'Delete this Sale?'];
if (isset($_POST['init_delete_daily_exp']))
    $confirm_modal = ['action' => 'confirm_delete_daily_exp', 'id' => $_POST['id'], 'msg' => 'Delete this Expense Entry?'];
if (isset($_POST['init_delete_due_payment']))
    $confirm_modal = ['action' => 'confirm_delete_due_payment', 'id' => $_POST['pay_id'], 'msg' => 'Delete this Payment Record?'];


if (isset($_POST['add_product'])) {
    $name = trim($_POST['product_name']);
    $kg_ratio = floatval($_POST['kg_ratio']);
    if (!empty($name)) {
        $conn->query("INSERT INTO product_list (Product_Name, KGs_per_Bag) VALUES ('$name', $kg_ratio)");
        $msg = "Product added.";
    }
}
if (isset($_POST['confirm_delete_product'])) {
    $id = $_POST['id'];
    $chk = $conn->query("SELECT Product_ID FROM purchase_statement WHERE Product_ID=$id UNION SELECT Product_ID FROM daily_sales_transaction WHERE Product_ID=$id");
    if ($chk->num_rows > 0)
        $err = "Cannot delete: Product has transactions.";
    else {
        $conn->query("DELETE FROM product_list WHERE Product_ID=$id");
        $msg = "Product deleted.";
    }
}
if (isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $kg_ratio = floatval($_POST['kg_ratio']);
    $conn->query("UPDATE product_list SET Product_Name='$name', KGs_per_Bag=$kg_ratio WHERE Product_ID=$id");
    $msg = "Product updated.";
}

if (isset($_POST['add_party'])) {
    $name = trim($_POST['party_name']);
    $type = $_POST['party_type'];
    if (!empty($name)) {
        $conn->query("INSERT INTO party_list (Party_Name, Party_Type) VALUES ('$name', '$type')");
        $msg = "Party added.";
    }
}
if (isset($_POST['confirm_delete_party'])) {
    $id = $_POST['id'];
    $chk_pur = $conn->query("SELECT Purchase_No FROM purchase_statement WHERE Party_ID=$id");
    $chk_sal = $conn->query("SELECT isbn FROM daily_sales_transaction WHERE Party_ID=$id");

    if ($chk_pur->num_rows > 0 || $chk_sal->num_rows > 0) {
        $err = "Cannot delete: Party has transactions.";
    } else {
        $conn->query("DELETE FROM party_list WHERE Party_ID=$id");
        $msg = "Party deleted.";
    }
}
if (isset($_POST['update_party'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $conn->query("UPDATE party_list SET Party_Name='$name' WHERE Party_ID=$id");
    $msg = "Party names updated.";
}

if (isset($_POST['add_pay'])) {
    $name = trim($_POST['method_name']);
    if (!empty($name)) {
        $conn->query("INSERT INTO payment_method (Method_Name) VALUES ('$name')");
        $msg = "Payment Method added.";
    }
}
if (isset($_POST['confirm_delete_pay'])) {
    $id = $_POST['id'];
    $chk_pur = $conn->query("SELECT Purchase_No FROM purchase_statement WHERE Method_ID=$id");
    $chk_sal = $conn->query("SELECT isbn FROM daily_sales_transaction WHERE Method_ID=$id");
    $chk_exp = $conn->query("SELECT id FROM daily_expense WHERE Method_ID=$id");

    if ($chk_pur->num_rows > 0 || $chk_sal->num_rows > 0 || $chk_exp->num_rows > 0) {
        $err = "Cannot delete: Payment Method is in use.";
    } else {
        $conn->query("DELETE FROM payment_method WHERE Method_ID=$id");
        $msg = "Payment Method deleted.";
    }
}

if (isset($_POST['add_exp'])) {
    $title = trim($_POST['expense_title']);
    if (!empty($title)) {
        $conn->query("INSERT INTO expense_head (Expense_Title) VALUES ('$title')");
        $msg = "Expense Head added.";
    }
}
if (isset($_POST['confirm_delete_exp'])) {
    $id = $_POST['id'];
    $chk_exp = $conn->query("SELECT id FROM daily_expense WHERE Expense_ID=$id");

    if ($chk_exp->num_rows > 0) {
        $err = "Cannot delete: Expense Head is in use.";
    } else {
        $conn->query("DELETE FROM expense_head WHERE Expense_ID=$id");
        $msg = "Expense Head deleted.";
    }
}

if (isset($_POST['add_purchase'])) {
    $date = $_POST['date'];
    $party_id = $_POST['party_id'];
    $prod_id = $_POST['product_id'];
    $qty = $_POST['qty'];
    $cost = $_POST['cost'];

    $ptype = $conn->query("SELECT Party_Type FROM party_list WHERE Party_ID=$party_id")->fetch_assoc()['Party_Type'];
    if ($ptype == 'Customer') {
        $err = "Invalid Party: Cannot purchase from a Customer (Only Suppliers/Both allowed).";
    } else {
        $pay_id = $_POST['payment_id'] ?? 0;
        $conn->query("INSERT INTO purchase_statement (Party_ID, Product_ID, Cost, Quantity_In_Bags, Date, Method_ID) VALUES ($party_id, $prod_id, $cost, $qty, '$date', $pay_id)");
        $msg = "Purchase added. Stock updated.";
    }
}
if (isset($_POST['update_purchase'])) {
    $id = $_POST['id'];
    $cost = $_POST['cost'];
    $qty = $_POST['qty'];

    $pay_id = $_POST['payment_id'] ?? 0;
    $conn->query("UPDATE purchase_statement SET Cost=$cost, Quantity_In_Bags=$qty, Method_ID=$pay_id WHERE Purchase_No=$id");
    $msg = "Purchase updated.";
}
if (isset($_POST['confirm_delete_purchase'])) {
    $id = $_POST['id'];
    $pur_data = $conn->query("SELECT Product_ID, Quantity_In_Bags FROM purchase_statement WHERE Purchase_No = $id")->fetch_assoc();
    $prod_id = $pur_data['Product_ID'];
    $del_qty = $pur_data['Quantity_In_Bags'];

    $q_pur = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM purchase_statement WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;
    $q_sal = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM daily_sales_transaction WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;

    $remaining_purchased = $q_pur - $del_qty;

    if ($remaining_purchased >= $q_sal) {
        $conn->query("DELETE FROM purchase_statement WHERE Purchase_No=$id");
        $msg = "Purchase deleted.";
    } else {
        $err = "Cannot delete: This stock has already been sold! (Sold: $q_sal > Remaining: $remaining_purchased)";
    }
}

if (isset($_POST['add_sale'])) {
    $date = $_POST['date'];
    $party_id = $_POST['party_id'];
    $prod_id = $_POST['product_id'];
    $qty = $_POST['qty'];
    $cash = floatval($_POST['cash'] ?? 0);
    $due = floatval($_POST['due'] ?? 0);

    $ptype = $conn->query("SELECT Party_Type FROM party_list WHERE Party_ID=$party_id")->fetch_assoc()['Party_Type'];
    if ($ptype == 'Supplier') {
        $err = "Invalid Party: Cannot sell to a Supplier (Only Customers/Both allowed).";
    } else {

        $q_pur = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM purchase_statement WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;
        $q_sal = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM daily_sales_transaction WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;

        if ($qty <= ($q_pur - $q_sal)) {
            $pay_id = $_POST['payment_id'] ?? 0;
            $conn->query("INSERT INTO daily_sales_transaction (Cash_Payment, Due_Cash, Quantity_In_Bags, Date, Party_ID, Product_ID, Method_ID) VALUES ($cash, $due, $qty, '$date', $party_id, $prod_id, $pay_id)");
            $msg = "Sale added. Stock updated.";

            $remaining_stock = ($q_pur - $q_sal) - $qty;
            if ($remaining_stock <= 10) {
                $p_name = $conn->query("SELECT Product_Name FROM product_list WHERE Product_ID=$prod_id")->fetch_assoc()['Product_Name'];
                $_SESSION['low_stock_alert'] = "⚠️ <strong>Low Stock Alert!</strong><br>Product: <strong>$p_name</strong><br>Remaining Stock: $remaining_stock Bags";
            }
        } else {
            $err = "Insufficient stock!";
        }
    }
}
if (isset($_POST['update_sale'])) {
    $id = $_POST['id'];
    $qty = $_POST['qty'];

    $sale_data = $conn->query("SELECT Product_ID, Quantity_In_Bags FROM daily_sales_transaction WHERE isbn = $id")->fetch_assoc();
    $prod_id = $sale_data['Product_ID'];
    $old_qty = $sale_data['Quantity_In_Bags'];

    $q_pur = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM purchase_statement WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;
    $q_sal = $conn->query("SELECT SUM(Quantity_In_Bags) as t FROM daily_sales_transaction WHERE Product_ID=$prod_id")->fetch_assoc()['t'] ?? 0;

    $available_stock = ($q_pur - $q_sal) + $old_qty;

    if ($qty <= $available_stock) {
        $cash = $_POST['paid'];
        $due = $_POST['due'];
        $pay_id = $_POST['payment_id'] ?? 0;
        $conn->query("UPDATE daily_sales_transaction SET Quantity_In_Bags=$qty, Cash_Payment=$cash, Due_Cash=$due, Method_ID=$pay_id WHERE isbn=$id");
        $msg = "Sale updated.";
    } else {
        $err = "Cannot update: Insufficient stock! Available: $available_stock Bags";
    }
}
if (isset($_POST['confirm_delete_sale'])) {
    $id = $_POST['id'];
    $conn->query("DELETE FROM daily_sales_transaction WHERE isbn=$id");
    $msg = "Sale deleted.";
}

if (isset($_POST['add_daily_exp'])) {
    $date = $_POST['date'];
    $exp_id = $_POST['expense_id'];
    $amount = $_POST['amount'];
    $desc = $_POST['desc'];
    $method_id = $_POST['payment_id'] ?? 0;
    $conn->query("INSERT INTO daily_expense (Date, Expense_ID, Amount, Description, Method_ID) VALUES ('$date', $exp_id, $amount, '$desc', $method_id)");
    $msg = "Daily Expense recorded.";
}
if (isset($_POST['confirm_delete_daily_exp'])) {
    $id = $_POST['id'];
    $conn->query("DELETE FROM daily_expense WHERE id=$id");
    $msg = "Entry deleted.";
}
if (isset($_POST['update_daily_exp'])) {
    $id = $_POST['id'];
    $amount = $_POST['amount'];
    $method_id = $_POST['payment_id'] ?? 0;
    $conn->query("UPDATE daily_expense SET Amount=$amount, Method_ID=$method_id WHERE id=$id");
    $msg = "Daily Expense updated.";
}

if (isset($_POST['collect_bulk_due'])) {
    $party_id = $_POST['party_id'];
    $amount_collected = floatval($_POST['amount']);
    $date = date('Y-m-d');

    if ($amount_collected > 0) {
        $conn->query("INSERT INTO due_payments (isbn, Party_ID, Amount, Date) VALUES (0, $party_id, $amount_collected, '$date')");
        $msg = "TK " . number_format($amount_collected) . " collected successfully.";
    }
}

if (isset($_POST['collect_single_due'])) {
    $isbn = $_POST['isbn'];
    $amount = floatval($_POST['amount']);
    $date = date('Y-m-d');

    if ($amount > 0) {
        $sale_info = $conn->query("SELECT Party_ID FROM daily_sales_transaction WHERE isbn=$isbn")->fetch_assoc();
        $party_id = $sale_info['Party_ID'];

        $conn->query("INSERT INTO due_payments (isbn, Party_ID, Amount, Date) VALUES ($isbn, $party_id, $amount, '$date')");
        $msg = "TK " . number_format($amount) . " collected.";
    }
}

if (isset($_POST['full_paid_single'])) {
    $isbn = $_POST['isbn'];
    $date = date('Y-m-d');

    $sale = $conn->query("
        SELECT dt.isbn, dt.Party_ID, (dt.Due_Cash - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.isbn = dt.isbn), 0)) as Remaining 
        FROM daily_sales_transaction dt 
        WHERE isbn=$isbn
    ")->fetch_assoc();

    $remaining = $sale['Remaining'];
    $party_id = $sale['Party_ID'];

    if ($remaining > 0) {
        $conn->query("INSERT INTO due_payments (isbn, Party_ID, Amount, Date) VALUES ($isbn, $party_id, $remaining, '$date')");
        $msg = "Sale marked as Fully Paid. Amount TK " . number_format($remaining) . " recorded.";
    }
}

if (isset($_POST['full_paid_bulk'])) {
    $party_id = $_POST['party_id'];
    $date = date('Y-m-d');

    $res = $conn->query("
        SELECT (SUM(dt.Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Party_ID = $party_id), 0)) as TotalRemaining 
        FROM daily_sales_transaction dt 
        WHERE dt.Party_ID = $party_id
    ");
    $row = $res->fetch_assoc();
    $total_remaining = $row['TotalRemaining'] ?? 0;

    if ($total_remaining > 0) {
        $conn->query("INSERT INTO due_payments (isbn, Party_ID, Amount, Date) VALUES (0, $party_id, $total_remaining, '$date')");
        $msg = "All dues cleared! Total TK " . number_format($total_remaining) . " recorded.";
    } else {
        $msg = "No dues remaining to collect.";
    }
}

if (isset($_POST['update_due_payment'])) {
    $pay_id = $_POST['pay_id'];
    $new_amount = floatval($_POST['amount']);

    $old_pay = $conn->query("SELECT * FROM due_payments WHERE id=$pay_id")->fetch_assoc();
    $Party_ID = $old_pay['Party_ID'];
    $old_amount = $old_pay['Amount'];
    if ($Party_ID == 0 && $old_pay['isbn'] > 0) {
        $s = $conn->query("SELECT Party_ID FROM daily_sales_transaction WHERE isbn={$old_pay['isbn']}")->fetch_assoc();
        $Party_ID = $s['Party_ID'];
        $conn->query("UPDATE due_payments SET Party_ID=$Party_ID WHERE id=$pay_id");
    }

    $res = $conn->query("
        SELECT (SUM(dt.Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Party_ID = $Party_ID), 0)) as TotalRemaining 
        FROM daily_sales_transaction dt 
        WHERE dt.Party_ID = $Party_ID
    ");
    $row = $res->fetch_assoc();
    $current_pool_remaining = $row['TotalRemaining'] ?? 0;

    $max_possible = $current_pool_remaining + $old_amount;

    if ($new_amount <= $max_possible) {
        $conn->query("UPDATE due_payments SET Amount=$new_amount WHERE id=$pay_id");
        $msg = "Payment updated successfully.";
    } else {
        $err = "Updated amount exceeds total pending dues!";
    }
}

if (isset($_POST['confirm_delete_due_payment'])) {
    $pay_id = $_POST['pay_id'];

    $conn->query("DELETE FROM due_payments WHERE id=$pay_id");
    $msg = "Payment record deleted.";
}



$products = $conn->query("SELECT * FROM product_list ORDER BY Product_ID DESC");
$parties = $conn->query("SELECT * FROM party_list ORDER BY Party_ID DESC");
$payments = $conn->query("SELECT * FROM payment_method");
$expenses = $conn->query("SELECT * FROM expense_head");

$all_products = [];
while ($p = $products->fetch_assoc())
    $all_products[] = $p;
$products->data_seek(0);

$all_parties = [];
while ($p = $parties->fetch_assoc())
    $all_parties[] = $p;
$parties->data_seek(0);

if ($tab == 'purchases') {
    $purchases = $conn->query("SELECT ps.Purchase_No, ps.Date, ps.Quantity_In_Bags, ps.Cost, ps.Method_ID, pl.Party_Name, pr.Product_Name, pr.KGs_per_Bag, pm.Method_Name 
    FROM purchase_statement ps 
    JOIN product_list pr ON ps.Product_ID = pr.Product_ID 
    LEFT JOIN party_list pl ON ps.Party_ID = pl.Party_ID 
    LEFT JOIN payment_method pm ON ps.Method_ID = pm.Method_ID
    WHERE ps.Date = '$filter_date'
    ORDER BY ps.Purchase_No DESC");
}
if ($tab == 'sales') {
    $sales = $conn->query("SELECT dt.isbn, dt.Date, dt.Quantity_In_Bags, dt.Cash_Payment, dt.Due_Cash, dt.Method_ID, pl.Party_Name, pr.Product_Name, pr.KGs_per_Bag, pm.Method_Name 
    FROM daily_sales_transaction dt 
    JOIN product_list pr ON dt.Product_ID = pr.Product_ID 
    LEFT JOIN party_list pl ON dt.Party_ID = pl.Party_ID 
    LEFT JOIN payment_method pm ON dt.Method_ID = pm.Method_ID
    WHERE dt.Date = '$filter_date'
    ORDER BY dt.isbn DESC");
}
if ($tab == 'daily_expenses') {
    $daily_expenses = $conn->query("SELECT de.*, eh.Expense_Title, pm.Method_Name 
    FROM daily_expense de 
    JOIN expense_head eh ON de.Expense_ID = eh.Expense_ID 
    LEFT JOIN payment_method pm ON de.Method_ID = pm.Method_ID
    WHERE de.Date = '$filter_date'
    ORDER BY de.id DESC");
}

if ($tab == 'due_collection') {
    $customer_dues = $conn->query("
        SELECT pl.Party_ID, pl.Party_Name, 
        (SUM(dt.Due_Cash) - IFNULL((SELECT SUM(Amount) FROM due_payments dp WHERE dp.Party_ID = pl.Party_ID), 0)) as TotalDue 
        FROM daily_sales_transaction dt 
        JOIN party_list pl ON dt.Party_ID = pl.Party_ID 
        GROUP BY dt.Party_ID 
        HAVING TotalDue >= 0 AND SUM(dt.Due_Cash) > 0
        ORDER BY pl.Party_Name ASC
    ");

}


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Data - ImportTrackDB</title>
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

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 16px;
            word-wrap: break-word;
        }

        .data-table {
            table-layout: fixed;
            width: 100%;
        }

        .pur-table th:nth-child(1) {
            width: 18%;
        }

        .pur-table th:nth-child(2) {
            width: 12%;
        }

        .pur-table th:nth-child(3) {
            width: 10%;
        }

        .pur-table th:nth-child(4) {
            width: 10%;
        }

        .pur-table th:nth-child(5) {
            width: 15%;
        }

        .pur-table th:nth-child(6) {
            width: 15%;
        }

        .pur-table th:nth-child(7) {
            width: 20%;
        }


        .sal-table th:nth-child(1) {
            width: 18%;
        }

        .sal-table th:nth-child(2) {
            width: 12%;
        }

        .sal-table th:nth-child(3) {
            width: 8%;
        }

        .sal-table th:nth-child(4) {
            width: 10%;
        }

        .sal-table th:nth-child(5) {
            width: 12%;
        }

        .sal-table th:nth-child(6) {
            width: 12%;
        }

        .sal-table th:nth-child(7) {
            width: 12%;
        }

        .sal-table th:nth-child(8) {
            width: 16%;
        }


        .tabs {
            display: flex;
            flex-wrap: wrap;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }

        .tab {
            padding: 10px 15px;
            text-decoration: none;
            color: #666;
            font-weight: bold;
            border-bottom: 3px solid transparent;
            margin-right: 5px;
        }

        .tab:hover {
            background: #f9f9f9;
        }

        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: #eef2ff;
        }

        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 15px;
            font-size: 16px;
        }

        .data-table th,
        .data-table td {
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #eee;
        }

        .data-table th {
            background: #f1f1f1;
        }

        .form-inline {
            display: flex;
            gap: 10px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .form-group-sm {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 150px;
        }

        .form-group-sm label {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .form-group-sm input,
        .form-group-sm select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .btn-sm {
            padding: 5px 8px;
            font-size: 12px;
        }

        .btn-add {
            padding: 12px 25px;
            font-size: 16px;
            margin-bottom: 0;
            white-space: nowrap;
            width: auto;
            flex: 0;
        }

        .input-large {
            padding: 12px !important;
            font-size: 16px !important;
            flex: 3;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-update {
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        html {
            overflow-y: scroll;
        }
    </style>
</head>

<body>
    <div class="page-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <h2 style="text-align: center; justify-content: center; margin-bottom: 30px;"><i class="fas fa-database"></i>
            Manage Data & Transactions</h2>

        <?php if ($confirm_modal): ?>
            <div
                style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 99999; display: flex; justify-content: center; align-items: center;">
                <div
                    style="background: white; padding: 30px; border-radius: 15px; text-align: center; max-width: 400px; box-shadow: 0 5px 30px rgba(0,0,0,0.3); border-top: 10px solid #f39c12;">
                    <i class="fas fa-question-circle" style="font-size: 50px; color: #f39c12; margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 15px; color: #333;">Confirmation Needed</h3>
                    <p style="font-size: 18px; color: #666; margin-bottom: 25px;"><?php echo $confirm_modal['msg']; ?></p>
                    <div style="display:flex; gap:10px; justify-content:center;">
                        <form method="post" action="?tab=<?php echo $tab; ?>#data-section">
                            <input type="hidden"
                                name="<?php echo ($confirm_modal['action'] == 'confirm_delete_due_payment' ? 'pay_id' : 'id'); ?>"
                                value="<?php echo $confirm_modal['id']; ?>">
                            <button type="submit" name="<?php echo $confirm_modal['action']; ?>"
                                style="background: #e74c3c; color: white; border: none; padding: 10px 25px; font-size: 16px; border-radius: 5px; cursor: pointer;">Yes,
                                Delete</button>
                        </form>
                        <a href="?tab=<?php echo $tab; ?>&cancel=true#data-section"
                            style="background: #95a5a6; color: white; border: none; padding: 10px 25px; font-size: 16px; border-radius: 5px; cursor: pointer; text-decoration:none; display:inline-block;">Cancel</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['low_stock_alert'])): ?>
            <div id="lowStockModal"
                style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 99999; display: flex; justify-content: center; align-items: center;">
                <div
                    style="background: white; padding: 30px; border-radius: 15px; text-align: center; max-width: 400px; box-shadow: 0 5px 30px rgba(0,0,0,0.3); border-top: 10px solid #e74c3c;">
                    <i class="fas fa-exclamation-circle" style="font-size: 50px; color: #e74c3c; margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 15px; color: #c0392b;">Action Required!</h3>
                    <p style="font-size: 18px; line-height: 1.5; color: #333; margin-bottom: 25px;">
                        <?php echo $_SESSION['low_stock_alert']; ?>
                    </p>
                    <a href="?tab=<?php echo $tab; ?>"
                        style="background: #333; color: white; border: none; padding: 10px 25px; font-size: 16px; border-radius: 5px; cursor: pointer; text-decoration:none; display:inline-block;">Acknowledge</a>
                </div>
            </div>
            <?php unset($_SESSION['low_stock_alert']); ?>
        <?php endif; ?>

        <?php if ($msg)
            echo "<div style='color:green; margin-bottom:10px; font-weight:bold; padding:10px; border:1px solid green; background:#e8f5e9; border-radius:5px;'>$msg</div>"; ?>
        <?php if ($err)
            echo "<div style='color: white; background: #e74c3c; padding: 20px; border-radius: 8px; margin-bottom: 20px; font-size: 24px; font-weight: bold; text-align: center; box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4); border: 2px solid #c0392b;'>
            <i class='fas fa-exclamation-triangle' style='font-size: 32px; margin-right: 10px;'></i> $err
        </div>"; ?>

        <div class="tabs">
            <a href="?tab=products" class="tab <?php echo $tab == 'products' ? 'active' : ''; ?>">Products</a>
            <a href="?tab=parties" class="tab <?php echo $tab == 'parties' ? 'active' : ''; ?>">Parties</a>
            <a href="?tab=payments" class="tab <?php echo $tab == 'payments' ? 'active' : ''; ?>">Payment Methods</a>
            <a href="?tab=expenses" class="tab <?php echo $tab == 'expenses' ? 'active' : ''; ?>">Expense Heads</a>
            <a href="?tab=purchases" class="tab <?php echo $tab == 'purchases' ? 'active' : ''; ?>"
                style="color: #e67e22;">Purchases (Add/Edit)</a>
            <a href="?tab=sales" class="tab <?php echo $tab == 'sales' ? 'active' : ''; ?>"
                style="color: #27ae60;">Sales (Add/Edit)</a>
            <a href="?tab=daily_expenses" class="tab <?php echo $tab == 'daily_expenses' ? 'active' : ''; ?>"
                style="color: #c0392b;">Expenses (Add/Edit)</a>
            <a href="?tab=due_collection" class="tab <?php echo $tab == 'due_collection' ? 'active' : ''; ?>"
                style="color: #8e44ad;">Due Collection</a>
        </div>

        <div id="data-section" style="margin-top: 20px;"></div>

        <?php if ($tab == 'products'): ?>
            <form method="post" action="?tab=<?php echo $tab; ?>#data-section" class="form-inline"
                style="align-items: flex-end;">
                <div class="form-group-sm" style="flex: 2;">
                    <label>Product Name</label>
                    <input type="text" name="product_name" class="input-large" placeholder="Enter Product Name..." required>
                </div>
                <div class="form-group-sm" style="flex: 1;">
                    <label>KG per Bag</label>
                    <input type="number" step="0.01" name="kg_ratio" class="input-large" placeholder="e.g. 50" required>
                </div>
                <button type="submit" name="add_product" class="btn btn-primary btn-add">Add</button>
            </form>
            <table class="data-table">
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>KG per Bag</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($all_products as $row): ?>
                    <tr>
                        <td>
                            <?php echo $row['Product_ID']; ?>
                        </td>
                        <td>
                            <form id="update-form-<?php echo $row['Product_ID']; ?>" method="post"
                                action="?tab=<?php echo $tab; ?>#data-section">
                                <input type="hidden" name="id" value="<?php echo $row['Product_ID']; ?>">
                            </form>
                            <input type="text" name="name" form="update-form-<?php echo $row['Product_ID']; ?>"
                                value="<?php echo htmlspecialchars($row['Product_Name']); ?>" style="width:100%; padding:5px;">
                        </td>
                        <td>
                            <input type="number" step="0.01" name="kg_ratio"
                                form="update-form-<?php echo $row['Product_ID']; ?>" value="<?php echo $row['KGs_per_Bag']; ?>"
                                style="width:100%; padding:5px;">
                        </td>
                        <td style="display:flex; gap:5px;">
                            <button type="submit" name="update_product" form="update-form-<?php echo $row['Product_ID']; ?>"
                                class="btn-sm btn-update">Update</button>
                            <form method="post" action="?tab=<?php echo $tab; ?>#data-section">
                                <input type="hidden" name="id" value="<?php echo $row['Product_ID']; ?>">
                                <button type="submit" name="init_delete_product" class="btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($tab == 'parties'): ?>
            <form method="post" class="form-inline" style="align-items: flex-end;">
                <div class="form-group-sm" style="flex: 2;">
                    <label>Party Name</label>
                    <input type="text" name="party_name" class="input-large" placeholder="Enter Party Name..." required>
                </div>
                <div class="form-group-sm" style="flex: 1;">
                    <label>Party Type</label>
                    <select name="party_type" class="input-large">
                        <option value="Customer">Customer</option>
                        <option value="Supplier">Supplier</option>
                        <option value="Both">Both</option>
                    </select>
                </div>
                <button type="submit" name="add_party" class="btn btn-primary btn-add">Add</button>
            </form>
            <table class="data-table">
                <tr>
                    <th>ID</th>
                    <th>Party Name</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($all_parties as $row): ?>
                    <tr>
                        <td>
                            <?php echo $row['Party_ID']; ?>
                        </td>
                        <td>
                            <form method="post" action="?tab=<?php echo $tab; ?>#data-section" style="display:flex; gap:5px;">
                                <input type="hidden" name="id" value="<?php echo $row['Party_ID']; ?>">
                                <input type="text" name="name" value="<?php echo htmlspecialchars($row['Party_Name']); ?>"
                                    style="flex:2; padding:5px;">
                                <button type="submit" name="update_party" class="btn-sm btn-update">Update</button>
                            </form>
                        </td>
                        <td>
                            <?php echo $row['Party_Type']; ?>
                        </td>
                        <td>
                            <form method="post" action="?tab=<?php echo $tab; ?>#data-section">
                                <input type="hidden" name="id" value="<?php echo $row['Party_ID']; ?>">
                                <button type="submit" name="init_delete_party" class="btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($tab == 'purchases'): ?>
            <form method="get"
                style="background:#fff; padding:15px; border-radius:10px; margin-bottom:20px; box-shadow:0 2px 5px rgba(0,0,0,0.05); display:flex; gap:10px; align-items:center;">
                <input type="hidden" name="tab" value="purchases">
                <label style="font-weight:bold; color:#555;">📅 View Purchases for:</label>
                <input type="date" name="filter_date" value="<?php echo $filter_date; ?>" onchange="this.form.submit()"
                    style="padding:8px; border:1px solid #ddd; border-radius:5px;">
            </form>

            <form method="post" action="?tab=<?php echo $tab; ?>&filter_date=<?php echo $filter_date; ?>#data-section"
                class="form-inline" style="align-items: flex-end;">
                <div class="form-group-sm">
                    <label>Date</label>
                    <input type="date" name="date" class="input-large" value="<?php echo $filter_date; ?>" required>
                </div>
                <div class="form-group-sm" style="flex: 2;">
                    <label>Supplier Name</label>
                    <select name="party_id" class="input-large" required>
                        <option value="">Select Party...</option>
                        <?php foreach ($all_parties as $p)
                            if ($p['Party_Type'] != 'Customer')
                                echo "<option value='{$p['Party_ID']}'>{$p['Party_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 2;">
                    <label>Product Name</label>
                    <select name="product_id" class="input-large" required>
                        <option value="">Select Product...</option>
                        <?php foreach ($all_products as $p)
                            echo "<option value='{$p['Product_ID']}'>{$p['Product_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 1;"><label>Qty (Bags)</label><input type="number" name="qty"
                        class="input-large" required></div>

                <div class="form-group-sm" style="flex: 2;">
                    <label>Payment Method</label>
                    <select name="payment_id" class="input-large" required>
                        <option value="">Select Method...</option>
                        <?php foreach ($payments as $p)
                            echo "<option value='{$p['Method_ID']}'>{$p['Method_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 1;"><label>Total Cost</label><input type="number" name="cost"
                        class="input-large" required></div>
                <button type="submit" name="add_purchase" class="btn btn-primary btn-add">Add</button>
            </form>

            <?php
            $grouped_purchases = [];
            while ($row = $purchases->fetch_assoc()) {
                $grouped_purchases[$row['Date']][] = $row;
            }
            ?>

            <?php foreach ($grouped_purchases as $date => $daily_rows): ?>
                <div style="margin-bottom: 10px;">
                    <div
                        style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #e67e22; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                    </div>
                    <table class="data-table pur-table" style="margin-top:10px;">
                        <tr>
                            <th>Supplier</th>
                            <th>Product</th>
                            <th>Qty (Bags)</th>
                            <th>Qty (KG)</th>
                            <th>Payment</th>
                            <th>Cost</th>
                            <th>Actions</th>
                        </tr>
                        <?php foreach ($daily_rows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['Party_Name'] ?? 'N/A'); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['Product_Name']); ?></strong></td>
                                <td><input type="number" name="qty" value="<?php echo $row['Quantity_In_Bags']; ?>"
                                        form="form-pur-<?php echo $row['Purchase_No']; ?>" style="width:70px; padding:5px;"></td>
                                <td style="color:#666; font-size:14px;">
                                    <?php echo number_format($row['Quantity_In_Bags'] * $row['KGs_per_Bag'], 2); ?>
                                </td>

                                <td>
                                    <form method="post" id="form-pur-<?php echo $row['Purchase_No']; ?>"
                                        action="?tab=<?php echo $tab; ?>#data-section"
                                        style="display:flex; gap:5px; align-items:center;">
                                        <input type="hidden" name="id" value="<?php echo $row['Purchase_No']; ?>">
                                        <select name="payment_id" style="width:100px; padding:5px;">
                                            <?php
                                            $payments->data_seek(0);
                                            while ($p = $payments->fetch_assoc()) {
                                                $sel = ($p['Method_ID'] == $row['Method_ID']) ? 'selected' : '';
                                                echo "<option value='{$p['Method_ID']}' $sel>{$p['Method_Name']}</option>";
                                            }
                                            ?>
                                        </select>
                                </td>
                                <td>
                                    <input type="number" name="cost" value="<?php echo $row['Cost']; ?>"
                                        style="width:90px; padding:5px;">
                                </td>
                                <td>
                                    <button type="submit" name="update_purchase" class="btn-sm btn-update">Save</button>
                                    </form>
                                    <form method="post" action="?tab=<?php echo $tab; ?>#data-section"
                                        style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?php echo $row['Purchase_No']; ?>">
                                        <button type="submit" name="init_delete_purchase" class="btn-danger btn-sm">Del</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (empty($grouped_purchases)): ?>
                <p style="text-align:center; padding:20px; color:#999;">No purchases found.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($tab == 'sales'): ?>
            <form method="get"
                style="background:#fff; padding:15px; border-radius:10px; margin-bottom:20px; box-shadow:0 2px 5px rgba(0,0,0,0.05); display:flex; gap:10px; align-items:center;">
                <input type="hidden" name="tab" value="sales">
                <label style="font-weight:bold; color:#555;">📅 View Sales for:</label>
                <input type="date" name="filter_date" value="<?php echo $filter_date; ?>" onchange="this.form.submit()"
                    style="padding:8px; border:1px solid #ddd; border-radius:5px;">
            </form>

            <form method="post" action="?tab=<?php echo $tab; ?>&filter_date=<?php echo $filter_date; ?>#data-section"
                class="form-inline" style="align-items: flex-end;">
                <div class="form-group-sm">
                    <label>Date</label>
                    <input type="date" name="date" class="input-large" value="<?php echo $filter_date; ?>" required>
                </div>
                <div class="form-group-sm" style="flex: 2;">
                    <label>Customer Name</label>
                    <select name="party_id" class="input-large" required>
                        <option value="">Select Party...</option>
                        <?php foreach ($all_parties as $p)
                            if ($p['Party_Type'] != 'Supplier')
                                echo "<option value='{$p['Party_ID']}'>{$p['Party_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 2;">
                    <label>Product Name</label>
                    <select name="product_id" class="input-large" required>
                        <option value="">Select Product...</option>
                        <?php foreach ($all_products as $p)
                            echo "<option value='{$p['Product_ID']}'>{$p['Product_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 1;"><label>Qty (Bags)</label><input type="number" name="qty"
                        class="input-large" required></div>

                <div class="form-group-sm" style="flex: 2;">
                    <label>Payment Method</label>
                    <select name="payment_id" class="input-large" required>
                        <option value="">Select Method...</option>
                        <?php foreach ($payments as $p)
                            echo "<option value='{$p['Method_ID']}'>{$p['Method_Name']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group-sm" style="flex: 1;"><label>Paid</label><input type="number" name="cash"
                        class="input-large" required></div>
                <div class="form-group-sm" style="flex: 1;"><label>Due</label><input type="number" name="due"
                        class="input-large" placeholder="0"></div>
                <button type="submit" name="add_sale" class="btn btn-primary btn-add">Add</button>
            </form>

            <?php
            $grouped_sales = [];
            while ($row = $sales->fetch_assoc()) {
                $grouped_sales[$row['Date']][] = $row;
            }
            ?>

            <?php foreach ($grouped_sales as $date => $daily_rows): ?>
                <div style="margin-bottom: 10px;">
                    <div
                        style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #27ae60; display:flex; justify-content:space-between; align-items:center;">
                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                    </div>
                    <table class="data-table sal-table" style="margin-top:10px;">
                        <tr>
                            <th>Party</th>
                            <th>Product</th>
                            <th>Qty (Bags)</th>
                            <th>Qty (KG)</th>
                            <th>Payment</th>
                            <th>Paid</th>
                            <th>Due</th>
                            <th>Actions</th>
                        </tr>
                        <?php foreach ($daily_rows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['Party_Name'] ?? 'Walking Customer'); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['Product_Name']); ?></strong></td>
                                <td><input type="number" name="qty" value="<?php echo $row['Quantity_In_Bags']; ?>"
                                        form="form-sal-<?php echo $row['isbn']; ?>" style="width:70px; padding:5px;"></td>
                                <td style="color:#666; font-size:14px;">
                                    <?php echo number_format($row['Quantity_In_Bags'] * $row['KGs_per_Bag'], 2); ?>
                                </td>

                                <td>
                                    <form method="post" id="form-sal-<?php echo $row['isbn']; ?>"
                                        action="?tab=<?php echo $tab; ?>#data-section"
                                        style="display:flex; gap:5px; align-items:center;">
                                        <input type="hidden" name="id" value="<?php echo $row['isbn']; ?>">
                                        <select name="payment_id" style="width:100px; padding:5px;">
                                            <?php
                                            $payments->data_seek(0);
                                            while ($p = $payments->fetch_assoc()) {
                                                $sel = ($p['Method_ID'] == $row['Method_ID']) ? 'selected' : '';
                                                echo "<option value='{$p['Method_ID']}' $sel>{$p['Method_Name']}</option>";
                                            }
                                            ?>
                                        </select>
                                </td>
                                <td>
                                    <input type="number" name="paid" value="<?php echo $row['Cash_Payment']; ?>"
                                        style="width:90px; padding:5px;">
                                </td>
                                <td>
                                    <input type="number" name="due" value="<?php echo $row['Due_Cash']; ?>"
                                        style="width:90px; padding:5px;">
                                </td>
                                <td>
                                    <button type="submit" name="update_sale" class="btn-sm btn-update">Save</button>
                                    </form>
                                    <form method="post" action="?tab=<?php echo $tab; ?>#data-section"
                                        style="display:inline-block;">
                                        <input type="hidden" name="id" value="<?php echo $row['isbn']; ?>">
                                        <button type="submit" name="init_delete_sale" class="btn-danger btn-sm">Del</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                    </details>
                <?php endforeach; ?>
                <?php if (empty($grouped_sales)): ?>
                    <p style="text-align:center; padding:20px; color:#999;">No sales found for recent transactions.</p>
                <?php endif; ?>
            <?php endif; ?>



            <?php if ($tab == 'daily_expenses'): ?>
                <?php
                $exp_heads = [];
                $res = $conn->query("SELECT * FROM expense_head");
                while ($r = $res->fetch_assoc())
                    $exp_heads[] = $r;
                ?>
                <form method="get"
                    style="background:#fff; padding:15px; border-radius:10px; margin-bottom:20px; box-shadow:0 2px 5px rgba(0,0,0,0.05); display:flex; gap:10px; align-items:center;">
                    <input type="hidden" name="tab" value="daily_expenses">
                    <label style="font-weight:bold; color:#555;">📅 View Expenses for:</label>
                    <input type="date" name="filter_date" value="<?php echo $filter_date; ?>" onchange="this.form.submit()"
                        style="padding:8px; border:1px solid #ddd; border-radius:5px;">
                </form>

                <form method="post" action="?tab=<?php echo $tab; ?>&filter_date=<?php echo $filter_date; ?>#data-section"
                    class="form-inline" style="align-items: flex-end;">
                    <div class="form-group-sm"><label>Date</label><input type="date" name="date" class="input-large"
                            value="<?php echo $filter_date; ?>" required></div>
                    <div class="form-group-sm" style="flex: 2;">
                        <label>Expense Category</label>
                        <select name="expense_id" class="input-large" required>
                            <option value="">Select Head...</option>
                            <?php foreach ($exp_heads as $h)
                                echo "<option value='{$h['Expense_ID']}'>{$h['Expense_Title']}</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group-sm" style="flex: 1;">
                        <label>Amount</label>
                        <input type="number" name="amount" class="input-large" required>
                    </div>
                    <div class="form-group-sm" style="flex: 1;">
                        <label>Payment Method</label>
                        <select name="payment_id" class="input-large" required>
                            <option value="">Select Method...</option>
                            <?php
                            $payments->data_seek(0);
                            while ($p = $payments->fetch_assoc())
                                echo "<option value='{$p['Method_ID']}'>{$p['Method_Name']}</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group-sm" style="flex: 2;">
                        <label>Description</label>
                        <input type="text" name="desc" class="input-large" placeholder="Optional notes...">
                    </div>
                    <button type="submit" name="add_daily_exp" class="btn btn-primary btn-add">Add</button>
                </form>

                <?php
                $grouped_expenses = [];
                while ($row = $daily_expenses->fetch_assoc()) {
                    $grouped_expenses[$row['Date']][] = $row;
                }
                ?>

                <?php foreach ($grouped_expenses as $date => $daily_rows): ?>
                    <div style="margin-bottom: 10px;">
                        <div
                            style="background:#f1f1f1; padding:10px; margin:20px 0 0; border-radius:5px; font-weight:bold; border-left:5px solid #c0392b; display:flex; justify-content:space-between; align-items:center;">
                            <span><i class="fas fa-calendar-day"></i> <?php echo date('d M Y', strtotime($date)); ?></span>
                        </div>
                        <table class="data-table" style="margin-top:10px;">
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Payment</th>
                                <th>Amount</th>
                                <th>Actions</th>
                            </tr>
                            <?php foreach ($daily_rows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['Expense_Title']); ?></td>
                                    <td>
                                        <form method="post" action="?tab=<?php echo $tab; ?>#data-section"
                                            style="display:flex; gap:5px; align-items:center;">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <input type="text" name="desc"
                                                value="<?php echo htmlspecialchars($row['Description']); ?>"
                                                style="width:150px; padding:5px;">
                                    </td>
                                    <td>
                                        <select name="payment_id" style="width:100px; padding:5px;">
                                            <?php
                                            $payments->data_seek(0);
                                            while ($p = $payments->fetch_assoc()) {
                                                $sel = ($p['Method_ID'] == $row['Method_ID']) ? 'selected' : '';
                                                echo "<option value='{$p['Method_ID']}' $sel>{$p['Method_Name']}</option>";
                                            }
                                            ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="amount" value="<?php echo $row['Amount']; ?>"
                                            style="width:90px; padding:5px;">
                                    </td>
                                    <td>
                                        <button type="submit" name="update_daily_exp" class="btn-sm btn-update">Save</button>
                                        </form>
                                        <form method="post" action="?tab=<?php echo $tab; ?>#data-section"
                                            style="display:inline-block;">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" name="init_delete_daily_exp"
                                                class="btn-danger btn-sm">Del</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                        </details>
                    <?php endforeach; ?>
                    <?php if (empty($grouped_expenses)): ?>
                        <p style="text-align:center; padding:20px; color:#999;">No expenses recorded yet.</p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($tab == 'payments' || $tab == 'expenses'): ?>
                    <?php
                    if ($tab == 'payments') {
                        echo "<div style='margin-top:20px;'>
                        <form method='post' action='?tab={$tab}#data-section' class='form-inline' style='align-items: flex-end;'>
                            <div class='form-group-sm' style='flex: 2;'>
                                <label>Method Name</label>
                                <input type='text' name='method_name' class='input-large' placeholder='New Method...' required>
                            </div>
                            <button type='submit' name='add_pay' class='btn btn-primary btn-add'>Add</button>
                        </form>
                      </div>";
                        echo "<table class='data-table'><tr><th>ID</th><th>Name</th><th>Action</th></tr>";
                        while ($row = $payments->fetch_assoc()) {
                            echo "<tr><td>{$row['Method_ID']}</td><td>{$row['Method_Name']}</td><td><form method='post' action='?tab={$tab}#data-section'><input type='hidden' name='id' value='{$row['Method_ID']}'><button type='submit' name='init_delete_pay' class='btn-danger btn-sm'>Delete</button></form></td></tr>";
                        }
                        echo "</table>";
                    }
                    if ($tab == 'expenses') {
                        echo "<div style='margin-top:20px;'>
                        <form method='post' action='?tab={$tab}#data-section' class='form-inline' style='align-items: flex-end;'>
                            <div class='form-group-sm' style='flex: 2;'>
                                <label>Expense Title</label>
                                <input type='text' name='expense_title' class='input-large' placeholder='New Category...' required>
                            </div>
                            <button type='submit' name='add_exp' class='btn btn-primary btn-add'>Add</button>
                        </form>
                      </div>";
                        echo "<table class='data-table'><tr><th>ID</th><th>Title</th><th>Action</th></tr>";
                        while ($row = $expenses->fetch_assoc()) {
                            echo "<tr><td>{$row['Expense_ID']}</td><td>{$row['Expense_Title']}</td><td><form method='post' action='?tab={$tab}#data-section'><input type='hidden' name='id' value='{$row['Expense_ID']}'><button type='submit' name='init_delete_exp' class='btn-danger btn-sm'>Delete</button></form></td></tr>";
                        }
                        echo "</table>";
                    }
                    ?>
                <?php endif; ?>

                <?php if ($tab == 'due_collection'): ?>
                    <div
                        style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px; border-left: 5px solid #8e44ad;">
                        <h3 style="margin-top:0;"><i class="fas fa-users"></i> Customer Dues Summary</h3>
                        <table class="data-table" style="margin-top:0;">
                            <thead>
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Remaining</th>
                                    <th>History</th>
                                    <th>Amount Collected (TK)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $customer_dues->data_seek(0);
                                while ($row = $customer_dues->fetch_assoc()):
                                    $history = $conn->query("SELECT dp.*
                                                     FROM due_payments dp 
                                                     WHERE dp.Party_ID = {$row['Party_ID']} 
                                                     ORDER BY dp.Date DESC");
                                    ?>
                                    <tr id="party-<?php echo $row['Party_ID']; ?>">
                                        <td><?php echo htmlspecialchars($row['Party_Name']); ?></td>
                                        <td><strong style="color:#c0392b;">TK
                                                <?php echo number_format($row['TotalDue']); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($history->num_rows > 0): ?>
                                                <details>
                                                    <summary
                                                        style="cursor:pointer; color:#8e44ad; font-size:12px; font-weight:bold;">
                                                        <i class="fas fa-eye"></i> View Payments
                                                        (<?php echo $history->num_rows; ?>)
                                                    </summary>
                                                    <div
                                                        style="background:#f1f1f1; padding:10px; border-radius:5px; margin-top:5px; font-size:13px; max-height:200px; overflow-y:auto;">
                                                        <?php while ($h = $history->fetch_assoc()): ?>
                                                            <div
                                                                style="border-bottom:1px solid #ddd; padding:8px 0; display:flex; justify-content:space-between; align-items:center;">
                                                                <div style="flex:1;">
                                                                    <span
                                                                        style="font-weight:bold;"><?php echo date('d M Y', strtotime($h['Date'])); ?></span>
                                                                </div>
                                                                <form method="post"
                                                                    action="?tab=<?php echo $tab; ?>#party-<?php echo $row['Party_ID']; ?>"
                                                                    style="display:flex; gap:5px; align-items:center; margin-right:10px;">
                                                                    <input type="hidden" name="pay_id" value="<?php echo $h['id']; ?>">
                                                                    <input type="number" name="amount" step="0.01"
                                                                        value="<?php echo $h['Amount']; ?>"
                                                                        style="width:70px; padding:3px; border:1px solid #ddd; border-radius:3px;">
                                                                    <button type="submit" name="update_due_payment" class="btn-sm"
                                                                        style="background:#2980b9; color:white; border:none; padding:3px 6px; cursor:pointer;"
                                                                        title="Update"><i class="fas fa-save"></i></button>

                                                                    <button type="submit" name="init_delete_due_payment" class="btn-sm"
                                                                        style="background:#c0392b; color:white; border:none; padding:3px 6px; cursor:pointer;"
                                                                        title="Delete"><i class="fas fa-trash"></i></button>
                                                                </form>
                                                                <strong>TK <?php echo number_format($h['Amount']); ?></strong>
                                                            </div>
                                                        <?php endwhile; ?>
                                                    </div>
                                                </details>
                                            <?php else: ?>
                                                <span style="color:#aaa; font-size:12px;">No payments yet</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['TotalDue'] > 0): ?>
                                                <div style="display:flex; gap:5px; align-items:center;">
                                                    <form method="post"
                                                        action="?tab=<?php echo $tab; ?>#party-<?php echo $row['Party_ID']; ?>"
                                                        style="display:flex; gap:5px;">
                                                        <input type="hidden" name="party_id"
                                                            value="<?php echo $row['Party_ID']; ?>">
                                                        <input type="number" name="amount" step="0.01" min="0.01"
                                                            max="<?php echo $row['TotalDue']; ?>" placeholder="TK..."
                                                            style="width:100px; padding:5px; border:1px solid #8e44ad; border-radius:4px;"
                                                            required>
                                                        <button type="submit" name="collect_bulk_due" class="btn-sm"
                                                            style="background:#8e44ad; color:white; border:none; border-radius:4px; padding:5px 10px; cursor:pointer; height:32px;">Collect</button>
                                                    </form>
                                                    <form method="post"
                                                        action="?tab=<?php echo $tab; ?>#party-<?php echo $row['Party_ID']; ?>">
                                                        <input type="hidden" name="party_id"
                                                            value="<?php echo $row['Party_ID']; ?>">
                                                        <button type="submit" name="full_paid_bulk" class="btn-sm"
                                                            style="background:#27ae60; color:white; border:none; border-radius:4px; padding:5px 10px; cursor:pointer; height:32px; white-space:nowrap;"><i
                                                                class="fas fa-check-double"></i> Full Paid</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:#27ae60; font-weight:bold;"><i class="fas fa-check-circle"></i>
                                                    All
                                                    Clear</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['TotalDue'] > 0): ?>
                                                <span
                                                    style="background:#fff3cd; color:#856404; padding:3px 8px; border-radius:10px; font-size:12px; font-weight:bold;">Pending</span>
                                            <?php else: ?>
                                                <span
                                                    style="background:#d4edda; color:#155724; padding:3px 8px; border-radius:10px; font-size:12px; font-weight:bold;">Fully
                                                    Paid</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if ($customer_dues->num_rows == 0): ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center; padding:10px; color:#999;">Wonderful! No
                                            pending dues
                                            from customers.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

            </div>
</body>

</html>