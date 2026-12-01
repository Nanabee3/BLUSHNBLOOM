
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Restrict access to administrators only
requireAdmin();

$currentAdminId = (int) $_SESSION['user_id'];

$allowedRoles = ['customer', 'admin', 'beautician'];
$message = '';
$messageType = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = "Invalid request. Please try again.";
        $messageType = 'error';
    } else {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? '';

        if ($userId <= 0 || !in_array($newRole, $allowedRoles, true)) {
            $message = "Invalid user or role.";
            $messageType = 'error';
        } elseif ($userId === $currentAdminId) {
            $message = "You cannot change your own role.";
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare(
                "SELECT user_id, role FROM users WHERE user_id = ?"
            );
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                $message = "User not found.";
                $messageType = 'error';
            } elseif ($targetUser['role'] === 'admin' && $newRole !== 'admin') {

                $adminCount = $pdo->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                )->fetchColumn();

                if ($adminCount <= 1) {
                    $message = "You cannot remove the last administrator.";
                    $messageType = 'error';
                }
            }

            if (
                $targetUser &&
                $targetUser['role'] !== $newRole &&
                $message === ''
            ) {
                $update = $pdo->prepare(
                    "UPDATE users SET role = ? WHERE user_id = ?"
                );
                $update->execute([$newRole, $userId]);

                $message = "User role updated successfully.";
                $messageType = 'success';
            } elseif (
                $targetUser &&
                $targetUser['role'] === $newRole &&
                $message === ''
            ) {
                $message = "The user already has this role.";
                $messageType = 'success';
            }
        }
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql = "SELECT user_id, full_name, email, phone, role, created_at
        FROM users
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($roleFilter, $allowedRoles, true)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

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
    <title>Manage Users | Blush & Bloom</title>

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

        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        input, select, button {
            padding: 11px;
            border: 1px solid #e8c4d0;
            border-radius: 6px;
            font-size: 14px;
        }

        input {
            flex: 1;
            min-width: 200px;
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

        .table-container {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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

        .role-form {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .role-form select {
            padding: 8px;
        }

        .role-form button {
            padding: 8px 12px;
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

        .current-admin {
            color: #888;
            font-size: 13px;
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
                gap: 12px;
                flex-direction: column;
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
            <h1>Manage Users</h1>
            <p class="subtitle">
                View registered users and manage their roles.
            </p>
        </div>
    </div>

        <a class="back-link" href="dashboard.php">
            Back to Dashboard
        </a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="filters">

        <input
            type="text"
            name="search"
            placeholder="Search by name or email..."
            value="<?= escape($search) ?>"
        >

        <select name="role">
            <option value="">All Roles</option>

            <?php foreach ($allowedRoles as $role): ?>
                <option
                    value="<?= escape($role) ?>"
                    <?= $roleFilter === $role ? 'selected' : '' ?>
                >
                    <?= ucfirst($role) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <a href="users.php" class="back-link">
            Clear
        </a>

    </form>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Manage Role</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>
                            <td><?= escape($user['user_id']) ?></td>

                            <td><?= escape($user['full_name']) ?></td>

                            <td><?= escape($user['email']) ?></td>

                            <td><?= escape($user['phone']) ?></td>

                            <td><?= ucfirst(escape($user['role'])) ?></td>

                            <td>
                                <?= escape(date(
                                    'd M Y',
                                    strtotime($user['created_at'])
                                )) ?>
                            </td>

                            <td>

                                <?php if ((int) $user['user_id'] === $currentAdminId): ?>

                                    <span class="current-admin">
                                        Current Admin
                                    </span>

                                <?php else: ?>

                                    <form method="POST" class="role-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= escape($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= escape($user['user_id']) ?>"
                                        >

                                        <select name="new_role">
                                            <?php foreach ($allowedRoles as $role): ?>
                                                <option
                                                    value="<?= escape($role) ?>"
                                                    <?= $user['role'] === $role ? 'selected' : '' ?>
                                                >
                                                    <?= ucfirst($role) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
