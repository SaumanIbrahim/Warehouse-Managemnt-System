<?php
// header.php - prints the top HTML and optionally requires auth.
// To skip auth on a page (login/setup) set $no_auth = true BEFORE including this file.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/functions.php';

// If $no_auth is empty, enforce login
if (empty($no_auth)) {
    require_login();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WMS</title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header class="topbar">
  <div class="topbar-main">
    <div class="brand">📦 WMS</div>
    <button type="button" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
    <button type="button" class="hamburger" id="hamburgerBtn" aria-label="Open menu" aria-expanded="false">
      <span></span>
      <span></span>
      <span></span>
    </button>
  </div>

  <nav class="nav" id="mainNav">
    <a href="dashboard.php">Dashboard</a>
    <a href="suppliers.php">Suppliers</a>
    <a href="products.php">Products</a>
    <a href="orders.php">Orders</a>
    <a href="inventory_history.php">Inventory History</a>
    <a href="reports.php">Reports</a>
    <?php if (is_admin()): ?><a href="users.php">Users</a><?php endif; ?>
    <?php if (is_admin()): ?><a href="activity_log.php">Activity Log</a><?php endif; ?>
    <a href="logout.php" class="right">Logout</a>
  </nav>
</header>
<main class="container">
