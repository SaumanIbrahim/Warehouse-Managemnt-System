<?php
$no_auth = false;
require_once 'includes/header.php';

$today_sales = $mysqli->query("SELECT COALESCE(SUM(total),0) AS total FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['total'] ?? 0;
$week_sales = $mysqli->query("SELECT COALESCE(SUM(total),0) AS total FROM orders WHERE YEARWEEK(created_at, 1)=YEARWEEK(CURDATE(), 1)")->fetch_assoc()['total'] ?? 0;
$month_sales = $mysqli->query("SELECT COALESCE(SUM(total),0) AS total FROM orders WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())")->fetch_assoc()['total'] ?? 0;
$year_sales = $mysqli->query("SELECT COALESCE(SUM(total),0) AS total FROM orders WHERE YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['total'] ?? 0;

$orders_today = $mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'] ?? 0;
$orders_week = $mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE YEARWEEK(created_at, 1)=YEARWEEK(CURDATE(), 1)")->fetch_assoc()['c'] ?? 0;
$orders_month = $mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())")->fetch_assoc()['c'] ?? 0;
$orders_year = $mysqli->query("SELECT COUNT(*) AS c FROM orders WHERE YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['c'] ?? 0;

$avg_order = $mysqli->query("SELECT COALESCE(AVG(total),0) AS avg_total FROM orders")->fetch_assoc()['avg_total'] ?? 0;

$best = $mysqli->query("
    SELECT p.name, SUM(oi.qty) AS qty, SUM(oi.qty * oi.price) AS revenue
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id=p.id
    GROUP BY oi.product_id
    ORDER BY qty DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$monthly = $mysqli->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS period, COUNT(*) AS orders_count, COALESCE(SUM(total),0) AS sales
    FROM orders
    GROUP BY period
    ORDER BY period DESC
    LIMIT 12
")->fetch_all(MYSQLI_ASSOC);
?>

<h2>Reports</h2>

<div class="dashboard-kpi-grid">
  <div class="dashboard-kpi">
    <div class="label">Sales Today</div>
    <div class="value"><?php echo e(number_format($today_sales,2)); ?></div>
    <small><?php echo e($orders_today); ?> orders</small>
  </div>

  <div class="dashboard-kpi">
    <div class="label">Sales This Week</div>
    <div class="value"><?php echo e(number_format($week_sales,2)); ?></div>
    <small><?php echo e($orders_week); ?> orders</small>
  </div>

  <div class="dashboard-kpi">
    <div class="label">Sales This Month</div>
    <div class="value"><?php echo e(number_format($month_sales,2)); ?></div>
    <small><?php echo e($orders_month); ?> orders</small>
  </div>

  <div class="dashboard-kpi">
    <div class="label">Sales This Year</div>
    <div class="value"><?php echo e(number_format($year_sales,2)); ?></div>
    <small><?php echo e($orders_year); ?> orders</small>
  </div>

  <div class="dashboard-kpi">
    <div class="label">Average Order Value</div>
    <div class="value"><?php echo e(number_format($avg_order,2)); ?></div>
    <small>All-time average</small>
  </div>
</div>

<div class="card">
  <h3>Download Sales Data</h3>
  <p style="color:var(--muted)">Export sales orders by day, week, month, year, or all records.</p>

  <form method="get" action="export.php" class="form-row" style="margin-top:12px">
    <input type="hidden" name="type" value="sales">

    <select name="period" id="periodSelect">
      <option value="all">All Sales</option>
      <option value="date">By Date</option>
      <option value="week">By Week</option>
      <option value="month">By Month</option>
      <option value="year">By Year</option>
    </select>

    <input type="date" name="date" id="dateInput">
    <input type="week" name="week" id="weekInput" style="display:none">
    <input type="month" name="month" id="monthInput" style="display:none">

    <select name="year" id="yearInput" style="display:none">
      <?php for($y = date('Y'); $y >= date('Y') - 10; $y--): ?>
        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
      <?php endfor; ?>
    </select>

    <button type="submit">Download Sales CSV</button>
  </form>

  <div class="report-actions">
    <a class="btn" href="export.php?type=orders">Export All Orders CSV</a>
    <a class="btn" href="export.php?type=products">Export Products CSV</a>
    <a class="btn" href="export.php?type=inventory">Export Inventory History CSV</a>
    <a class="btn" href="sales_report_print.php" target="_blank">Printable Sales Report</a>
  </div>
</div>

<div class="grid" style="margin-top:16px">
  <div class="card">
    <h3>Top Selling Products</h3>
    <table class="table">
      <thead><tr><th>Product</th><th>Total Sold</th><th>Revenue</th></tr></thead>
      <tbody>
        <?php if($best): ?>
          <?php foreach($best as $b): ?>
          <tr>
            <td><?php echo e($b['name']); ?></td>
            <td><?php echo e($b['qty']); ?></td>
            <td><?php echo e(number_format($b['revenue'],2)); ?></td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="3" style="text-align:center">No sales data yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>Monthly Sales Trend</h3>
    <table class="table">
      <thead><tr><th>Month</th><th>Orders</th><th>Sales</th></tr></thead>
      <tbody>
        <?php if($monthly): ?>
          <?php foreach($monthly as $m): ?>
          <tr>
            <td><?php echo e($m['period']); ?></td>
            <td><?php echo e($m['orders_count']); ?></td>
            <td><?php echo e(number_format($m['sales'],2)); ?></td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="3" style="text-align:center">No monthly sales data yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const periodSelect = document.getElementById('periodSelect');
const dateInput = document.getElementById('dateInput');
const weekInput = document.getElementById('weekInput');
const monthInput = document.getElementById('monthInput');
const yearInput = document.getElementById('yearInput');

function updatePeriodInputs(){
  dateInput.style.display = 'none';
  weekInput.style.display = 'none';
  monthInput.style.display = 'none';
  yearInput.style.display = 'none';

  if(periodSelect.value === 'date') dateInput.style.display = '';
  if(periodSelect.value === 'week') weekInput.style.display = '';
  if(periodSelect.value === 'month') monthInput.style.display = '';
  if(periodSelect.value === 'year') yearInput.style.display = '';
}

periodSelect.addEventListener('change', updatePeriodInputs);
updatePeriodInputs();
</script>

<?php require_once 'includes/footer.php'; ?>
