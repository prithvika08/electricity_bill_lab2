<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
require_once 'lib/billing.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $meter_id = trim($_POST['meter_id']);
    $previous_reading = floatval($_POST['previous_reading']);
    $current_reading = floatval($_POST['current_reading']);
    $customer_name = trim($_POST['customer_name']);

    $stmt = $conn->prepare("SELECT u.id, u.service_number, u.meter_id, c.rate_per_unit, c.tax_rate FROM users u JOIN categories c ON u.category_id = c.id WHERE u.meter_id = ?");
    $stmt->bind_param("s", $meter_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        $units_consumed = $current_reading - $previous_reading;
        if ($units_consumed < 0) {
            $message = '<div class="alert alert-error">Current reading must be greater than previous reading!</div>';
        } else {
            $pending_stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount),0) as pending FROM bills WHERE user_id = ? AND status = 'unpaid'");
            $pending_stmt->bind_param("i", $user['id']);
            $pending_stmt->execute();
            $pending_amount = $pending_stmt->get_result()->fetch_assoc()['pending'] ?? 0;

            $bill_calc = calculateBill($units_consumed, $user['rate_per_unit'], $user['tax_rate'], $pending_amount);

            if ($units_consumed == 0) {
                $bill_calc['tax_amount'] = round(($bill_calc['base_amount'] + $pending_amount) * ($user['tax_rate'] / 100), 2);
                $bill_calc['total_amount'] = round($bill_calc['base_amount'] + $bill_calc['tax_amount'] + $pending_amount, 2);
            }

            $bill_number = generateBillNumber();
            $bill_date = date('Y-m-d');
            $due_date_without_fine = date('Y-m-d', strtotime('+15 days'));
            $due_date_with_fine = date('Y-m-d', strtotime('+30 days'));

            $insert_stmt = $conn->prepare("INSERT INTO bills (bill_number, user_id, service_number, meter_id, previous_reading, current_reading, units_consumed, rate_per_unit, base_amount, tax_amount, pending_amount, total_amount, bill_date, due_date_without_fine, due_date_with_fine, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid')");
            $insert_stmt->bind_param("sisssddddddddsss", $bill_number, $user['id'], $user['service_number'], $meter_id, $previous_reading, $current_reading, $units_consumed, $user['rate_per_unit'], $bill_calc['base_amount'], $bill_calc['tax_amount'], $pending_amount, $bill_calc['total_amount'], $bill_date, $due_date_without_fine, $due_date_with_fine);

            if ($insert_stmt->execute()) {
                $reading_stmt = $conn->prepare("INSERT INTO meter_readings (user_id, meter_id, previous_reading, current_reading, reading_date) VALUES (?, ?, ?, ?, ?)");
                $reading_stmt->bind_param("isdds", $user['id'], $meter_id, $previous_reading, $current_reading, $bill_date);
                $reading_stmt->execute();

                $message = '<div class="alert alert-success">Bill generated successfully! Bill Number: ' . e($bill_number) . '</div>';
            } else {
                $message = '<div class="alert alert-error">Error generating bill: ' . e($conn->error) . '</div>';
            }
        }
    } else {
        $message = '<div class="alert alert-error">Meter ID not found!</div>';
    }
}

$users = $conn->query("SELECT meter_id, customer_name, service_number FROM users ORDER BY customer_name");
include __DIR__ . '/includes/header.php';
?>
    <?php echo $message; ?>
    <!-- generate bill form (as previously) -->
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>