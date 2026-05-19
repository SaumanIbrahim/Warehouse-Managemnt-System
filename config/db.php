<?php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = ''; // set if needed
$DB_NAME = 'wms_db';

$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    // Friendly error, don't expose credentials
    die("Database connection failed: (" . $mysqli->connect_errno . ") " . $mysqli->connect_error . ".\nPlease run setup.php to create the database and tables.");
}
$mysqli->set_charset('utf8mb4');

// Auto-upgrade for FYP features
function wms_column_exists($mysqli, $table, $column) {
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) AS c
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
        AND COLUMN_NAME = ?
    ");
    if (!$stmt) return false;

    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return !empty($row['c']);
}



if (!wms_column_exists($mysqli, 'products', 'image')) {
    @$mysqli->query("ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL AFTER sku");
}

if (!wms_column_exists($mysqli, 'suppliers', 'image')) {
    @$mysqli->query("ALTER TABLE suppliers ADD COLUMN image VARCHAR(255) NULL AFTER contact");
}

if (!wms_column_exists($mysqli, 'users', 'image')) {
    @$mysqli->query("ALTER TABLE users ADD COLUMN image VARCHAR(255) NULL AFTER role");
}

if (!wms_column_exists($mysqli, 'products', 'supplier_id')) {
    @$mysqli->query("ALTER TABLE products ADD COLUMN supplier_id INT NULL AFTER sku");
}

if (!wms_column_exists($mysqli, 'orders', 'status')) {
    @$mysqli->query("ALTER TABLE orders ADD COLUMN status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending' AFTER total");
}

@$mysqli->query("CREATE TABLE IF NOT EXISTS inventory_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NULL,
  movement_type ENUM('stock_in','stock_out','adjustment','order') NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  qty_before INT NOT NULL DEFAULT 0,
  qty_after INT NOT NULL DEFAULT 0,
  reference_type VARCHAR(50) NULL,
  reference_id INT NULL,
  note TEXT NULL,
  user_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
?>
