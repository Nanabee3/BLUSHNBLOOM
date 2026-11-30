
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('beautician');

// Fetch logged-in beautician's information
$stmt = $pdo->prepare("
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        bp.beautician_id,
        bp.specialization,
        bp.experience,
        bp.availability
    FROM users u
    INNER JOIN beautician_profiles bp
        ON u.user_id = bp.user_id
    WHERE u.user_id = :user_id
");

$stmt->execute([
    ':user_id' => $_SESSION['user_id']
]);

$beautician = $stmt->fetch();

if (!$beautician) {
    die("Beautician profile not found. Please contact the administrator.");
}

$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $experience = filter_var(
        $_POST['experience'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($phone === '') {
        $error = "Phone number is required.";

    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $error = "Please enter a valid phone number.";

    } elseif ($specialization === '') {
        $error = "Specialization is required.";

    } elseif (strlen($specialization) > 150) {
        $error = "Specialization must not exceed 150 characters.";

    } elseif ($experience === false || $experience === null || $experience < 0 || $experience > 60) {
        $error = "Experience must be between 0 and 60 years.";

    } else {

        try {
            $pdo->beginTransaction();

            $updateUser = $pdo->prepare("
                UPDATE users
                SET phone = :phone
                WHERE user_id = :user_id
                  AND role = 'beautician'
            ");

            $updateUser->execute([
                ':phone' => $phone,
                ':user_id' => $_SESSION['user_id']
            ]);

            $updateProfile = $pdo->prepare("
                UPDATE beautician_profiles
                SET specialization = :specialization,
                    experience = :experience
                WHERE user_id = :user_id
            ");

            $updateProfile->execute([
                ':specialization' => $specialization,
                ':experience' => $experience,
                ':user_id' => $_SESSION['user_id']
            ]);

            $pdo->commit();

            $message = "Your profile has been updated successfully.";

            // Refresh displayed information
            $stmt->execute([
                ':user_id' => $_SESSION['user_id']
            ]);

            $beautician = $stmt->fetch();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Beautician profile update failed: " . $e->getMessage());
            $error = "Unable to update your profile. Please try again.";
        }
    }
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
            color: #49363b;
        }

        header {
            background: #f5dce2;
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        header h2 {
            color: #9b536b;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        nav a {
            text-decoration: none;
            color: #704453;
            font-weight: bold;
        }

        nav a:hover {
            color: #bd7890;
        }

        .container {
            width: 90%;
            max-width: 800px;
            margin: 40px auto;
        }

        h1 {
            color: #9b536b;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #806b71;
            margin-bottom: 25px;
        }

        .profile-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.06);
        }

        .profile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            background: #fff7f8;
            padding: 15px;
            border-radius: 8px;
        }

        .info-item label {
            display: block;
            color: #806b71;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .info-item p {
            color: #49363b;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .section-title {
            color: #9b536b;
            margin: 25px 0 18px;
            padding-bottom: 10px;
            border-bottom: 1px solid #efd6de;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #704453;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #e4c5ce;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #b66c83;
        }

        .readonly {
            background: #f3f0f1;
            color: #806b71;
            cursor: not-allowed;
        }

        button {
            background: #b66c83;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
        }

        button:hover {
            background: #98536a;
        }

        .success-message {
            background: #e8f5e9;
            color: #286638;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #f9dfe1;
            color: #a13c46;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .availability {
            text-transform: capitalize;
        }

        @media (max-width: 600px) {
            .profile-info {
                grid-template-columns: 1fr;
            }

            .profile-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>Blush & Bloom</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="appointments.php">My Appointments</a>
        <a href="profile.php">My Profile</a>
        <a href="schedule.php">My Schedule</a>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h1>My Profile</h1>

    <p class="subtitle">
        View and update your professional information.
    </p>

    <div class="profile-card">

        <?php if ($message !== ''): ?>
            <div class="success-message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <h3 class="section-title">Account Information</h3>

        <div class="profile-info">

            <div class="info-item">
                <label>Full Name</label>
                <p><?= htmlspecialchars($beautician['full_name']) ?></p>
            </div>

            <div class="info-item">
                <label>Email Address</label>
                <p><?= htmlspecialchars($beautician['email']) ?></p>
            </div>

            <div class="info-item">
                <label>Availability</label>
                <p class="availability">
                    <?= htmlspecialchars($beautician['availability']) ?>
                </p>
            </div>

            <div class="info-item">
                <label>Beautician ID</label>
                <p><?= (int) $beautician['beautician_id'] ?></p>
            </div>

        </div>

        <h3 class="section-title">Edit Professional Information</h3>

        <form method="POST" action="profile.php">

            <div class="form-group">
                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?= htmlspecialchars($beautician['phone'] ?? '') ?>"
                    placeholder="Enter your phone number"
                    maxlength="20"
                    required
                >
            </div>

            <div class="form-group">
                <label for="specialization">Specialization</label>

                <input
                    type="text"
                    id="specialization"
                    name="specialization"
                    value="<?= htmlspecialchars($beautician['specialization'] ?? '') ?>"
                    placeholder="Example: Hair Styling and Makeup"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label for="experience">Experience (Years)</label>

                <input
                    type="number"
                    id="experience"
                    name="experience"
                    value="<?= (int) $beautician['experience'] ?>"
                    min="0"
                    max="60"
                    required
                >
            </div>

            <button type="submit">Save Changes</button>

        </form>

    </div>

</div>

</body>
</html>
