
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$message = '';
$messageType = '';
if (isset($_GET['added']) && $_GET['added'] === '1') {
    $message = 'Beautician account created successfully!';
    $messageType = 'success';
}

if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $message = 'Beautician details updated successfully!';
    $messageType = 'success';
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle availability update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = "Invalid request. Please try again.";
        $messageType = 'error';

    } else {
        $beauticianId = (int) ($_POST['beautician_id'] ?? 0);
        $availability = $_POST['availability'] ?? '';

        if (
            $beauticianId <= 0 ||
            !in_array($availability, ['available', 'unavailable'], true)
        ) {
            $message = "Invalid beautician or availability.";
            $messageType = 'error';

        } else {
            $check = $pdo->prepare(
                "SELECT beautician_id
                 FROM beautician_profiles
                 WHERE beautician_id = ?"
            );

            $check->execute([$beauticianId]);

            if (!$check->fetch()) {
                $message = "Beautician not found.";
                $messageType = 'error';

            } else {
                $update = $pdo->prepare(
                    "UPDATE beautician_profiles
                     SET availability = ?
                     WHERE beautician_id = ?"
                );

                $update->execute([$availability, $beauticianId]);

                $message = "Beautician availability updated successfully.";
                $messageType = 'success';
            }
        }
    }
}

// Fetch beauticians
$sql = "
    SELECT
        bp.beautician_id,
        bp.user_id,
        bp.specialization,
        bp.experience,
        bp.availability,
        u.full_name,
        u.email,
        u.phone
    FROM beautician_profiles bp
    INNER JOIN users u ON bp.user_id = u.user_id
    WHERE u.role = 'beautician'
    ORDER BY u.full_name ASC
";

$stmt = $pdo->query($sql);
$beauticians = $stmt->fetchAll();

function escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Beauticians | Blush & Bloom</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #fff5f7;
            color: #49343c;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h1 {
            color: #b85c7a;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #806b73;
            margin-bottom: 25px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .back-link {
            color: #b85c7a;
            text-decoration: none;
            font-weight: bold;
        }

        .table-container {
            overflow-x: auto;
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #f0e2e7;
        }

        th {
            background: #fce8ee;
            color: #88435b;
        }

        .status {
            font-weight: bold;
        }

        .available {
            color: #27834b;
        }

        .unavailable {
            color: #c03950;
        }

        .availability-form {
            display: flex;
            gap: 7px;
            align-items: center;
        }
        .edit-button {
    display: inline-block;
    padding: 9px 12px;
    margin-bottom: 8px;
    background: #fce8ee;
    color: #88435b;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
}

.edit-button:hover {
    background: #f5d4df;
}
        select, button {
            padding: 9px;
            border: 1px solid #e8c4d0;
            border-radius: 6px;
        }

        button {
            background: #b85c7a;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #97445f;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 6px;
        }

        .success {
            background: #e7f6ec;
            color: #27643c;
        }

        .error {
            background: #fde8e8;
            color: #a12e2e;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #806b73;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .top-bar {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a class="back-link" href="dashboard.php">
        ←Back to Dashboard
    </a>

    <div class="top-bar">
        <div>
            <h1>Manage Beauticians</h1>
            <p class="subtitle">
                View beautician details and manage availability.
            </p>
        </div>



    <div style="display: flex; gap: 15px; align-items: center;">
        <a href="add_beautician.php"
           style="background: #b85c7a; color: white; padding: 11px 16px;
                  border-radius: 7px; text-decoration: none; font-weight: bold;">
            + Add Beautician
        </a>


    </div>
</div>

    <?php if ($message !== ''): ?>
        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Specialization</th>
                    <th>Experience</th>
                    <th>Availability</th>
                    <th>Manage</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($beauticians) > 0): ?>

                    <?php foreach ($beauticians as $beautician): ?>

                        <tr>
                            <td><?= escape($beautician['beautician_id']) ?></td>

                            <td><?= escape($beautician['full_name']) ?></td>

                            <td><?= escape($beautician['email']) ?></td>

                            <td><?= escape($beautician['phone']) ?></td>

                            <td>
                                <?= escape(
                                    $beautician['specialization'] ?: 'Not specified'
                                ) ?>
                            </td>

                            <td>
                                <?= escape($beautician['experience']) ?> years
                            </td>

                            <td>
                                <span class="status <?= escape($beautician['availability']) ?>">
                                    <?= ucfirst(escape($beautician['availability'])) ?>
                                </span>
                            </td>
                        <td>
    <a
        href="edit_beautician.php?id=<?= escape($beautician['beautician_id']) ?>"
        class="edit-button"
    >
        Edit
    </a>
</td>

<td>

                                <form method="POST" class="availability-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= escape($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="beautician_id"
                                        value="<?= escape($beautician['beautician_id']) ?>"
                                    >

                                    <select name="availability">
                                        <option
                                            value="available"
                                            <?= $beautician['availability'] === 'available' ? 'selected' : '' ?>
                                        >
                                            Available
                                        </option>

                                        <option
                                            value="unavailable"
                                            <?= $beautician['availability'] === 'unavailable' ? 'selected' : '' ?>
                                        >
                                            Unavailable
                                        </option>
                                    </select>

                                    <button type="submit">
                                        Update
                                    </button>

                                </form>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            No beauticians have been registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
