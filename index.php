<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $role = $_POST['role'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $conn = getDBConnection();

    if ($role === 'admin') {
        $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $admin = $res->fetch_assoc();
            if (md5($password) === $admin['password'] || password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: admin/dashboard.php');
                exit();
            } else {
                $error = 'Invalid admin password';
            }
        } else {
            $error = 'Invalid admin username';
        }
    } elseif ($role === 'employee') {
        $stmt = $conn->prepare("SELECT id, employee_id, name, password FROM employees WHERE employee_id = ? OR name = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $emp = $res->fetch_assoc();
            if (md5($password) === $emp['password'] || password_verify($password, $emp['password'])) {
                $_SESSION['employee_id'] = $emp['id'];
                $_SESSION['employee_name'] = $emp['name'];
                header('Location: employee/dashboard.php');
                exit();
            } else {
                $error = 'Invalid employee password';
            }
        } else {
            $error = 'Invalid employee credentials';
        }
    } elseif ($role === 'user') {
        $stmt = $conn->prepare("SELECT id, service_number, customer_name, password FROM users WHERE service_number = ? OR customer_name = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (md5($password) === $user['password'] || password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['service_number'] = $user['service_number'];
                $_SESSION['customer_name'] = $user['customer_name'];
                header('Location: user/dashboard.php');
                exit();
            } else {
                $error = 'Invalid user password';
            }
        } else {
            $error = 'Invalid user credentials';
        }
    }

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Electricity Bill Management System - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <div class="header">
        <h1>⚡ Electricity Bill Management System</h1>
        <p>Login to your account</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST">
            <div class="form-group">
                <label>Login As</label>
                <select name="role" required>
                    <option value="">Select Role</option>
                    <option value="admin">Admin</option>
                    <option value="employee">Employee</option>
                    <option value="user">User</option>
                </select>
            </div>

            <div class="form-group">
                <label>Username / ID / Name</label>
                <input type="text" name="username" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button class="btn btn-primary" type="submit">Login</button>
        </form>
    </div>
</div>

</body>
</html>