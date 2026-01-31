<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
requireLogin('admin');

$conn = getDBConnection();

$total_users = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;
$total_employees = $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'] ?? 0;
$total_bills = $conn->query("SELECT COUNT(*) AS c FROM bills")->fetch_assoc()['c'] ?? 0;
$unpaid_bills = $conn->query("SELECT COUNT(*) AS c FROM bills WHERE status = 'unpaid'")->fetch_assoc()['c'] ?? 0;

include __DIR__ . '/includes/header.php';
?>
    <div class="dashboard-stats">
        <div class="stat-card"><h3><?php echo intval($total_users); ?></h3><p>Total Users</p></div>
        <div class="stat-card"><h3><?php echo intval($total_employees); ?></h3><p>Total Employees</p></div>
        <div class="stat-card"><h3><?php echo intval($total_bills); ?></h3><p>Total Bills</p></div>
        <div class="stat-card"><h3><?php echo intval($unpaid_bills); ?></h3><p>Unpaid Bills</p></div>
    </div>
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>