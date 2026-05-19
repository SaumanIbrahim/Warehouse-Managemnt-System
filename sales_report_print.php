<?php
require_once 'includes/functions.php';
require_login();

$orders = $mysqli->query("
    SELECT o.*, u.username
    FROM orders o
    LEFT JOIN users u ON o.created_by=u.id
    ORDER BY o.id DESC
    LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

$total = $mysqli->query("SELECT COALESCE(SUM(total),0) AS t FROM orders")->fetch_assoc()['t'] ?? 0;
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Sales Report</title>
<style>
body{font-family:Arial,sans-serif;margin:30px;color:#111}
h1{text-align:center}
.meta{text-align:center;color:#666;margin-bottom:25px}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #ddd;padding:8px;text-align:left}
th{background:#f3f4f6}
.total{text-align:right;font-size:20px;font-weight:bold;margin-top:20px}
@media print{button{display:none}}
</style>
</head>
<body>
<button onclick="window.print()">Print / Save PDF</button>
<h1>Warehouse Management System</h1>
<div class="meta">Sales Report — Generated on <?php echo date('d M Y h:i A'); ?></div>
<table>
<thead><tr><th>ID</th><th>Customer</th><th>Total</th><th>Status</th><th>By</th><th>Date</th></tr></thead>
<tbody>
<?php foreach($orders as $o): ?>
<tr>
<td><?php echo htmlspecialchars($o['id']); ?></td>
<td><?php echo htmlspecialchars($o['customer']); ?></td>
<td><?php echo htmlspecialchars(number_format($o['total'],2)); ?></td>
<td><?php echo htmlspecialchars($o['status']); ?></td>
<td><?php echo htmlspecialchars($o['username']); ?></td>
<td><?php echo htmlspecialchars($o['created_at']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="total">Total Sales: <?php echo number_format($total,2); ?></div>
</body>
</html>
