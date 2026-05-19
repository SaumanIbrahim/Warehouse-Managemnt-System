<?php
require_once __DIR__ . '/../includes/header.php';
require_login();
$res = $mysqli->query("SELECT id, name, price, stock FROM products ORDER BY name ASC");
$out = [];
while ($r=$res->fetch_assoc()) $out[]=$r;
echo json_encode($out);