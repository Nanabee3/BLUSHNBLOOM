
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

$beauticianId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$beauticianId || $beauticianId <= 0) {
    header('Location: beauticians.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT
        bp.beautician_id,
        bp.user_id,
        bp.specialization,
        bp.experience,
        u.full_name,
        u.email,
        u.phone
    FROM beautician_profiles bp
    INNER JOIN users u ON bp.user_id = u.user_id
    WHERE bp.beautician_id = ?
      AND u.role = 'beautician'
");

$stmt->execute([$beauticianId]);
$beautician = $stmt->fetch();

if (!$beautician) {
    header('Location: beauticians.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $experience = filter_var(
            $_POST['experience'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $fullName === '' ||
            $email === '' ||
            $phone === '' ||
            $specialization === ''
        ) {
            $error = 'Please complete all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($fullName) > 100 || strlen($email) > 150 || strlen($phone) > 20) {
            $error = 'One or more fields exceed the allowed length.';
        } elseif (
            $experience === false ||
            $experience < 0 ||
            $experience > 60
        ) {
            $error = 'Experience must be between 0 and 60 years.';
        } else {

            $checkEmail = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE email = ?
                  AND user_id != ?
            ");

            $checkEmail->execute([
                $email,
                $beautician['user_id']
            ]);

            if ($checkEmail->fetch()) {
                $error = 'This email address is already in use.';
            } else {

                try {
                    $pdo->beginTransaction();

                    $updateUser = $pdo->prepare("
                        UPDATE users
                        SET full_name = ?, email = ?, phone = ?
                        WHERE user_id = ?
                          AND role = 'beautician'
                    ");

                    $updateUser->execute([
                        $fullName,
                        $email,
                        $phone,
                        $beautician['user_id']
                    ]);

                    $updateProfile = $pdo->prepare("
                        UPDATE beautician_profiles
                        SET specialization = ?, experience = ?
                        WHERE beautician_id = ?
                    ");

                    $updateProfile->execute([
                        $specialization,
                        $experience,
                        $beauticianId
                    ]);

                    $pdo->commit();

                    header('Location: beauticians.php?updated=1');
                    exit();

                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log($e->getMessage());
                    $error = 'Unable to update beautician details.';
                }
            }
        }

        if ($error !== '') {
            $beautician['full_name'] = $fullName;
            $beautician['email'] = $email;
            $beautician['phone'] = $phone;
            $beautician['specialization'] = $specialization;
            $beautician['experience'] = $_POST['experience'] ?? '';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Beautician | Blush & Bloom</title>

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

    <h1>Edit Beautician</h1>

    <p class="subtitle">
        Update the beautician's personal and professional details.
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
                value="<?= escape($beautician['full_name']) ?>"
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
                value="<?= escape($beautician['email']) ?>"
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
                value="<?= escape($beautician['phone']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="specialization">Specialization</label>
            <input
                type="text"
                id="specialization"
                name="specialization"
                maxlength="255"
                value="<?= escape($beautician['specialization']) ?>"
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
                value="<?= escape($beautician['experience']) ?>"
                required
            >
        </div>

        <div class="actions">
            <button type="submit">Save Changes</button>

            <a href="beauticians.php" class="cancel">
                Cancel
            </a>
        </div>

    </form>

</div>

</body>
</html>

