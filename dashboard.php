<?php
$no_auth = false;
require_once 'includes/header.php';

$sup = $mysqli->query("SELECT COUNT(*) AS c FROM suppliers")->fetch_assoc()['c'] ?? 0;
$prod = $mysqli->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'] ?? 0;
$ord = $mysqli->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0;
$users = $mysqli->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;

$orders_today = $mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'] ?? 0;
$revenue_today = $mysqli->query("SELECT COALESCE(SUM(total),0) AS t FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['t'] ?? 0;
$revenue_month = $mysqli->query("SELECT COALESCE(SUM(total),0) AS t FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')")->fetch_assoc()['t'] ?? 0;
$revenue_year = $mysqli->query("SELECT COALESCE(SUM(total),0) AS t FROM orders WHERE YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['t'] ?? 0;
$low_count = $mysqli->query("SELECT COUNT(*) AS c FROM products WHERE stock <= low_threshold")->fetch_assoc()['c'] ?? 0;

$low = $mysqli->query("SELECT id,name,sku,stock,low_threshold FROM products WHERE stock <= low_threshold ORDER BY stock ASC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

$prod_chart = $mysqli->query("SELECT name,stock,low_threshold FROM products ORDER BY stock DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

$orders_chart = $mysqli->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') as mon, COUNT(*) as c, COALESCE(SUM(total),0) AS total
    FROM orders
    GROUP BY mon
    ORDER BY mon DESC
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);
$orders_chart = array_reverse($orders_chart);

$top_selling = $mysqli->query("
    SELECT p.name, SUM(oi.qty) AS sold, SUM(oi.qty * oi.price) AS revenue
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id=p.id
    GROUP BY oi.product_id
    ORDER BY sold DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$status_chart = $mysqli->query("
    SELECT status, COUNT(*) AS c
    FROM orders
    GROUP BY status
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="dashboard-header">
  <div>
    <h2>Dashboard</h2>
    <p style="color:var(--muted);margin:6px 0 0">Overview of warehouse performance, sales, stock, and alerts.</p>
  </div>
  <div class="dashboard-date">Today: <?php echo date("d M Y"); ?></div>
</div>

<div class="dashboard-kpi-grid">
  <div class="dashboard-kpi"><div class="label">Suppliers</div><div class="value"><?php echo e($sup); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Products</div><div class="value"><?php echo e($prod); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Total Orders</div><div class="value"><?php echo e($ord); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Orders Today</div><div class="value"><?php echo e($orders_today); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Revenue Today</div><div class="value"><?php echo e(number_format($revenue_today,0)); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Monthly Revenue</div><div class="value"><?php echo e(number_format($revenue_month,0)); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Yearly Revenue</div><div class="value"><?php echo e(number_format($revenue_year,0)); ?></div></div>
  <div class="dashboard-kpi"><div class="label">Low Stock</div><div class="value"><?php echo e($low_count); ?></div></div>
</div>

<div class="grid dashboard-chart-grid">
  <div class="card chart-card">
    <h3>Monthly Sales Revenue</h3>
    <canvas id="salesChart"></canvas>
  </div>
  <div class="card chart-card">
    <h3>Orders Per Month</h3>
    <canvas id="ordersChart"></canvas>
  </div>
</div>

<div class="grid dashboard-chart-grid" style="margin-top:16px">
  <div class="card chart-card">
    <h3>Stock vs Low Threshold</h3>
    <canvas id="stockChart"></canvas>
  </div>
  <div class="card chart-card">
    <h3>Top Selling Products</h3>
    <canvas id="topProductsChart"></canvas>
  </div>
</div>

<div class="grid" style="margin-top:16px">
  <div class="card">
    <h3>Low Stock Alerts</h3>
    <?php if(!$low): ?>
      <p><span class="badge badge-ok">All Good</span> All products are above threshold.</p>
    <?php else: ?>
      <div class="alert-list">
        <?php foreach($low as $l): ?>
          <div class="alert-item">
            <div>
              <strong><?php echo e($l['name']); ?></strong>
              <div style="color:var(--muted)">SKU: <?php echo e($l['sku']); ?> | Threshold: <?php echo e($l['low_threshold']); ?></div>
            </div>
            <span class="badge badge-low"><?php echo e($l['stock']); ?> left</span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Order Status Summary</h3>
    <canvas id="statusChart"></canvas>
  </div>
</div>

<div class="card" style="margin-top:16px">
  <h3>Quick Reports</h3>
  <div class="report-actions">
    <a class="btn" href="reports.php">Open Reports</a>
    <a class="btn" href="export.php?type=orders">Export Orders CSV</a>
    <a class="btn" href="sales_report_print.php" target="_blank">Printable Sales Report</a>
  </div>
</div>

<script>
const monthLabels = <?php echo json_encode(array_column($orders_chart,'mon')); ?>;
const orderCounts = <?php echo json_encode(array_map('intval', array_column($orders_chart,'c'))); ?>;
const salesTotals = <?php echo json_encode(array_map('floatval', array_column($orders_chart,'total'))); ?>;

const pLabels = <?php echo json_encode(array_column($prod_chart,'name')); ?>;
const pStocks = <?php echo json_encode(array_map('intval', array_column($prod_chart,'stock'))); ?>;
const pThresholds = <?php echo json_encode(array_map('intval', array_column($prod_chart,'low_threshold'))); ?>;

const topLabels = <?php echo json_encode(array_column($top_selling,'name')); ?>;
const topSold = <?php echo json_encode(array_map('intval', array_column($top_selling,'sold'))); ?>;

const statusLabels = <?php echo json_encode(array_column($status_chart,'status')); ?>;
const statusCounts = <?php echo json_encode(array_map('intval', array_column($status_chart,'c'))); ?>;

const commonOptions = {
  responsive:true,
  maintainAspectRatio:false,
  plugins:{
    legend:{position:'bottom'}
  }
};

new Chart(document.getElementById('salesChart'), {
  type:'line',
  data:{
    labels:monthLabels,
    datasets:[{
      label:'Sales Revenue',
      data:salesTotals,
      tension:.35,
      fill:true
    }]
  },
  options:commonOptions
});

new Chart(document.getElementById('ordersChart'), {
  type:'bar',
  data:{
    labels:monthLabels,
    datasets:[{
      label:'Orders',
      data:orderCounts
    }]
  },
  options:commonOptions
});

new Chart(document.getElementById('stockChart'), {
  type:'bar',
  data:{
    labels:pLabels,
    datasets:[
      {label:'Current Stock', data:pStocks},
      {label:'Low Threshold', data:pThresholds}
    ]
  },
  options:commonOptions
});

new Chart(document.getElementById('topProductsChart'), {
  type:'bar',
  data:{
    labels:topLabels,
    datasets:[{
      label:'Units Sold',
      data:topSold
    }]
  },
  options:{
    ...commonOptions,
    indexAxis:'y'
  }
});

new Chart(document.getElementById('statusChart'), {
  type:'doughnut',
  data:{
    labels:statusLabels,
    datasets:[{
      label:'Orders',
      data:statusCounts
    }]
  },
  options:commonOptions
});
</script>

<?php require_once 'includes/footer.php'; ?>
