<?php
require_once 'includes/header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    // simple: allow reset by new password (in real world use email token)
    $new = $_POST['new_password'] ?? '';
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($r) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $r['id']);
        $stmt->execute();
        $stmt->close();
        log_action($r['id'], 'Password reset (manual)');
        $msg = 'Password updated. Please login.';
    } else {
        $err = 'User not found';
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Password Reset</title>
<link rel="stylesheet" href="/assets/css/style.css"></head><body>
<div class="container auth">
<h2>Reset Password</h2>
<?php if (!empty($msg)) echo '<div class="success">'.e($msg).'</div>'; ?>
<?php if (!empty($err)) echo '<div class="error">'.e($err).'</div>'; ?>
<form method="post">
    <label>Username<input name="username" required></label>
    <label>New Password<input name="new_password" type="password" required></label>
    <button type="submit">Reset</button>
</form>
<p><a href="index.php">Back to login</a></p>
</div></body></html>