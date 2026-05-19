<?php
require_once __DIR__ . '/../includes/header.php';
require_login();
// products and stock
$products = [];
$stocks = [];
$res = $mysqli->query("SELECT name, stock FROM products ORDER BY stock DESC LIMIT 10");
while ($r = $res->fetch_assoc()) { $products[] = $r['name']; $stocks[] = (int)$r['stock']; }
// orders over last 12 months
$order_dates = [];
$order_counts = [];
$res = $mysqli->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as mon, COUNT(*) as c FROM orders GROUP BY mon ORDER BY mon DESC LIMIT 12");
$data = [];
while ($r = $res->fetch_assoc()) { $data[] = $r; }
$data = array_reverse($data);
foreach ($data as $d) { $order_dates[] = $d['mon']; $order_counts[] = (int)$d['c']; }
echo json_encode(['products'=>$products,'stocks'=>$stocks,'order_dates'=>$order_dates,'order_counts'=>$order_counts]);
?>