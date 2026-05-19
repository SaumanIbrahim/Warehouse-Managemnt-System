<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $password === '' || $confirm === '') {
        $error = "All fields are required.";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $check = $mysqli->prepare("SELECT id FROM users WHERE username=? LIMIT 1");
        $check->bind_param('s', $username);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if ($exists) {
            $error = "Username already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'staff';

            $stmt = $mysqli->prepare("INSERT INTO users(username, password, role) VALUES(?, ?, ?)");
            $stmt->bind_param('sss', $username, $hash, $role);

            if ($stmt->execute()) {
                $message = "Account created successfully. You can now sign in.";
            } else {
                $error = "Account could not be created.";
            }
            $stmt->close();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Account - WMS</title>
<style>
*{box-sizing:border-box}
body{
    margin:0;
    min-height:100vh;
    font-family:Inter,Arial,sans-serif;
    background:
      radial-gradient(circle at top right, rgba(124,58,237,.35), transparent 35%),
      linear-gradient(135deg,#111827,#0f172a);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.auth-card{
    width:100%;
    max-width:450px;
    background:#fff;
    padding:42px;
    border-radius:24px;
    box-shadow:0 24px 70px rgba(0,0,0,.35);
}
h1{margin:0 0 8px;text-align:center;color:#111827}
.sub{text-align:center;color:#6b7280;margin-bottom:26px}
.field{margin-bottom:16px}
.field label{display:block;font-weight:700;margin-bottom:7px;color:#374151}
.field input{
    width:100%;
    padding:14px;
    border:1px solid #d1d5db;
    border-radius:12px;
    font-size:15px;
    outline:none;
}
.field input:focus{border-color:#7c3aed;box-shadow:0 0 0 4px rgba(124,58,237,.12)}
.btn{
    width:100%;
    border:none;
    border-radius:12px;
    padding:14px;
    background:#7c3aed;
    color:white;
    font-weight:800;
    font-size:16px;
    cursor:pointer;
}
.btn:hover{background:#6d28d9}
.msg,.error{
    padding:12px;
    border-radius:12px;
    margin-bottom:16px;
    font-weight:700;
}
.msg{background:#dcfce7;color:#166534}
.error{background:#fee2e2;color:#991b1b}
.auth-link{text-align:center;margin-top:22px;color:#6b7280}
.auth-link a{color:#7c3aed;font-weight:800;text-decoration:none}
</style>
</head>
<body>
<div class="auth-card">
    <h1>Create Account</h1>
    <p class="sub">New accounts are created as staff users.</p>

    <?php if($message): ?><div class="msg"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if($error): ?><div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

    <form method="post">
        <div class="field">
            <label>Username</label>
            <input type="text" name="username" required autocomplete="username">
        </div>

        <div class="field">
            <label>Password</label>
            <input type="password" name="password" required autocomplete="new-password">
        </div>

        <div class="field">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required autocomplete="new-password">
        </div>

        <button class="btn" type="submit">Create Account</button>
    </form>

    <div class="auth-link">
        Already have an account? <a href="index.php">Sign In</a>
    </div>
</div>
</body>
</html>
