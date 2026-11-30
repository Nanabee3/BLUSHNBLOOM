
<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/activity_logger.php';

// Redirect users who are already logged in.
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'customer') {
        header("Location: customer/dashboard.php");
    } elseif ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['role'] === 'beautician') {
        header("Location: beautician/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter your email and password.";
    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users
             WHERE email = ?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Record successful login activity.
            logActivity(
                $pdo,
                (int) $user['user_id'],
                'LOGIN',
                $user['full_name'] . ' logged in successfully'
            );

            // Redirect according to user role.
            if ($user['role'] === 'customer') {
                header("Location: customer/dashboard.php");
            } elseif ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($user['role'] === 'beautician') {
                header("Location: beautician/dashboard.php");
            } else {
                header("Location: index.php");
            }

            exit();

        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Blush & Bloom</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<h1>Welcome Back</h1>
<p>Login to your Blush & Bloom account.</p>

<?php if (isset($_GET['registered'])): ?>
    <p style="color: green;">
        Registration successful! Please login.
    </p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p style="color: red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST" action="login.php">

    <label>Email Address</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button type="submit">Login</button>

</form>

<p>Don't have an account?
    <a href="register.php">Register here</a>
</p>

</body>
</html>
