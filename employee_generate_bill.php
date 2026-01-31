<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
require_once 'lib/billing.php';
requireLogin('employee');

$conn = getDBConnection();
$message = '';
$bill = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $service = trim($_POST['service_number']);
    $rate    = floatval($_POST['rate_per_unit']);
    $tax     = floatval($_POST['tax_rate']);

    $stmt = $conn->prepare(
        "SELECT u.id AS user_id, u.customer_name, u.service_number, u.meter_id, mr.previous_reading, mr.current_reading
         FROM users u
         JOIN meter_readings mr ON mr.user_id = u.id
         WHERE u.service_number = ?
         ORDER BY mr.id DESC
         LIMIT 1"
    );
    $stmt->bind_param("s", $service);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $r = $res->fetch_assoc();
        $prev  = (float)$r['previous_reading'];
        $curr  = (float)$r['current_reading'];
        $units = $curr - $prev;

        if ($units < 0) {
            $message = "❌ Invalid meter readings";
        } else {
            $calc   = calculateBill($units, $rate, $tax);
            $billNo = generateBillNumber();

            $ins = $conn->prepare(
                "INSERT INTO bills
                (bill_number, service_number, meter_id, user_id, previous_reading, current_reading, units_consumed, rate_per_unit, base_amount, tax_amount, total_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid')"
            );

            $ins->bind_param(
                "sssiddddddd",
                $billNo,
                $r['service_number'],
                $r['meter_id'],
                $r['user_id'],
                $prev,
                $curr,
                $units,
                $rate,
                $calc['base_amount'],
                $calc['tax_amount'],
                $calc['total_amount']
            );

            if ($ins->execute()) {
                $bill = [
                    'bill_number' => $billNo,
                    'customer'    => $r['customer_name'],
                    'service'     => $r['service_number'],
                    'meter'       => $r['meter_id'],
                    'previous'    => $prev,
                    'current'     => $curr,
                    'units'       => $units,
                    'rate'        => $rate,
                    'amount'      => $calc['total_amount']
                ];
                $message = "✅ Bill generated successfully";
            } else {
                $message = "❌ Failed to generate bill";
            }
        }
    } else {
        $message = "❌ No meter reading found for this service number";
    }
}

include __DIR__ . '/includes/header.php';
?>
    <?php if ($message): ?><div class="alert"><?php echo e($message); ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group"><label>Service Number</label><input type="text" name="service_number" required></div>
        <div class="form-group"><label>Rate per Unit</label><input type="number" step="0.01" name="rate_per_unit" required></div>
        <div class="form-group"><label>Tax (%)</label><input type="number" step="0.01" name="tax_rate" required></div>
        <button class="btn btn-primary">Generate Bill</button>
    </form>

    <?php if ($bill): ?>
        <h3>Generated Bill</h3>
        <table>
            <tr><th>Bill No</th><td><?php echo e($bill['bill_number']); ?></td></tr>
            <tr><th>Customer</th><td><?php echo e($bill['customer']); ?></td></tr>
            <tr><th>Service No</th><td><?php echo e($bill['service']); ?></td></tr>
            <tr><th>Meter ID</th><td><?php echo e($bill['meter']); ?></td></tr>
            <tr><th>Previous Reading</th><td><?php echo e($bill['previous']); ?></td></tr>
            <tr><th>Current Reading</th><td><?php echo e($bill['current']); ?></td></tr>
            <tr><th>Units Consumed</th><td><?php echo e($bill['units']); ?></td></tr>
            <tr><th>Rate / Unit</th><td>₹<?php echo number_format($bill['rate'], 2); ?></td></tr>
            <tr><th>Total Amount</th><td>₹<?php echo number_format($bill['amount'], 2); ?></td></tr>
        </table>
    <?php endif; ?>

<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>