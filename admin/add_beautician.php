
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

$fullName = '';
$email = '';
$phone = '';
$specialization = '';
$experience = '0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $specialization = trim($_POST['specialization'] ?? '');
        $experience = filter_var(
            $_POST['experience'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $fullName === '' ||
            $email === '' ||
            $phone === '' ||
            $password === '' ||
            $specialization === ''
        ) {
            $error = 'Please complete all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (
            strlen($fullName) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20 ||
            strlen($specialization) > 150
        ) {
            $error = 'One or more fields exceed the allowed length.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must contain at least 8 characters.';
        } elseif (
            $experience === false ||
            $experience < 0 ||
            $experience > 60
        ) {
            $error = 'Experience must be between 0 and 60 years.';
        } else {

            $checkEmail = $pdo->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );
            $checkEmail->execute([$email]);

            if ($checkEmail->fetch()) {
                $error = 'This email address is already registered.';
            } else {

                try {
                    $pdo->beginTransaction();

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $insertUser = $pdo->prepare("
                        INSERT INTO users
                            (full_name, email, phone, password, role)
                        VALUES
                            (?, ?, ?, ?, 'beautician')
                    ");

                    $insertUser->execute([
                        $fullName,
                        $email,
                        $phone,
                        $hashedPassword
                    ]);

                    $userId = $pdo->lastInsertId();

                    $insertProfile = $pdo->prepare("
                        INSERT INTO beautician_profiles
                            (user_id, specialization, experience, availability)
                        VALUES
                            (?, ?, ?, 'available')
                    ");

                    $insertProfile->execute([
                        $userId,
                        $specialization,
                        $experience
                    ]);

                    $pdo->commit();

                    header('Location: beauticians.php?added=1');
                    exit();

                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log($e->getMessage());
                    $error = 'Unable to create beautician account. Please try again.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Beautician | Blush & Bloom</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #fff5f7;
            color: #49343c;
        }

        .container {
            max-width: 650px;
            margin: 30px auto;
            padding: 35px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }

        h1 {
            color: #b85c7a;
            margin-top: 0;
        }

        .subtitle {
            color: #806b73;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e8c4d0;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #b85c7a;
        }

        .error {
            background: #fde8e8;
            color: #a12e2e;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        button, .cancel {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        button {
            background: #b85c7a;
            color: white;
        }

        button:hover {
            background: #97445f;
        }

        .cancel {
            background: #f4e8ec;
            color: #88435b;
        }

        @media (max-width: 500px) {
            .container {
                padding: 22px;
            }
        }
        .back-link {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 18px;
    background-color: #b76e79;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

.back-link:hover {
    background-color: #9f5965;
}
    </style>
</head>

<body>

    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <h1>Add Beautician</h1>

    <p class="subtitle">
        Create a new beautician account and professional profile.
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['csrf_token']) ?>"
        >

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="100"
                value="<?= escape($fullName) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                value="<?= escape($email) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input
                type="text"
                id="phone"
                name="phone"
                maxlength="20"
                value="<?= escape($phone) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Temporary Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                required
            >
        </div>

        <div class="form-group">
            <label for="specialization">Specialization</label>
            <input
                type="text"
                id="specialization"
                name="specialization"
                maxlength="150"
                placeholder="Example: Hair Styling, Facial, Makeup"
                value="<?= escape($specialization) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="experience">Experience (Years)</label>
            <input
                type="number"
                id="experience"
                name="experience"
                min="0"
                max="60"
                value="<?= escape($experience) ?>"
                required
            >
        </div>

        <div class="actions">
            <button type="submit">Create Beautician</button>

            <a href="beauticians.php" class="cancel">
                Cancel
            </a>
        </div>

    </form>

</div>

</body>
</html>
