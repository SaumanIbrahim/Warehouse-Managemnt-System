<?php
// setup.php - creates database (wms_db) and tables, seeds admin.
// WARNING: run once then delete for security.

$host='localhost';
$user='root';
$pass=''; // set accordingly
$db='wms_db';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_errno) die('Connect error: '.$conn->connect_error);

if (!$conn->query("CREATE DATABASE IF NOT EXISTS `".$db."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    die('DB create failed: '.$conn->error);
}
$conn->close();

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) die('DB select failed: '.$mysqli->connect_error);

// create tables in correct order
$queries = [];

// users
$queries[] = "CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  image VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// suppliers
$queries[] = "CREATE TABLE IF NOT EXISTS suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  contact VARCHAR(255),
  image VARCHAR(255) NULL,
  created_by INT NULL,
  updated_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// products
$queries[] = "CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  sku VARCHAR(100),
  image VARCHAR(255) NULL,
  supplier_id INT NULL,
  price DECIMAL(10,2) DEFAULT 0,
  stock INT DEFAULT 0,
  low_threshold INT DEFAULT 5,
  created_by INT NULL,
  updated_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// orders
$queries[] = "CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer VARCHAR(255),
  total DECIMAL(12,2) DEFAULT 0,
  status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// order_items
$queries[] = "CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  product_id INT,
  qty INT,
  price DECIMAL(10,2),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// activity_log
$queries[] = "CREATE TABLE IF NOT EXISTS activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// inventory movements
$queries[] = "CREATE TABLE IF NOT EXISTS inventory_movements (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

foreach ($queries as $q) {
    if (!$mysqli->query($q)) {
        echo 'Error: '. $mysqli->error ."<br>";
    } else {
        echo 'OK: Table created/exists<br>';
    }
}

// seed admin
$check = $mysqli->query("SELECT id FROM users WHERE username='admin' LIMIT 1");
if ($check && $check->num_rows == 0) {
    $pass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare("INSERT INTO users (username, password, role) VALUES (?,?, 'admin')");
    $usern = 'admin';
    $stmt->bind_param('ss', $usern, $pass);
    if ($stmt->execute()) echo 'Admin user created (admin/admin123) - please change immediately.<br>';
    else echo 'Admin insert failed: '. $stmt->error .'<br>';
    $stmt->close();
} else {
    echo 'Admin exists. Skipping.<br>';
}

echo '<hr>Setup complete. For security, delete setup.php after running.';
?>