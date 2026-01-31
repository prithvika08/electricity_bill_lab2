<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
require_once 'lib/utils.php';
requireLogin('employee');

if (!isset($_SESSION['employee_id'])) {
    header('Location: index.php');
    exit();
}

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reading'])) {
    $meter_id = trim($_POST['meter_id']);
    $current = floatval($_POST['current_reading']);
    $date = $_POST['reading_date'];

    $q = $conn->prepare("SELECT id FROM users WHERE LOWER(meter_id) = LOWER(?)");
    $q->bind_param("s", $meter_id);
    $q->execute();
    $res = $q->get_result();

    if ($res->num_rows === 1) {
        $uid = $res->fetch_assoc()['id'];

        $p = $conn->prepare("SELECT current_reading FROM meter_readings WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $p->bind_param("i", $uid);
        $p->execute();
        $pr = $p->get_result();

        $prev = ($pr->num_rows > 0) ? $pr->fetch_assoc()['current_reading'] : 0;

        $ins = $conn->prepare("INSERT INTO meter_readings (user_id, meter_id, previous_reading, current_reading, reading_date, employee_id) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->bind_param("isddsi", $uid, $meter_id, $prev, $current, $date, $_SESSION['employee_id']);

        $message = $ins->execute() ? "✅ Meter reading added successfully" : "❌ Failed to add meter reading";
    } else {
        $message = "❌ Meter ID not found";
    }
}

$recent_readings = $conn->query("SELECT mr.*, u.customer_name, u.service_number FROM meter_readings mr JOIN users u ON mr.user_id = u.id WHERE mr.employee_id = " . intval($_SESSION['employee_id']) . " ORDER BY mr.id DESC LIMIT 10");
include __DIR__ . '/includes/header.php';
?>
    <?php if ($message): ?><p><?php echo e($message); ?></p><?php endif; ?>

    <h3>Add Meter Reading</h3>
    <form method="POST">
        <input type="hidden" name="add_reading" value="1">
        <input type="text" name="meter_id" placeholder="Meter ID" required>
        <input type="number" step="0.01" name="current_reading" placeholder="Current Reading" required>
        <input type="date" name="reading_date" value="<?php echo date('Y-m-d'); ?>" required>
        <button class="btn btn-primary">Save Reading</button>
    </form>

    <h3 style="margin-top:30px;">Recent Readings</h3>
    <table>
        <tr><th>Date</th><th>Service No</th><th>Customer</th><th>Meter</th><th>Previous</th><th>Current</th><th>Units</th></tr>
        <?php while ($r = $recent_readings->fetch_assoc()): ?>
        <tr>
            <td><?php echo formatDate($r['reading_date']); ?></td>
            <td><?php echo e($r['service_number']); ?></td>
            <td><?php echo e($r['customer_name']); ?></td>
            <td><?php echo e($r['meter_id']); ?></td>
            <td><?php echo $r['previous_reading']; ?></td>
            <td><?php echo $r['current_reading']; ?></td>
            <td><?php echo $r['current_reading'] - $r['previous_reading']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>