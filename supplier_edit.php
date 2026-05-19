<?php
$no_auth = false;
require_once 'includes/header.php';
if (!is_admin()) die('Access denied');

$id = (int)($_GET['id'] ?? 0);
$stmt = $mysqli->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->bind_param("i",$id);
$stmt->execute(); 
$res = $stmt->get_result()->fetch_assoc(); 
$stmt->close();

if (!$res) { die('Not found'); }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $image = upload_image('image', 'suppliers', $res['image'] ?? '');

    $stmt = $mysqli->prepare("UPDATE suppliers SET name=?, contact=?, image=?, updated_by=?, updated_at=NOW() WHERE id=?");
    $stmt->bind_param("sssii",$name,$contact,$image,$_SESSION['user_id'],$id);
    $stmt->execute(); 
    $stmt->close();

    log_action($_SESSION['user_id'], 'Edited supplier id '.$id);
    header('Location: suppliers.php'); exit;
}
?>

<h2>Edit Supplier</h2>

<div class="card" style="margin-top:12px">
  <form method="post" enctype="multipart/form-data" class="form-row">
    <div style="flex:0 0 90px">
      <img class="image-preview-large" src="<?php echo e(image_or_placeholder('suppliers', $res['image'] ?? '', 'supplier')); ?>" alt="Supplier">
    </div>
    <input name="name" value="<?php echo e($res['name']); ?>" required>
    <input name="contact" value="<?php echo e($res['contact']); ?>">
    <input type="file" name="image" accept="image/*">
    <button>Save</button>
  </form>
</div>

<p><a class="back-btn" href="suppliers.php">← Back</a></p>

<?php require_once 'includes/footer.php'; ?>
