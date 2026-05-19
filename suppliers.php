<?php
$no_auth = false;
require_once 'includes/header.php';

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk_delete']) && is_admin()) {
    if (!empty($_POST['selected'])) {
        $ids = array_map('intval', $_POST['selected']);
        $in  = str_repeat('?,', count($ids)-1) . '?';
        $types = str_repeat('i', count($ids));

        $imgStmt = $mysqli->prepare("SELECT image FROM suppliers WHERE id IN ($in)");
        $imgStmt->bind_param($types, ...$ids);
        $imgStmt->execute();
        $imgs = $imgStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $imgStmt->close();

        $stmt = $mysqli->prepare("DELETE FROM suppliers WHERE id IN ($in)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute(); 
        $stmt->close();

        foreach($imgs as $img){
            if(!empty($img['image']) && file_exists(__DIR__.'/uploads/suppliers/'.$img['image'])){
                @unlink(__DIR__.'/uploads/suppliers/'.$img['image']);
            }
        }

        log_action($_SESSION['user_id'], 'Bulk deleted suppliers: '.implode(',',$ids));
    }
    header('Location: suppliers.php'); exit;
}

// create supplier
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create'])) {
    if (!is_admin()) die('Access denied');
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $image = upload_image('image', 'suppliers');

    $stmt = $mysqli->prepare("INSERT INTO suppliers (name, contact, image, created_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('sssi', $name, $contact, $image, $_SESSION['user_id']);
    $stmt->execute(); 
    $stmt->close();

    log_action($_SESSION['user_id'], 'Created supplier '.$name);
    header('Location: suppliers.php'); exit;
}

// delete single
if (isset($_GET['delete'])) {
    if (!is_admin()) die('Access denied');
    $id = (int)$_GET['delete'];

    $stmt = $mysqli->prepare("SELECT image FROM suppliers WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $img = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $mysqli->prepare("DELETE FROM suppliers WHERE id=?");
    $stmt->bind_param('i', $id); 
    $stmt->execute(); 
    $stmt->close();

    if(!empty($img['image']) && file_exists(__DIR__.'/uploads/suppliers/'.$img['image'])){
        @unlink(__DIR__.'/uploads/suppliers/'.$img['image']);
    }

    log_action($_SESSION['user_id'], 'Deleted supplier id '.$id);
    header('Location: suppliers.php'); exit;
}

// search + pagination
$q = $_GET['q'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per_page'] ?? 10);
if (!in_array($per_page, [10,25,50])) $per_page = 10;
$offset = ($page-1) * $per_page;

$stmt = $mysqli->prepare("SELECT COUNT(*) FROM suppliers WHERE name LIKE ?");
$like = '%'.$q.'%';
$stmt->bind_param('s',$like);
$stmt->execute(); 
$stmt->bind_result($total); 
$stmt->fetch(); 
$stmt->close();

$total_pages = max(1, ceil($total / $per_page));

$stmt = $mysqli->prepare("SELECT s.*, u.username AS added_by 
    FROM suppliers s 
    LEFT JOIN users u ON s.created_by=u.id 
    WHERE s.name LIKE ? 
    ORDER BY s.id DESC 
    LIMIT ? OFFSET ?");
$stmt->bind_param('sii',$like,$per_page,$offset);
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<h2>Suppliers</h2>

<form method="get" class="form-row">
  <input name="q" placeholder="Search suppliers" value="<?php echo e($q); ?>">
  <button>Search</button>
</form>

<?php if (is_admin()): ?>
<div class="card" style="margin-top:12px">
  <h3>Add Supplier</h3>
  <form method="post" enctype="multipart/form-data" class="form-row">
    <input name="name" placeholder="Name" required>
    <input name="contact" placeholder="Contact">
    <input type="file" name="image" accept="image/*">
    <button name="create">Add</button>
  </form>
</div>
<?php endif; ?>

<form method="post">
<table class="table" style="margin-top:12px">
<thead>
<tr>
  <?php if (is_admin()): ?><th><input type="checkbox" id="select_all"></th><?php endif; ?>
  <th>Logo</th>
  <th>ID</th><th>Name</th><th>Contact</th><th>Added By</th><th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($results as $r): ?>
<tr>
  <?php if (is_admin()): ?><td><input type="checkbox" name="selected[]" value="<?php echo e($r['id']); ?>"></td><?php endif; ?>
  <td><img class="image-thumb" src="<?php echo e(image_or_placeholder('suppliers', $r['image'] ?? '', 'supplier')); ?>" alt="Supplier"></td>
  <td><?php echo e($r['id']); ?></td>
  <td><?php echo e($r['name']); ?></td>
  <td><?php echo e($r['contact']); ?></td>
  <td><?php echo e($r['added_by']); ?></td>
  <td class="actions">
    <a href="supplier_edit.php?id=<?php echo e($r['id']); ?>">Edit</a>
    <?php if (is_admin()): ?><a href="?delete=<?php echo e($r['id']); ?>" data-confirm="This supplier will be permanently deleted from the system." data-confirm-title="Delete Supplier?" data-confirm-ok="Delete" data-confirm-type="danger">Delete</a><?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="table-footer">
  <div class="left-controls">
    <?php if (is_admin()): ?>
      <button type="submit" name="bulk_delete" class="danger" data-confirm="Selected suppliers will be permanently deleted. This action cannot be undone." data-confirm-title="Delete Selected Suppliers?" data-confirm-ok="Delete Suppliers" data-confirm-type="danger">Delete Selected</button>
    <?php endif; ?>
    <label>Rows per page:</label>
    <select name="per_page" onchange="this.form.submit()">
      <option value="10" <?php if($per_page==10) echo 'selected';?>>10</option>
      <option value="25" <?php if($per_page==25) echo 'selected';?>>25</option>
      <option value="50" <?php if($per_page==50) echo 'selected';?>>50</option>
    </select>
  </div>
</div>

<div class="pagination">
  <?php if ($page>1): ?>
    <a href="?q=<?php echo urlencode($q); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $page-1; ?>">Prev</a>
  <?php endif; ?>
  <?php for ($p=1;$p<=$total_pages;$p++): ?>
    <a href="?q=<?php echo urlencode($q); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $p; ?>" <?php if($p==$page) echo 'class="active"'; ?>><?php echo $p; ?></a>
  <?php endfor; ?>
  <?php if ($page<$total_pages): ?>
    <a href="?q=<?php echo urlencode($q); ?>&per_page=<?php echo $per_page; ?>&page=<?php echo $page+1; ?>">Next</a>
  <?php endif; ?>
</div>
</form>

<script>
document.getElementById('select_all')?.addEventListener('change', function(e){
  document.querySelectorAll('input[name="selected[]"]').forEach(cb => cb.checked = e.target.checked);
});
</script>

<?php require_once 'includes/footer.php'; ?>
