<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $service_number = trim($_POST['service_number']);
        $customer_name = substr(trim($_POST['customer_name']), 0, 32);
        $house_number = trim($_POST['house_number']);
        $address = trim($_POST['address']);
        $phone_number = substr(trim($_POST['phone_number']), 0, 10);
        $pin_number = substr(trim($_POST['pin_number']), 0, 6);
        $meter_id = trim($_POST['meter_id']);
        $meter_number = trim($_POST['meter_number']);
        $category_id = intval($_POST['category_id']);

        if (strlen($pin_number) < 6) {
            $message = '<div class="alert alert-error">PIN number must be at least 6 characters</div>';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (service_number, customer_name, house_number, address, phone_number, pin_number, meter_id, meter_number, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssi", $service_number, $customer_name, $house_number, $address, $phone_number, $pin_number, $meter_id, $meter_number, $category_id);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User added successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">Error: ' . e($conn->error) . '</div>';
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">User deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Error: ' . e($conn->error) . '</div>';
        }
    }
}

$users = $conn->query("SELECT u.*, c.name as category_name FROM users u JOIN categories c ON u.category_id = c.id ORDER BY u.id DESC");
$categories = $conn->query("SELECT * FROM categories");
include __DIR__ . '/includes/header.php';
?>
    <?php echo $message; ?>
    <!-- form and table as before but using e() and formatDate() -->
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>