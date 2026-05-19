<?php
$no_auth = false;
require_once 'includes/header.php';

// Bulk delete
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk_delete'])) {
    if (!is_admin()) die('Access denied');
    $ids = $_POST['ids'] ?? [];
    if (!empty($ids)) {
        $ids = array_map('intval', $ids);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        $imgStmt = $mysqli->prepare("SELECT image FROM products WHERE id IN ($in)");
        $imgStmt->bind_param($types, ...$ids);
        $imgStmt->execute();
        $imgs = $imgStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $imgStmt->close();

        $stmt = $mysqli->prepare("DELETE FROM products WHERE id IN ($in)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute(); 
        $stmt->close();

        foreach($imgs as $img){
            if(!empty($img['image']) && file_exists(__DIR__.'/uploads/products/'.$img['image'])){
                @unlink(__DIR__.'/uploads/products/'.$img['image']);
            }
        }

        log_action($_SESSION['user_id'], 'Bulk deleted products: '.implode(',', $ids));
    }
    header('Location: products.php'); exit;
}

// CSV import
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['import_csv'])) {
    if (!is_admin()) { echo 'Access denied'; exit; }
    if (!empty($_FILES['csv']['tmp_name'])) {
        $f = fopen($_FILES['csv']['tmp_name'],'r');
        while (($row = fgetcsv($f)) !== false) {
            $name = $row[0] ?? '';
            $sku = $row[1] ?? '';
            $price = isset($row[2]) ? (float)$row[2] : 0;
            $stock = isset($row[3]) ? (int)$row[3] : 0;
            $low = isset($row[4]) ? (int)$row[4] : 5;
            $supplier_id = isset($row[5]) ? (int)$row[5] : 0;

            $stmt = $mysqli->prepare("INSERT INTO products (name, sku, image, price, stock, low_threshold, supplier_id, created_by) VALUES (?, ?, NULL, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdiiii", $name, $sku, $price, $stock, $low, $supplier_id, $_SESSION['user_id']);
            $stmt->execute();
            $new_product_id = $stmt->insert_id;
            $stmt->close();

            if ($stock > 0) {
                $movementType = 'stock_in';
                $note = 'Initial stock from CSV import';
                $stmt = $mysqli->prepare("INSERT INTO inventory_movements (product_id, movement_type, qty, qty_before, qty_after, reference_type, reference_id, note, user_id) VALUES (?, ?, ?, 0, ?, 'product', ?, ?, ?)");
                $stmt->bind_param("isiiisi", $new_product_id, $movementType, $stock, $stock, $new_product_id, $note, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
            }
        }
        fclose($f);
        log_action($_SESSION['user_id'], 'Imported products via CSV');
        header('Location: products.php'); exit;
    }
}

// create product
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create'])) {
    if (!is_admin()) { echo 'Access denied'; exit; }
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $low = isset($_POST['low']) ? (int)$_POST['low'] : 5;
    $supplier_id = isset($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : 0;
    $image = upload_image('image', 'products');

    $stmt = $mysqli->prepare("INSERT INTO products (name, sku, image, price, stock, low_threshold, supplier_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdiiii", $name, $sku, $image, $price, $stock, $low, $supplier_id, $_SESSION['user_id']);
    $stmt->execute();
    $new_product_id = $stmt->insert_id;
    $stmt->close();

    if ($stock > 0) {
        $movementType = 'stock_in';
        $note = 'Initial stock when product was created';
        $stmt = $mysqli->prepare("INSERT INTO inventory_movements (product_id, movement_type, qty, qty_before, qty_after, reference_type, reference_id, note, user_id) VALUES (?, ?, ?, 0, ?, 'product', ?, ?, ?)");
        $stmt->bind_param("isiiisi", $new_product_id, $movementType, $stock, $stock, $new_product_id, $note, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }

    log_action($_SESSION['user_id'], 'Created product '.$name);
    header('Location: products.php'); exit;
}

// delete single
if (isset($_GET['delete'])) {
    if (!is_admin()) die('Access denied');
    $id = (int)$_GET['delete'];

    $stmt = $mysqli->prepare("SELECT image FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $img = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $mysqli->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute(); 
    $stmt->close();

    if(!empty($img['image']) && file_exists(__DIR__.'/uploads/products/'.$img['image'])){
        @unlink(__DIR__.'/uploads/products/'.$img['image']);
    }

    log_action($_SESSION['user_id'], 'Deleted product id '.$id);
    header('Location: products.php'); exit;
}

// search, pagination, sorting
$q = $_GET['q'] ?? '';
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
if (!in_array($per_page, [10,25,50,100])) $per_page = 10;
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$sort = $_GET['sort'] ?? 'id';
$order = ($_GET['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$valid_sort = ['id','name','sku','price','stock','low_threshold'];
if (!in_array($sort,$valid_sort)) $sort='id';
$offset = ($page-1)*$per_page;

$stmt = $mysqli->prepare("SELECT COUNT(*) FROM products WHERE name LIKE ? OR sku LIKE ?");
$like = '%'.$q.'%';
$stmt->bind_param('ss',$like,$like);
$stmt->execute();
$stmt->bind_result($total);
$stmt->fetch(); $stmt->close();
$total_pages = max(1, ceil($total/$per_page));

$stmt = $mysqli->prepare("SELECT p.*, u.username AS added_by, s.name AS supplier_name 
    FROM products p 
    LEFT JOIN users u ON p.created_by=u.id 
    LEFT JOIN suppliers s ON p.supplier_id=s.id
    WHERE p.name LIKE ? OR p.sku LIKE ? 
    ORDER BY $sort $order 
    LIMIT ? OFFSET ?");
$stmt->bind_param('ssii',$like,$like,$per_page,$offset);
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<h2>Products</h2>

<form method="get" class="form-row">
  <input name="q" placeholder="Search products or SKU" value="<?php echo e($q); ?>">
  <button>Search</button>
</form>

<?php if (is_admin()): ?>
<div class="card" style="margin-top:12px">
  <h3>Add Product</h3>
  <form method="post" enctype="multipart/form-data" class="form-row">
    <input name="name" placeholder="Name" required>
    <input name="sku" placeholder="SKU">
    <input name="price" placeholder="Price" type="number" step="0.01">
    <input name="stock" placeholder="Stock" type="number" value="0">
    <input name="low" placeholder="Low threshold" type="number" value="5">
    <select name="supplier_id">
      <option value="0">Select Supplier</option>
      <?php
        $sup_res = $mysqli->query("SELECT id, name FROM suppliers ORDER BY name ASC");
        while($sup = $sup_res->fetch_assoc()){
            echo "<option value='".e($sup['id'])."'>".e($sup['name'])."</option>";
        }
      ?>
    </select>
    <input type="file" name="image" accept="image/*">
    <button name="create">Add</button>
  </form>

  <h3 style="margin-top:12px">Import CSV</h3>
  <form method="post" enctype="multipart/form-data" class="form-row">
    <input type="file" name="csv" accept=".csv" required>
    <button name="import_csv">Import</button>
  </form>
</div>
<?php endif; ?>

<div class="card" style="margin-top:12px">
  <h3>Product List</h3>
  <form method="post">
    <table class="table">
      <thead>
        <tr>
          <?php if (is_admin()): ?><th><input type="checkbox" id="checkAll"></th><?php endif; ?>
          <th>Image</th>
          <?php
          $headers = [
            'id'=>'ID','name'=>'Name','sku'=>'SKU','price'=>'Price',
            'stock'=>'Stock','low_threshold'=>'Low','supplier_name'=>'Supplier','added_by'=>'Added By'
          ];
          foreach($headers as $col=>$label){
            if ($col === 'supplier_name' || $col === 'added_by') {
                echo "<th>$label</th>";
            } else {
                $new_order = ($sort==$col && $order=='ASC')?'DESC':'ASC';
                echo "<th><a href='?q=".urlencode($q)."&sort=$col&order=$new_order&per_page=$per_page'>$label</a></th>";
            }
          }
          ?>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($results as $r): ?>
        <tr>
          <?php if (is_admin()): ?><td><input type="checkbox" name="ids[]" value="<?php echo e($r['id']); ?>"></td><?php endif; ?>
          <td><img class="image-thumb" src="<?php echo e(image_or_placeholder('products', $r['image'] ?? '', 'product')); ?>" alt="Product"></td>
          <td><?php echo e($r['id']); ?></td>
          <td><?php echo e($r['name']); ?></td>
          <td><?php echo e($r['sku']); ?></td>
          <td><?php echo e($r['price']); ?></td>
          <td><?php echo e($r['stock']); ?></td>
          <td><?php echo e($r['low_threshold']); ?></td>
          <td><?php echo e($r['supplier_name']); ?></td>
          <td><?php echo e($r['added_by']); ?></td>
          <td class="actions">
            <a href="product_edit.php?id=<?php echo e($r['id']); ?>">Edit</a>
            <?php if (is_admin()): ?><a href="?delete=<?php echo e($r['id']); ?>" data-confirm="This product will be permanently deleted from the system." data-confirm-title="Delete Product?" data-confirm-ok="Delete" data-confirm-type="danger">Delete</a><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (is_admin()): ?>
      <button type="submit" name="bulk_delete" class="danger" data-confirm="Selected products will be permanently deleted. This action cannot be undone." data-confirm-title="Delete Selected Products?" data-confirm-ok="Delete Products" data-confirm-type="danger">Delete Selected</button>
    <?php endif; ?>
  </form>

  <div class="rows-per-page">
    <form method="get">
      <input type="hidden" name="q" value="<?php echo e($q); ?>">
      <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
      <input type="hidden" name="order" value="<?php echo e($order); ?>">
      <label>Rows per page:</label>
      <select name="per_page" onchange="this.form.submit()">
        <option value="10" <?php if($per_page==10) echo 'selected'; ?>>10</option>
        <option value="25" <?php if($per_page==25) echo 'selected'; ?>>25</option>
        <option value="50" <?php if($per_page==50) echo 'selected'; ?>>50</option>
        <option value="100" <?php if($per_page==100) echo 'selected'; ?>>100</option>
      </select>
    </form>
  </div>

  <div class="pagination">
    <?php if ($page>1): ?>
      <a href="?q=<?php echo urlencode($q); ?>&sort=<?php echo e($sort); ?>&order=<?php echo e($order); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $page-1; ?>">Prev</a>
    <?php endif; ?>
    <?php for ($p=1;$p<=$total_pages;$p++): ?>
      <a href="?q=<?php echo urlencode($q); ?>&sort=<?php echo e($sort); ?>&order=<?php echo e($order); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $p; ?>" <?php if($p==$page) echo 'class="active"'; ?>><?php echo $p; ?></a>
    <?php endfor; ?>
    <?php if ($page<$total_pages): ?>
      <a href="?q=<?php echo urlencode($q); ?>&sort=<?php echo e($sort); ?>&order=<?php echo e($order); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $page+1; ?>">Next</a>
    <?php endif; ?>
  </div>
</div>

<script>
document.getElementById('checkAll')?.addEventListener('click',function(){
  document.querySelectorAll('input[name="ids[]"]').forEach(c=>c.checked=this.checked);
});
</script>

<?php require_once 'includes/footer.php'; ?>
