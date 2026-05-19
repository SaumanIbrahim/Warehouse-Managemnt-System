<?php
$no_auth = false;
require_once 'includes/header.php';

$q = $_GET['q'] ?? '';
$type = $_GET['type'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per'] ?? 25);
if (!in_array($per_page, [10,25,50,100])) $per_page = 25;
$offset = ($page - 1) * $per_page;

$where = "WHERE (p.name LIKE ? OR p.sku LIKE ? OR im.note LIKE ?)";
$params = [];
$like = "%$q%";
$params = [$like, $like, $like];
$types = "sss";

if ($type !== '' && in_array($type, ['stock_in','stock_out','adjustment','order'])) {
    $where .= " AND im.movement_type = ?";
    $params[] = $type;
    $types .= "s";
}

$countSql = "
    SELECT COUNT(*)
    FROM inventory_movements im
    LEFT JOIN products p ON im.product_id = p.id
    $where
";
$stmt = $mysqli->prepare($countSql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$stmt->bind_result($total_rows);
$stmt->fetch();
$stmt->close();

$total_pages = max(1, ceil($total_rows / $per_page));

$sql = "
    SELECT im.*, p.name AS product_name, p.sku, u.username
    FROM inventory_movements im
    LEFT JOIN products p ON im.product_id = p.id
    LEFT JOIN users u ON im.user_id = u.id
    $where
    ORDER BY im.id DESC
    LIMIT ? OFFSET ?
";
$params2 = $params;
$params2[] = $per_page;
$params2[] = $offset;
$types2 = $types . "ii";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types2, ...$params2);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<h2>Inventory Movement History</h2>

<form method="get" class="form-row">
  <input name="q" placeholder="Search product, SKU or note" value="<?php echo e($q); ?>">
  <select name="type">
    <option value="">All Types</option>
    <option value="stock_in" <?php if($type==='stock_in') echo 'selected'; ?>>Stock In</option>
    <option value="stock_out" <?php if($type==='stock_out') echo 'selected'; ?>>Stock Out</option>
    <option value="adjustment" <?php if($type==='adjustment') echo 'selected'; ?>>Adjustment</option>
    <option value="order" <?php if($type==='order') echo 'selected'; ?>>Order</option>
  </select>
  <button>Filter</button>
</form>

<div class="card" style="margin-top:12px">
<table class="table">
<thead>
<tr>
  <th>ID</th>
  <th>Product</th>
  <th>SKU</th>
  <th>Type</th>
  <th>Qty</th>
  <th>Before</th>
  <th>After</th>
  <th>User</th>
  <th>Note</th>
  <th>Date</th>
</tr>
</thead>
<tbody>
<?php if($rows): ?>
  <?php foreach($rows as $r): ?>
  <tr>
    <td><?php echo e($r['id']); ?></td>
    <td><?php echo e($r['product_name'] ?? 'Deleted Product'); ?></td>
    <td><?php echo e($r['sku']); ?></td>
    <td><span class="badge badge-<?php echo e(str_replace('_','-', $r['movement_type'])); ?>"><?php echo e(str_replace('_',' ', $r['movement_type'])); ?></span></td>
    <td><?php echo e($r['qty']); ?></td>
    <td><?php echo e($r['qty_before']); ?></td>
    <td><?php echo e($r['qty_after']); ?></td>
    <td><?php echo e($r['username']); ?></td>
    <td><?php echo e($r['note']); ?></td>
    <td><?php echo e($r['created_at']); ?></td>
  </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><td colspan="10" style="text-align:center">No inventory history found.</td></tr>
<?php endif; ?>
</tbody>
</table>

<div class="rows-per-page">
  <form method="get">
    <input type="hidden" name="q" value="<?php echo e($q); ?>">
    <input type="hidden" name="type" value="<?php echo e($type); ?>">
    <label>Rows per page:</label>
    <select name="per" onchange="this.form.submit()">
      <option value="10" <?php if($per_page==10) echo 'selected'; ?>>10</option>
      <option value="25" <?php if($per_page==25) echo 'selected'; ?>>25</option>
      <option value="50" <?php if($per_page==50) echo 'selected'; ?>>50</option>
      <option value="100" <?php if($per_page==100) echo 'selected'; ?>>100</option>
    </select>
  </form>
</div>

<div class="pagination">
<?php if($page > 1): ?>
  <a href="?q=<?php echo urlencode($q); ?>&type=<?php echo urlencode($type); ?>&per=<?php echo $per_page; ?>&page=<?php echo $page-1; ?>">Prev</a>
<?php endif; ?>
<?php for($p=1;$p<=$total_pages;$p++): ?>
  <a href="?q=<?php echo urlencode($q); ?>&type=<?php echo urlencode($type); ?>&per=<?php echo $per_page; ?>&page=<?php echo $p; ?>" <?php if($p==$page) echo 'class="active"'; ?>><?php echo $p; ?></a>
<?php endfor; ?>
<?php if($page < $total_pages): ?>
  <a href="?q=<?php echo urlencode($q); ?>&type=<?php echo urlencode($type); ?>&per=<?php echo $per_page; ?>&page=<?php echo $page+1; ?>">Next</a>
<?php endif; ?>
</div>
</div>

<?php require_once 'includes/footer.php'; ?>
