<?php
require_once 'config.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $employee_id = trim($_POST['employee_id']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $phone_number = substr(trim($_POST['phone_number']), 0, 10);

        $stmt = $conn->prepare("INSERT INTO employees (employee_id, name, email, password, phone_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $employee_id, $name, $email, $password, $phone_number);

        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Employee added successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Error: ' . e($conn->error) . '</div>';
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Employee deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Error: ' . e($conn->error) . '</div>';
        }
    }
}

$employees = $conn->query("SELECT * FROM employees ORDER BY id DESC");
include __DIR__ . '/includes/header.php';
?>
    <?php echo $message; ?>
    <!-- add employee form and table (use e(), formatDate()) -->
<?php
include __DIR__ . '/includes/footer.php';
$conn->close();
?>