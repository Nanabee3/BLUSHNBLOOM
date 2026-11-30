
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

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #fff5f7, #f8e4eb);
            color: #462631;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            padding: 35px 40px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(120, 65, 85, 0.12);
        }

        /* Logo section */
        .brand {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 0 22px;
    padding: 0;
}

 .brand-logo {
    display: block;
    width: 360px;
    max-width: 100%;
    height: 170px;
    object-fit: contain;
    object-position: center;
    margin: 0;
}

        /* Login heading */
        .login-title {
            margin: 0 0 25px;
            text-align: center;
            color: #91526a;
            font-size: 23px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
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
            margin-top: 8px;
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
            background: #e47a9d;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 7px;
            font-size: 14px;
            text-align: center;
        }

        .success {
            background: #e8f7ec;
            color: #287a3e;
        }

        .error {
            background: #fde8e8;
            color: #a54242;
        }

        .register-link {
            margin-top: 25px;
            text-align: center;
            font-size: 14px;
            color: #806b73;
        }

        .register-link a {
            color: #c45a7d;
            font-weight: bold;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 490px) {
            .login-container {
                padding: 30px 22px;
            }

            .brand-logo {
                width: 165px;
                height: 110px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="brand">
            <img
                src="img/logo.png"
                alt="Blush & Bloom"
                class="brand-logo"
            >
        </div>

        <h2 class="login-title">Welcome Back</h2>

        <?php if (isset($_GET['registered'])): ?>
            <div class="message success">
                Registration successful! Please login.
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <button type="submit">Login</button>

        </form>

        <div class="register-link">
            Don't have an account?
            <a href="register.php">Register here</a>
        </div>

    </div>

</body>
</html>
