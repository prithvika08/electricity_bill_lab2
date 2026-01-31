<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
require_once 'lib/utils.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_paid'])) {
    $bill_id = intval($_POST['bill_id']);
    $payment_date = date('Y-m-d');

    $stmt = $conn->prepare("UPDATE bills SET status = 'paid', payment_date = ? WHERE id = ?");
    $stmt->bind_param("si", $payment_date, $bill_id);

    if ($stmt->execute()) {
        $payment_stmt = $conn->prepare("INSERT INTO payment_history (bill_id, amount_paid, payment_date, payment_method) SELECT id, total_amount, ?, 'Cash' FROM bills WHERE id = ?");
        $payment_stmt->bind_param("si", $payment_date, $bill_id);
        $payment_stmt->execute();

        $message = '<div class="alert alert-success">Bill marked as paid successfully!</div>';
    } else {
        $message = '<div class="alert alert-error">Error: ' . e($conn->error) . '</div>';
    }
}

$bills = $conn->query("SELECT b.*, u.customer_name, u.service_number FROM bills b JOIN users u ON b.user_id = u.id ORDER BY b.id DESC");
include __DIR__ . '/includes/header.php';
?>
    <?php echo $message; ?>
    <!-- bills table (as previously) -->
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>