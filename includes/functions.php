<?php
// shared helpers and auth utilities
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

function e($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function log_action($user_id, $action) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO activity_log (user_id, action) VALUES (?, ?)");
    if ($stmt) {
        $stmt->bind_param("is", $user_id, $action);
        $stmt->execute();
        $stmt->close();
    }
}

function upload_image($field, $folder, $old_file = '') {
    if (empty($_FILES[$field]['name']) || empty($_FILES[$field]['tmp_name'])) {
        return $old_file;
    }

    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return $old_file;
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        return $old_file;
    }

    $base_dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($base_dir)) {
        mkdir($base_dir, 0777, true);
    }

    $new_name = time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
    $dest = $base_dir . '/' . $new_name;

    if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        if ($old_file && file_exists($base_dir . '/' . $old_file)) {
            @unlink($base_dir . '/' . $old_file);
        }
        return $new_name;
    }

    return $old_file;
}

function image_or_placeholder($folder, $file, $type = 'image') {
    if ($file && file_exists(__DIR__ . '/../uploads/' . $folder . '/' . $file)) {
        return 'uploads/' . $folder . '/' . $file;
    }

    if ($type === 'user') {
        return 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="100%" height="100%" rx="14" fill="#e2e8f0"/><text x="50%" y="55%" text-anchor="middle" font-size="32" fill="#475569">👤</text></svg>');
    }

    if ($type === 'supplier') {
        return 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="100%" height="100%" rx="14" fill="#e2e8f0"/><text x="50%" y="55%" text-anchor="middle" font-size="30" fill="#475569">🏢</text></svg>');
    }

    return 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="100%" height="100%" rx="14" fill="#e2e8f0"/><text x="50%" y="55%" text-anchor="middle" font-size="30" fill="#475569">📦</text></svg>');
}

?>