<?php
require_once 'includes/functions.php';
require_login();

$type = $_GET['type'] ?? 'orders';

function csv_download($filename, $headers, $rows) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach($rows as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}

if ($type === 'products') {
    $res = $mysqli->query("SELECT id,name,sku,price,stock,low_threshold,created_at FROM products ORDER BY id DESC");
    $rows = [];
    while($r=$res->fetch_assoc()) {
        $rows[] = [$r['id'],$r['name'],$r['sku'],$r['price'],$r['stock'],$r['low_threshold'],$r['created_at']];
    }
    csv_download('products_report.csv', ['ID','Name','SKU','Price','Stock','Low Threshold','Created At'], $rows);
}

if ($type === 'inventory') {
    $res = $mysqli->query("
        SELECT im.id,p.name,p.sku,im.movement_type,im.qty,im.qty_before,im.qty_after,u.username,im.note,im.created_at
        FROM inventory_movements im
        LEFT JOIN products p ON im.product_id=p.id
        LEFT JOIN users u ON im.user_id=u.id
        ORDER BY im.id DESC
    ");
    $rows = [];
    while($r=$res->fetch_assoc()) {
        $rows[] = [$r['id'],$r['name'],$r['sku'],$r['movement_type'],$r['qty'],$r['qty_before'],$r['qty_after'],$r['username'],$r['note'],$r['created_at']];
    }
    csv_download('inventory_history_report.csv', ['ID','Product','SKU','Type','Qty','Before','After','User','Note','Date'], $rows);
}

if ($type === 'sales') {
    $period = $_GET['period'] ?? 'all';
    $where = "1=1";
    $filename = "sales_all_report.csv";

    if ($period === 'date') {
        $date = $_GET['date'] ?? date('Y-m-d');
        $safeDate = $mysqli->real_escape_string($date);
        $where = "DATE(o.created_at) = '$safeDate'";
        $filename = "sales_date_".$date.".csv";
    }

    if ($period === 'week') {
        $week = $_GET['week'] ?? date('o-\WW');
        if (preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
            $year = (int)$m[1];
            $weekNo = (int)$m[2];
            $where = "YEARWEEK(o.created_at, 1) = YEARWEEK(STR_TO_DATE('".$year." ".$weekNo." Monday', '%X %V %W'), 1)";
            $filename = "sales_week_".$year."_W".$weekNo.".csv";
        }
    }

    if ($period === 'month') {
        $month = $_GET['month'] ?? date('Y-m');
        $safeMonth = $mysqli->real_escape_string($month);
        $where = "DATE_FORMAT(o.created_at, '%Y-%m') = '$safeMonth'";
        $filename = "sales_month_".$month.".csv";
    }

    if ($period === 'year') {
        $year = (int)($_GET['year'] ?? date('Y'));
        $where = "YEAR(o.created_at) = $year";
        $filename = "sales_year_".$year.".csv";
    }

    $res = $mysqli->query("
        SELECT o.id,o.customer,o.total,o.status,u.username,o.created_at
        FROM orders o
        LEFT JOIN users u ON o.created_by=u.id
        WHERE $where
        ORDER BY o.id DESC
    ");

    $rows = [];
    $grandTotal = 0;
    while($r=$res->fetch_assoc()) {
        $grandTotal += (float)$r['total'];
        $rows[] = [$r['id'],$r['customer'],$r['total'],$r['status'],$r['username'],$r['created_at']];
    }

    $rows[] = [];
    $rows[] = ['TOTAL SALES','',''.$grandTotal,'','',''];

    csv_download($filename, ['Order ID','Customer','Total','Status','Created By','Created At'], $rows);
}

$res = $mysqli->query("
    SELECT o.id,o.customer,o.total,o.status,u.username,o.created_at
    FROM orders o
    LEFT JOIN users u ON o.created_by=u.id
    ORDER BY o.id DESC
");
$rows = [];
while($r=$res->fetch_assoc()) {
    $rows[] = [$r['id'],$r['customer'],$r['total'],$r['status'],$r['username'],$r['created_at']];
}
csv_download('orders_report.csv', ['ID','Customer','Total','Status','Created By','Created At'], $rows);
