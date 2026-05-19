<?php
$no_auth = false;
require_once 'includes/header.php';
if (!is_admin()) die('Access denied');

$id = (int)($_GET['id'] ?? 0);
$stmt = $mysqli->prepare("SELECT * FROM products WHERE id=?");
$stmt->bind_param('i',$id); 
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc(); 
$stmt->close();

if (!$res) die('Not found');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_stock = (int)$res['stock'];
    $old_image = $res['image'] ?? '';

    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $low = (int)($_POST['low'] ?? 5);
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $image = upload_image('image', 'products', $old_image);

    $stmt = $mysqli->prepare("UPDATE products SET name=?, sku=?, image=?, price=?, stock=?, low_threshold=?, supplier_id=?, updated_by=?, updated_at=NOW() WHERE id=?");
    $stmt->bind_param('sssdiiiii', $name, $sku, $image, $price, $stock, $low, $supplier_id, $_SESSION['user_id'], $id);
    $stmt->execute(); 
    $stmt->close();

    if ($stock !== $old_stock) {
        $diff = abs($stock - $old_stock);
        $movementType = 'adjustment';
        $note = 'Manual stock adjustment from product edit';
        $stmt = $mysqli->prepare("INSERT INTO inventory_movements (product_id, movement_type, qty, qty_before, qty_after, reference_type, reference_id, note, user_id) VALUES (?, ?, ?, ?, ?, 'product', ?, ?, ?)");
        $stmt->bind_param('isiiiisi', $id, $movementType, $diff, $old_stock, $stock, $id, $note, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }

    log_action($_SESSION['user_id'], 'Edited product id '.$id);
    header('Location: products.php'); exit;
}
?>

<h2>Edit Product</h2>

<div class="card" style="margin-top:12px">
  <form method="post" enctype="multipart/form-data" class="form-row">
    <div style="flex:0 0 90px">
      <img class="image-preview-large" src="<?php echo e(image_or_placeholder('products', $res['image'] ?? '', 'product')); ?>" alt="Product">
    </div>

    <input name="name" value="<?php echo e($res['name']); ?>" required>
    <input name="sku" value="<?php echo e($res['sku']); ?>">
    <input name="price" value="<?php echo e($res['price']); ?>" type="number" step="0.01">
    <input name="stock" value="<?php echo e($res['stock']); ?>" type="number">
    <input name="low" value="<?php echo e($res['low_threshold']); ?>" type="number">

    <select name="supplier_id">
      <option value="0">Select Supplier</option>
      <?php
        $sup_res = $mysqli->query("SELECT id, name FROM suppliers ORDER BY name ASC");
        while($sup = $sup_res->fetch_assoc()):
      ?>
        <option value="<?php echo e($sup['id']); ?>" <?php if((int)$res['supplier_id'] === (int)$sup['id']) echo 'selected'; ?>>
          <?php echo e($sup['name']); ?>
        </option>
      <?php endwhile; ?>
    </select>

    <input type="file" name="image" accept="image/*">
    <button>Save</button>
  </form>
</div>

<p><a class="back-btn" href="products.php">← Back</a></p>
<?php require_once 'includes/footer.php'; ?>
