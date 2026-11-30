
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$customerId = (int) $_SESSION['user_id'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$successMessage = '';

// Fetch current customer information
$stmt = $pdo->prepare("
    SELECT user_id, full_name, email, phone
    FROM users
    WHERE user_id = ? AND role = 'customer'
");

$stmt->execute([$customerId]);
$user = $stmt->fetch();

if (!$user) {
    die('Customer account not found.');
}

// Initialize form values
$fullName = $user['full_name'];
$email = $user['email'];
$phone = $user['phone'] ?? '';

// Process profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        $errorMessage = 'Invalid request. Please refresh the page and try again.';

    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Validate full name
        if ($fullName === '') {

            $errorMessage = 'Full name is required.';

        } elseif (strlen($fullName) < 2) {

            $errorMessage = 'Full name must contain at least 2 characters.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $errorMessage = 'Please enter a valid email address.';

        } else {

            // Check whether another account uses this email
            $emailStmt = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE email = ?
                  AND user_id != ?
                LIMIT 1
            ");

            $emailStmt->execute([$email, $customerId]);

            if ($emailStmt->fetch()) {

                $errorMessage = 'This email address is already registered.';

            } else {

                try {

                    // Update customer profile
                    $updateStmt = $pdo->prepare("
                        UPDATE users
                        SET full_name = ?,
                            email = ?,
                            phone = ?
                        WHERE user_id = ?
                          AND role = 'customer'
                    ");

                    $updateStmt->execute([
                        $fullName,
                        $email,
                        $phone !== '' ? $phone : null,
                        $customerId
                    ]);

                    // Update session name
                    $_SESSION['full_name'] = $fullName;

                    // Refresh customer information
                    $stmt->execute([$customerId]);
                    $user = $stmt->fetch();

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $successMessage = 'Your profile has been updated successfully.';

                } catch (PDOException $e) {

                    error_log('Profile update failed: ' . $e->getMessage());

                    $errorMessage = 'Unable to update your profile. Please try again.';

                }
            }
        }
    }
}

// Escape output safely
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
  


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Blush & Bloom</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff7f8;
            color: #49363d;
        }

        header {
            background: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-bottom: 1px solid #f0dce2;
        }

        .logo {
            color: #b76e79;
            font-size: 25px;
            font-weight: bold;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        nav a {
            color: #684b54;
            text-decoration: none;
            font-size: 14px;
        }

        nav a:hover {
            color: #b76e79;
        }

        .container {
            max-width: 650px;
            margin: 45px auto;
            padding: 0 20px;
        }

        h1 {
            color: #a65e70;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #8b747c;
            margin-bottom: 25px;
        }

        .profile-card {
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(120, 70, 85, 0.08);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #684b54;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e6cbd3;
            border-radius: 6px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: #b76e79;
            box-shadow: 0 0 4px rgba(183, 110, 121, 0.3);
        }

        .save-button {
            width: 100%;
            padding: 13px;
            background: #b76e79;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        .save-button:hover {
            background: #a45d6b;
        }

        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 7px;
        }

        .success {
            background: #dff3e5;
            color: #26733e;
        }

        .error {
            background: #fbe1e1;
            color: #a33b3b;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #927c83;
            margin-top: 50px;
        }

        @media (max-width: 650px) {
            header {
                flex-direction: column;
                align-items: flex-start;
            }

            .profile-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">Blush & Bloom</div>

    <nav>
        <a href="../index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="book.php">Book Appointment</a>
        <a href="appointments.php">My Appointments</a>
        <a href="profile.php">My Profile</a>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h1>My Profile</h1>

    <p class="subtitle">
        View and update your personal account information.
    </p>

    <div class="profile-card">

        <?php if ($successMessage !== ''): ?>

            <div class="message success">
                <?php echo e($successMessage); ?>
            </div>

        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>

            <div class="message error">
                <?php echo e($errorMessage); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="profile.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e($_SESSION['csrf_token']); ?>"
            >

            <div class="form-group">
                <label for="full_name">Full Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo e($fullName); ?>"
                    minlength="2"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo e($email); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo e($phone); ?>"
                    placeholder="Enter your phone number"
                >
            </div>

            <button type="submit" class="save-button">
                Save Changes
            </button>

        </form>

    </div>

</div>

<footer>
    &copy; 2026 Blush & Bloom. All Rights Reserved.
</footer>

</body>
</html>
