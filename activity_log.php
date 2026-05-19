<?php
$no_auth = false;
require_once 'includes/header.php';

if (!is_admin()) die('Access denied');

// Pagination setup
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = intval($_GET['per'] ?? 25); // default 25 rows per page
$offset = ($page - 1) * $per_page;

// Count total logs
$stmt = $mysqli->prepare("SELECT COUNT(*) FROM activity_log");
$stmt->execute();
$stmt->bind_result($total_rows);
$stmt->fetch();
$stmt->close();

$total_pages = ceil($total_rows / $per_page);

// Fetch logs for current page
$stmt = $mysqli->prepare("
    SELECT a.*, u.username 
    FROM activity_log a 
    LEFT JOIN users u ON a.user_id = u.id 
    ORDER BY a.id DESC 
    LIMIT ?, ?
");
$stmt->bind_param('ii', $offset, $per_page);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<h2>Activity Log</h2>

<div class="rows-per-page" style="margin-bottom:10px;">
    <form method="get">
        <label>Rows per page:</label>
        <select name="per" onchange="this.form.submit()">
            <?php foreach([10,25,50,100] as $n): ?>
                <option value="<?php echo $n; ?>" <?php if($per_page==$n) echo 'selected'; ?>><?php echo $n; ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="activity-card">
    <table class="activity-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Action</th>
                <th>Time</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows): ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?php echo e($r['id']); ?></td>
                        <td><?php echo e($r['username']); ?></td>
                        <td class="wrap-action"><?php echo e($r['action']); ?></td>
                        <td><?php echo e($r['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">No activity logs found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="pagination" style="margin-top:10px;">
    <?php if ($page>1): ?>
        <a href="?page=<?php echo $page-1; ?>&per=<?php echo $per_page; ?>">&laquo; Prev</a>
    <?php endif; ?>
    <?php for ($p=1;$p<=$total_pages;$p++): ?>
        <a href="?page=<?php echo $p; ?>&per=<?php echo $per_page; ?>" <?php if($p==$page) echo 'class="active"'; ?>><?php echo $p; ?></a>
    <?php endfor; ?>
    <?php if ($page<$total_pages): ?>
        <a href="?page=<?php echo $page+1; ?>&per=<?php echo $per_page; ?>">Next &raquo;</a>
    <?php endif; ?>
</div>

<style>
h2 {
    font-family: 'Arial', sans-serif;
    margin-bottom: 12px;
    color: #333;
}

.activity-card {
    background: #fff;
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.activity-table {
    width: 100%;
    border-collapse: collapse;
    font-family: 'Arial', sans-serif;
    font-size: 14px;
    min-width: 600px;
}

.activity-table th, .activity-table td {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

.activity-table td.wrap-action {
    word-break: break-word;  /* only action wraps */
    white-space: normal;
    max-width: 300px; /* optional: limit width */
}

.activity-table thead {
    background: #007bff;
    color: #fff;
}

.activity-table tbody tr:nth-child(even) {
    background: #f9f9f9;
}

.activity-table tbody tr:hover {
    background: #e0f0ff;
    transition: background 0.2s;
}

.activity-table th {
    position: sticky;
    top: 0;
}

.pagination {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.pagination a {
    padding: 5px 10px;
    border: 1px solid #ddd;
    text-decoration: none;
    color: #333;
    border-radius: 4px;
}

.pagination a:hover {
    background: #007bff;
    color: #fff;
}

.pagination a.active {
    background: #007bff;
    color: #fff;
    border-color: #007bff;
}

@media (max-width: 600px) {
    .activity-table th, .activity-table td {
        padding: 8px 6px;
        font-size: 12px;
    }
}

html.dark-mode h2{color:#f8fafc;}
html.dark-mode .activity-card{background:#1e293b;border:1px solid #334155;box-shadow:none;}
html.dark-mode .activity-table{background:#1e293b;color:#f8fafc;}
html.dark-mode .activity-table thead{background:#0f172a;color:#f8fafc;}
html.dark-mode .activity-table th{background:#0f172a;color:#f8fafc;border-color:#334155;}
html.dark-mode .activity-table td{background:#1e293b;color:#f8fafc;border-color:#334155;}
html.dark-mode .activity-table tbody tr:nth-child(even),
html.dark-mode .activity-table tbody tr:nth-child(odd){background:#1e293b;color:#f8fafc;}
html.dark-mode .activity-table tbody tr:hover{background:#253449;}
html.dark-mode .pagination a{background:#1e293b;color:#f8fafc;border-color:#334155;}
html.dark-mode .pagination a.active,
html.dark-mode .pagination a:hover{background:#2563eb;color:#fff;}

</style>

<?php require_once 'includes/footer.php'; ?>
