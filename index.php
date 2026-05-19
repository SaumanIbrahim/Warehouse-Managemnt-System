<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter username and password.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>WMS Login</title>
<style>
*{box-sizing:border-box}
body{
    margin:0;
    min-height:100vh;
    font-family:Inter,Arial,sans-serif;
    background:
      radial-gradient(circle at top left, rgba(79,70,229,.35), transparent 35%),
      linear-gradient(135deg,#0f172a,#1e293b);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.auth-wrap{
    width:100%;
    max-width:980px;
    display:grid;
    grid-template-columns:1.1fr .9fr;
    background:#fff;
    border-radius:24px;
    overflow:hidden;
    box-shadow:0 24px 70px rgba(0,0,0,.35);
}
.auth-info{
    background:linear-gradient(135deg,#4f46e5,#7c3aed);
    color:#fff;
    padding:48px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}
.auth-info h1{font-size:38px;margin:0 0 14px}
.auth-info p{font-size:16px;line-height:1.7;opacity:.95}
.auth-card{padding:46px}
.auth-card h2{margin:0 0 6px;color:#111827;font-size:28px}
.auth-card .sub{margin:0 0 28px;color:#6b7280}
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
.field input:focus{border-color:#4f46e5;box-shadow:0 0 0 4px rgba(79,70,229,.12)}
.btn{
    width:100%;
    border:none;
    border-radius:12px;
    padding:14px;
    background:#4f46e5;
    color:white;
    font-weight:800;
    font-size:16px;
    cursor:pointer;
}
.btn:hover{background:#4338ca}
.error{
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:12px;
    margin-bottom:16px;
    font-weight:700;
}
.auth-link{text-align:center;margin-top:22px;color:#6b7280}
.auth-link a{color:#4f46e5;font-weight:800;text-decoration:none}
@media(max-width:760px){
    .auth-wrap{grid-template-columns:1fr}
    .auth-info{display:none}
    .auth-card{padding:30px}
}
</style>
</head>
<body>
<div class="auth-wrap">
    <section class="auth-info">
        <h1>Warehouse Management System</h1>
        <p>Manage products, suppliers, orders, users, and stock activity from one clean dashboard.</p>
    </section>

    <section class="auth-card">
        <h2>Sign in</h2>
        <p class="sub">Enter your credentials to continue.</p>

        <?php if($error): ?>
            <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="field">
                <label>Username</label>
                <input type="text" name="username" required autocomplete="username">
            </div>

            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required autocomplete="current-password">
            </div>

            <button class="btn" type="submit">Sign In</button>
        </form>

        <div class="auth-link">
            Don’t have an account? <a href="register.php">Create Account</a>
        </div>
    </section>
</div>
</body>
</html>
