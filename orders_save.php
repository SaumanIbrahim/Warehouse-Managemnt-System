<?php
require_once 'includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

$customer = trim($_POST['customer'] ?? '');
$items = json_decode($_POST['items'] ?? '[]', true);

if (!$customer || !$items || count($items) === 0) {
    header('Location: orders.php');
    exit;
}

$total = 0.0;

// Validate stock before creating order
foreach ($items as $it) {
    $pid = (int)$it['product_id'];
    $qty = (int)$it['qty'];

    if ($qty <= 0) {
        die('Invalid quantity.');
    }

    $stmt = $mysqli->prepare("SELECT stock, price FROM products WHERE id=?");
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        die('Product not found.');
    }

    if ($qty > (int)$product['stock']) {
        die('Not enough stock for one or more products.');
    }

    $price = (float)$it['price'];
    $total += ($price * $qty);
}

$stmt = $mysqli->prepare("INSERT INTO orders (customer, total, status, created_by) VALUES (?, ?, 'pending', ?)");
$stmt->bind_param('sdi', $customer, $total, $_SESSION['user_id']);
$stmt->execute();
$order_id = $stmt->insert_id;
$stmt->close();

foreach ($items as $it) {
    $pid = (int)$it['product_id'];
    $qty = (int)$it['qty'];
    $price = (float)$it['price'];

    $stmt = $mysqli->prepare("SELECT stock FROM products WHERE id=?");
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $before = (int)$stmt->get_result()->fetch_assoc()['stock'];
    $stmt->close();

    $after = $before - $qty;

    $stmt = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $order_id, $pid, $qty, $price);
    $stmt->execute();
    $stmt->close();

    $stmt = $mysqli->prepare("UPDATE products SET stock=? WHERE id=?");
    $stmt->bind_param('ii', $after, $pid);
    $stmt->execute();
    $stmt->close();

    $note = 'Stock reduced due to order #'.$order_id;
    $refType = 'order';
    $movementType = 'order';
    $stmt = $mysqli->prepare("
        INSERT INTO inventory_movements
        (product_id, movement_type, qty, qty_before, qty_after, reference_type, reference_id, note, user_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('isiiisisi', $pid, $movementType, $qty, $before, $after, $refType, $order_id, $note, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

log_action($_SESSION['user_id'], 'Created order id '.$order_id);
header('Location: orders.php');
exit;
?>
