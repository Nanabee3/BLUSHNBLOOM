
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

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #fff5f7, #f8e4eb);
            color: #49343c;
        }

        .register-container {
            width: 100%;
            max-width: 480px;
            padding: 38px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(120, 65, 85, 0.12);
        }

        .brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand h1 {
            margin: 0;
            color: #b85c7a;
            font-size: 29px;
            letter-spacing: 1px;
        }

        .brand p {
            margin-top: 10px;
            color: #806b73;
            font-size: 14px;
        }

        .register-title {
            text-align: center;
            margin-bottom: 25px;
            font-size: 21px;
            color: #49343c;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #e8c4d0;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: #b85c7a;
            box-shadow: 0 0 0 3px rgba(184, 92, 122, 0.1);
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 10px;
            border: none;
            border-radius: 8px;
            background: #b85c7a;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }

        button:hover {
            background: #97445f;
        }

        .error {
            background: #fde8e8;
            color: #a12e2e;
            padding: 11px;
            margin-bottom: 12px;
            border-radius: 7px;
            font-size: 14px;
        }

        .login-link {
            margin-top: 23px;
            text-align: center;
            font-size: 14px;
            color: #806b73;
        }

        .login-link a {
            color: #b85c7a;
            font-weight: bold;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 27px 22px;
            }
        }
    </style>
</head>

<body>

<div class="register-container">

    <div class="brand">
        <h1>Blush & Bloom</h1>
        <p>Beauty, elegance and self-care.</p>
    </div>

    <h2 class="register-title">Create Your Account</h2>

    <?php foreach ($errors as $error): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endforeach; ?>

    <form method="POST" action="register.php">

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter your full name"
                value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="Enter your phone number"
                value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
                maxlength="20"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                required
            >
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Re-enter your password"
                required
            >
        </div>

        <button type="submit">Create Account</button>

    </form>

    <div class="login-link">
        Already have an account?
        <a href="login.php">Login here</a>
    </div>

</div>

</body>
</html>
