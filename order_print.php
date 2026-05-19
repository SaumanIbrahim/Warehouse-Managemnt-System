<?php
$no_auth = false;

require_once 'config/db.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_login();

$id = (int)($_GET['id'] ?? 0);

$stmt = $mysqli->prepare("
    SELECT o.*, u.username
    FROM orders o
    LEFT JOIN users u ON o.created_by = u.id
    WHERE o.id=?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) die('Order not found');

$stmt = $mysqli->prepare("
    SELECT oi.*, p.name, p.sku
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id=?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$itemCount = count($items);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Receipt #<?php echo e($order['id']); ?></title>

<style>
*{box-sizing:border-box}

body{
    margin:0;
    padding:18px;
    background:#eef2f7;
    font-family:Arial, sans-serif;
    color:#111;
}

.receipt{
    width:80mm;
    max-width:80mm;
    margin:0 auto;
    background:#fff;
    padding:12px;
    border-radius:10px;
    box-shadow:0 6px 24px rgba(0,0,0,0.14);
}

.logo-wrap{
    text-align:center;
    margin-bottom:8px;
}

.logo-circle{
    width:48px;
    height:48px;
    margin:0 auto 6px;
    border-radius:50%;
    background:#111827;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
    font-weight:bold;
}

.shop-name{
    margin:0;
    font-size:18px;
    font-weight:900;
    letter-spacing:.4px;
}

.shop-detail{
    margin:2px 0;
    font-size:10.5px;
    color:#555;
    line-height:1.35;
}

.receipt-title{
    text-align:center;
    font-size:11px;
    font-weight:bold;
    margin-top:6px;
    padding:5px 0;
    border-top:1px dashed #999;
    border-bottom:1px dashed #999;
}

.line{
    border-top:1px dashed #999;
    margin:9px 0;
}

.info-row{
    display:flex;
    justify-content:space-between;
    gap:8px;
    font-size:11.5px;
    margin-bottom:5px;
}

.info-row strong{
    flex:0 0 auto;
}

.info-row span:last-child{
    text-align:right;
    word-break:break-word;
}

.status{
    padding:3px 8px;
    border-radius:20px;
    font-size:9.5px;
    font-weight:bold;
    text-transform:uppercase;
}

.status.pending{background:#fef3c7;color:#92400e}
.status.completed{background:#dcfce7;color:#166534}
.status.cancelled{background:#fee2e2;color:#991b1b}

.items{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
}

.items th{
    font-size:10.5px;
    padding:5px 2px;
    border-bottom:1px dashed #aaa;
    text-align:left;
}

.items td{
    font-size:10.7px;
    padding:6px 2px;
    vertical-align:top;
    border-bottom:1px dotted #ddd;
    word-wrap:break-word;
    overflow-wrap:break-word;
}

.items th:nth-child(1), .items td:nth-child(1){width:42%}
.items th:nth-child(2), .items td:nth-child(2){width:13%;text-align:center}
.items th:nth-child(3), .items td:nth-child(3){width:21%;text-align:right}
.items th:nth-child(4), .items td:nth-child(4){width:24%;text-align:right}

.product-name{
    font-weight:bold;
    word-break:break-word;
    line-height:1.25;
}

.product-sku{
    font-size:9.5px;
    color:#666;
    margin-top:2px;
    word-break:break-word;
}

.summary{
    margin-top:10px;
}

.summary-row{
    display:flex;
    justify-content:space-between;
    font-size:11.5px;
    margin-bottom:5px;
}

.total-row{
    display:flex;
    justify-content:space-between;
    font-size:15px;
    font-weight:bold;
    margin-top:8px;
    padding-top:10px;
    border-top:1px dashed #999;
}

.footer-text{
    text-align:center;
    font-size:10.5px;
    color:#555;
    margin-top:10px;
    line-height:1.35;
}

.barcode-box{
    text-align:center;
    font-family:monospace;
    font-size:12px;
    letter-spacing:2px;
    margin-top:8px;
}

.print-btn{
    width:80mm;
    max-width:80mm;
    display:block;
    margin:14px auto 0;
    padding:10px;
    border:none;
    border-radius:8px;
    background:#2563eb;
    color:white;
    cursor:pointer;
    font-weight:bold;
}

@media print{
    @page{
        size:80mm auto;
        margin:4mm;
    }

    body{
        background:white;
        padding:0;
        margin:0;
    }

    .receipt{
        width:72mm;
        max-width:72mm;
        margin:0 auto;
        padding:0;
        box-shadow:none;
        border-radius:0;
    }

    .print-btn{
        display:none;
    }
}
</style>
</head>

<body>

<div class="receipt">
    <div class="logo-wrap">
        <div class="logo-circle">W</div>
        <h2 class="shop-name">WMS MART</h2>
        <p class="shop-detail">Main Warehouse Road, Lahore, Pakistan</p>
        <p class="shop-detail">Phone: 0300-1234567 | Email: info@wmsmart.pk</p>
        <div class="receipt-title">OFFICIAL SALES RECEIPT</div>
    </div>

    <div class="info-row">
        <strong>Receipt #</strong>
        <span><?php echo e($order['id']); ?></span>
    </div>

    <div class="info-row">
        <strong>Date</strong>
        <span><?php echo date('d M Y h:i A', strtotime($order['created_at'])); ?></span>
    </div>

    <div class="info-row">
        <strong>Customer</strong>
        <span><?php echo e($order['customer']); ?></span>
    </div>

    <div class="info-row">
        <strong>Cashier</strong>
        <span><?php echo e($order['username']); ?></span>
    </div>

    <div class="info-row">
        <strong>Status</strong>
        <span class="status <?php echo e($order['status'] ?? 'pending'); ?>">
            <?php echo e($order['status'] ?? 'pending'); ?>
        </span>
    </div>

    <div class="line"></div>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Rate</th>
                <th>Total</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach($items as $it):
                $qty = (int)$it['qty'];
                $price = (float)$it['price'];
                $lineTotal = $qty * $price;
            ?>
            <tr>
                <td>
                    <div class="product-name"><?php echo e($it['name']); ?></div>
                    <div class="product-sku">SKU: <?php echo e($it['sku'] ?? '-'); ?></div>
                </td>
                <td><?php echo e($qty); ?></td>
                <td><?php echo number_format($price, 0); ?></td>
                <td><?php echo number_format($lineTotal, 0); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="summary">
        <div class="summary-row">
            <span>Total Items</span>
            <span><?php echo e($itemCount); ?></span>
        </div>

        <div class="summary-row">
            <span>Payment</span>
            <span>Cash / Manual</span>
        </div>

        <div class="total-row">
            <span>Grand Total</span>
            <span>Rs. <?php echo number_format($order['total'], 0); ?></span>
        </div>
    </div>

    <div class="line"></div>

    <div class="footer-text">
        <strong>Thank you for your purchase!</strong><br>
        Goods once sold are subject to warehouse policy.<br>
        Generated by Warehouse Management System.
    </div>

    <div class="barcode-box">
        *<?php echo str_pad(e($order['id']), 8, '0', STR_PAD_LEFT); ?>*
    </div>
</div>

<button class="print-btn" onclick="window.print()">Print Receipt</button>

</body>
</html>
