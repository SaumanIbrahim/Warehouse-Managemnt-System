<?php
$no_auth = false;
require_once 'includes/header.php';

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';

    if (!in_array($status, ['pending','completed','cancelled'])) {
        die('Invalid status');
    }

    $stmt = $mysqli->prepare("UPDATE orders SET status=? WHERE id=?");
    $stmt->bind_param('si', $status, $order_id);
    $stmt->execute();
    $stmt->close();

    log_action($_SESSION['user_id'], 'Updated order id '.$order_id.' status to '.$status);
    header('Location: orders.php');
    exit;
}

// Fetch products for select
$p_res = $mysqli->query("SELECT id, name, price, stock, sku FROM products ORDER BY name ASC");
$products = $p_res->fetch_all(MYSQLI_ASSOC);

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && !empty($_POST['ids'])) {
    if (!is_admin()) die('Access denied');
    $ids = array_map('intval', $_POST['ids']);
    $in = implode(',', $ids);
    $mysqli->query("DELETE FROM orders WHERE id IN ($in)");
    log_action($_SESSION['user_id'], "Bulk deleted orders: " . implode(',', $ids));
    header("Location: orders.php");
    exit;
}

// Search + pagination
$q = $_GET['q'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per'] ?? 10);
if (!in_array($per_page, [10,25,50,100])) $per_page = 10;
$offset = ($page - 1) * $per_page;

// Count total
$stmt = $mysqli->prepare("SELECT COUNT(*) FROM orders WHERE customer LIKE ?");
$like = "%$q%";
$stmt->bind_param('s', $like);
$stmt->execute();
$stmt->bind_result($total_rows);
$stmt->fetch();
$stmt->close();

$total_pages = max(1, ceil($total_rows / $per_page));

// Fetch orders
$stmt = $mysqli->prepare("
    SELECT o.*, u.username 
    FROM orders o 
    LEFT JOIN users u ON o.created_by=u.id 
    WHERE o.customer LIKE ? 
    ORDER BY o.id DESC 
    LIMIT ?, ?
");
$stmt->bind_param('sii', $like, $offset, $per_page);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch items for all orders in this page
$orderIds = array_column($orders, 'id');
$orderItems = [];
if (!empty($orderIds)) {
    $in = implode(',', array_map('intval', $orderIds));
    $res = $mysqli->query("
        SELECT oi.*, p.name, p.sku
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id IN ($in)
    ");
    while ($row = $res->fetch_assoc()) {
        $orderItems[$row['order_id']][] = $row;
    }
}
?>

<h2>Orders</h2>

<form method="get" class="form-row">
  <input name="q" placeholder="Search orders by customer" value="<?php echo e($q); ?>">
  <button>Search</button>
</form>

<div class="card order-create-card" id="createOrderCard" style="margin-top:12px">
  <h3>Create Order</h3>
  <form id="orderForm" method="post" action="orders_save.php">
    <input name="customer" placeholder="Customer name" required>
    <div id="items"></div>
    <button type="button" id="addItem">+ Add Product</button>
    <div style="margin-top:14px">
      <strong>Total: </strong><span id="orderTotal">0.00</span>
    </div>
    <input type="hidden" name="items" id="items_input">
    <br>
    <button type="submit">Create Order</button>
  </form>
</div>

<div class="card order-list-clean" style="margin-top:12px">
  <h3>Order List</h3>

  <!-- Bulk delete form is separate so status update forms are NOT nested -->
  <form id="bulkDeleteForm" method="post"></form>

  <table class="table clean-orders-table">
    <thead>
      <tr>
        <?php if (is_admin()): ?><th><input type="checkbox" id="selectAll"></th><?php endif; ?>
        <th>ID</th>
        <th>Customer</th>
        <th>Items</th>
        <th>Total</th>
        <th>Status</th>
        <th>By</th>
        <th>Actions</th>
      </tr>
    </thead>

    <tbody>
      <?php foreach($orders as $o): ?>
      <tr>
        <?php if (is_admin()): ?>
          <td><input form="bulkDeleteForm" type="checkbox" name="ids[]" value="<?php echo e($o['id']); ?>"></td>
        <?php endif; ?>

        <td><?php echo e($o['id']); ?></td>
        <td><?php echo e($o['customer']); ?></td>

        <td class="clean-order-items">
          <?php
          if (!empty($orderItems[$o['id']])) {
              echo "<ul>";
              foreach ($orderItems[$o['id']] as $item) {
                  $qty = $item['qty'] ?? 0;
                  $price = $item['price'] ?? 0;
                  $lineTotal = $qty * $price;
                  echo "<li>".e($item['name'])." <small>(SKU: ".e($item['sku']).")</small> x ".e($qty)." @ ".e(number_format($price,2))." = ".e(number_format($lineTotal,2))."</li>";
              }
              echo "</ul>";
          } else {
              echo "-";
          }
          ?>
        </td>

        <td><?php echo e(number_format($o['total'],2)); ?></td>

        <td class="clean-status-cell">
          <span class="badge badge-<?php echo e($o['status']); ?>"><?php echo e($o['status']); ?></span>

          <form method="post" class="clean-status-form">
            <input type="hidden" name="order_id" value="<?php echo e($o['id']); ?>">
            <select name="status">
              <option value="pending" <?php if($o['status']==='pending') echo 'selected'; ?>>Pending</option>
              <option value="completed" <?php if($o['status']==='completed') echo 'selected'; ?>>Completed</option>
              <option value="cancelled" <?php if($o['status']==='cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
            <button type="submit" name="update_status">Update</button>
          </form>
        </td>

        <td><?php echo e($o['username']); ?></td>

        <td class="clean-actions">
          <a href="order_print.php?id=<?php echo e($o['id']); ?>" target="_blank">Print</a>
          <?php if (is_admin()): ?>
            <a href="orders_delete.php?id=<?php echo e($o['id']); ?>" data-confirm="This record will be permanently deleted from the system." data-confirm-title="Delete Record?" data-confirm-ok="Delete" data-confirm-type="danger">Delete</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if (is_admin()): ?>
    <button 
      form="bulkDeleteForm"
      type="submit" 
      name="bulk_delete" 
      class="danger"
      data-confirm="Selected orders will be permanently deleted. This action cannot be undone."
      data-confirm-title="Delete Selected Orders?"
      data-confirm-ok="Delete Orders"
      data-confirm-type="danger"
    >
      Delete Selected
    </button>
  <?php endif; ?>

  <div class="rows-per-page">
    <form method="get">
      <input type="hidden" name="q" value="<?php echo e($q); ?>">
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
    <?php if ($page>1): ?>
      <a href="?q=<?php echo urlencode($q); ?>&per=<?php echo $per_page; ?>&page=<?php echo $page-1; ?>">&laquo; Prev</a>
    <?php endif; ?>

    <?php for ($p=1;$p<=$total_pages;$p++): ?>
      <a href="?q=<?php echo urlencode($q); ?>&per=<?php echo $per_page; ?>&page=<?php echo $p; ?>" <?php if($p==$page) echo 'class="active"'; ?>><?php echo $p; ?></a>
    <?php endfor; ?>

    <?php if ($page<$total_pages): ?>
      <a href="?q=<?php echo urlencode($q); ?>&per=<?php echo $per_page; ?>&page=<?php echo $page+1; ?>">Next &raquo;</a>
    <?php endif; ?>
  </div>
</div>

<script>
const products = <?php echo json_encode($products); ?>;

function addRow(prefillId=null, preqty=1) {
  const idx = Date.now();
  const div = document.createElement('div');
  div.className = 'form-row item-row';
  div.dataset.idx = idx;
  div.innerHTML = `
    <select data-idx="${idx}" class="prodSel" required>
      <option value="">-- select product --</option>
      ${products.map(p=>`<option value="${p.id}" data-price="${p.price}" data-stock="${p.stock}" data-sku="${p.sku}">${p.name} | SKU: ${p.sku || '-'} | Stock: ${p.stock}</option>`).join('')}
    </select>
    <input type="number" class="qty" min="1" value="${preqty}">
    <div class="lineTotal">0.00</div>
    <button type="button" class="remove danger">Remove</button>
  `;
  document.getElementById('items').appendChild(div);
  attachRowEvents(div);
  if (prefillId) {
    const sel = div.querySelector('select.prodSel');
    sel.value = prefillId;
    sel.dispatchEvent(new Event('change'));
  }
  recalc();
}

function attachRowEvents(div) {
  const sel = div.querySelector('select.prodSel');
  const qty = div.querySelector('.qty');
  sel.addEventListener('change', recalc);
  qty.addEventListener('input', recalc);
  div.querySelector('.remove').addEventListener('click', function(){ div.remove(); recalc(); });
}

document.getElementById('addItem').addEventListener('click', ()=> addRow());

document.getElementById('selectAll')?.addEventListener('change', function(){
  document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
});

function recalc() {
  const rows = document.querySelectorAll('#items .form-row');
  let total = 0;
  const items = [];

  rows.forEach(r=>{
    const sel = r.querySelector('select.prodSel');
    const qtyInput = r.querySelector('.qty');
    let qty = parseInt(qtyInput.value) || 0;

    if (!sel.value) {
      r.querySelector('.lineTotal').innerText = "0.00";
      return;
    }

    const stock = parseInt(sel.selectedOptions[0].dataset.stock) || 0;
    if (qty > stock) {
      qty = stock;
      qtyInput.value = stock;
      wmsAlert("Quantity adjusted. Available stock is only " + stock + ".", "danger", "Stock Limit Reached");
    }

    const price = parseFloat(sel.selectedOptions[0].dataset.price) || 0;
    const line = price * qty;
    r.querySelector('.lineTotal').innerText = line.toFixed(2);
    total += line;
    items.push({product_id: parseInt(sel.value), qty: qty, price: price});
  });

  document.getElementById('orderTotal').innerText = total.toFixed(2);
  document.getElementById('items_input').value = JSON.stringify(items);
}

addRow();
</script>


<?php require_once 'includes/footer.php'; ?>
