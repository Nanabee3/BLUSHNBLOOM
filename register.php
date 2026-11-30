
<?php

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/activity_logger.php';

// Redirect users who are already logged in.
if (isLoggedIn()) {

    $role = $_SESSION['role'] ?? 'customer';

    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($role === 'beautician') {
        header("Location: beautician/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }

    exit();
}

$errors = [];
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate required fields.
    if ($full_name === '' || $email === '' || $phone === '') {
        $errors[] = "All fields are required.";
    }

    if (strlen($phone) > 20) {
        $errors[] = "Phone number cannot exceed 20 characters.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {

        // Check whether the email is already registered.
        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $errors[] = "This email is already registered.";

        } else {

            // Hash the password before saving it.
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create a customer account.
            $stmt = $pdo->prepare(
                "INSERT INTO users
                (full_name, email, phone, password, role)
                VALUES (?, ?, ?, ?, 'customer')"
            );

            $stmt->execute([
                $full_name,
                $email,
                $phone,
                $hashed_password
            ]);

            // Get the newly created user ID.
            $newUserId = (int) $pdo->lastInsertId();

            // Record registration activity.
            logActivity(
                $pdo,
                $newUserId,
                'USER_REGISTERED',
                $full_name . ' registered a new customer account'
            );

            header("Location: login.php?registered=1");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Blush & Bloom</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<h1>Create Your Account</h1>

<?php foreach ($errors as $error): ?>
    <p style="color: red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endforeach; ?>

<form method="POST" action="register.php">

    <label>Full Name</label>
    <input type="text" name="full_name"
           value="<?= htmlspecialchars($full_name) ?>" required>

    <label>Email</label>
    <input type="email" name="email"
           value="<?= htmlspecialchars($email) ?>" required>

    <label>Phone Number</label>
    <input type="tel" name="phone"
           value="<?= htmlspecialchars($phone) ?>"
           maxlength="20" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <label>Confirm Password</label>
    <input type="password" name="confirm_password" required>

    <button type="submit">Register</button>

</form>

<p>Already have an account?
    <a href="login.php">Login here</a>
</p>

</body>
</html>
