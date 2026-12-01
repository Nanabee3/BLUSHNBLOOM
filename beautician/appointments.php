
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/activity_logger.php';

// Restrict access to logged-in beauticians
requireRole('beautician');

// Get the logged-in beautician's profile
$stmt = $pdo->prepare("
    SELECT beautician_id
    FROM beautician_profiles
    WHERE user_id = :user_id
");
$stmt->execute([
    ':user_id' => $_SESSION['user_id']
]);

$beautician = $stmt->fetch();

if (!$beautician) {
    die("Beautician profile not found. Please contact the administrator.");
}

$beauticianId = (int) $beautician['beautician_id'];

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$allowedStatuses = [
    'pending',
    'confirmed',
    'completed',
    'cancelled'
];

// Handle appointment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $_SESSION['flash_message'] = "Invalid request. Please try again.";

    } elseif (!$appointmentId || !in_array($newStatus, $allowedStatuses, true)) {
        $_SESSION['flash_message'] = "Invalid appointment or status.";

    } else {

        // Check that this appointment belongs to the logged-in beautician
        $checkStmt = $pdo->prepare("
            SELECT appointment_id, status
            FROM appointments
            WHERE appointment_id = :appointment_id
              AND beautician_id = :beautician_id
        ");

        $checkStmt->execute([
            ':appointment_id' => $appointmentId,
            ':beautician_id' => $beauticianId
        ]);

        $appointment = $checkStmt->fetch();

        if (!$appointment) {
            $_SESSION['flash_message'] = "Appointment not found or access denied.";

        } elseif ($appointment['status'] === $newStatus) {
            $_SESSION['flash_message'] = "The appointment already has this status.";

        } else {

            try {
                $updateStmt = $pdo->prepare("
                    UPDATE appointments
                    SET status = :status
                    WHERE appointment_id = :appointment_id
                      AND beautician_id = :beautician_id
                ");

                $updateStmt->execute([
                    ':status' => $newStatus,
                    ':appointment_id' => $appointmentId,
                    ':beautician_id' => $beauticianId
                ]);

                logActivity(
                    $pdo,
                    (int) $_SESSION['user_id'],
                    'APPOINTMENT_UPDATED',
                    "Beautician changed appointment #{$appointmentId} status from {$appointment['status']} to {$newStatus}"
                );

                $_SESSION['flash_message'] = "Appointment status updated successfully.";

            } catch (PDOException $e) {
                error_log("Beautician appointment update failed: " . $e->getMessage());
                $_SESSION['flash_message'] = "Unable to update appointment. Please try again.";
            }
        }
    }

    header("Location: appointments.php");
    exit();
}

// Get search and filter values
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

if (!in_array($statusFilter, array_merge(['all'], $allowedStatuses), true)) {
    $statusFilter = 'all';
}

// Fetch appointments assigned to this beautician
$sql = "
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        a.notes,
        c.full_name AS customer_name,
        c.phone AS customer_phone,
        GROUP_CONCAT(
            DISTINCT aps.service_name
            ORDER BY aps.service_name
            SEPARATOR ', '
        ) AS services
    FROM appointments a
    INNER JOIN users c
        ON a.customer_id = c.user_id
    LEFT JOIN appointment_services aps
        ON a.appointment_id = aps.appointment_id
    WHERE a.beautician_id = :beautician_id
";

$params = [
    ':beautician_id' => $beauticianId
];

if ($search !== '') {
    $sql .= "
        AND (
            c.full_name LIKE :search_name
            OR CAST(a.appointment_id AS CHAR) LIKE :search_id
        )
    ";

    $params[':search_name'] = '%' . $search . '%';
    $params[':search_id'] = '%' . $search . '%';
}

if ($statusFilter !== 'all') {
    $sql .= " AND a.status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= "
    GROUP BY
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        a.notes,
        c.full_name,
        c.phone
    ORDER BY a.appointment_date DESC, a.start_time DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get flash message
$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments | Blush & Bloom</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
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
            width: 92%;
            max-width: 1400px;
            margin: 35px auto;
        }

        h1 {
            color: #9b536b;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #806b71;
            margin-bottom: 25px;
        }

        .message {
            background: #e8f5e9;
            color: #286638;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .filters input,
        .filters select {
            padding: 11px;
            border: 1px solid #e4c5ce;
            border-radius: 6px;
            font-size: 14px;
        }

        .filters input {
            flex: 1;
            min-width: 200px;
        }

        button {
            background: #b66c83;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #98536a;
        }

        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #f0dfe4;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background: #f5dce2;
            color: #704453;
        }

        tr:hover {
            background: #fffafb;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .pending {
            background: #fff1d6;
            color: #95620b;
        }

        .confirmed {
            background: #dceeff;
            color: #205c91;
        }

        .completed {
            background: #dcf3e3;
            color: #286638;
        }

        .cancelled {
            background: #f9dfe1;
            color: #a13c46;
        }

        .update-form {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .update-form select {
            padding: 8px;
            border: 1px solid #e4c5ce;
            border-radius: 5px;
            background: white;
        }

        .update-form button {
            padding: 8px 11px;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #806b71;
        }

        .notes {
            max-width: 180px;
            overflow-wrap: anywhere;
        }

        @media (max-width: 600px) {
            header {
                align-items: flex-start;
            }

            .container {
                width: 95%;
            }

            .filters {
                flex-direction: column;
            }

            .filters input,
            .filters select,
            .filters button {
                width: 100%;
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

    <h1>My Appointments</h1>
    <p class="subtitle">View and manage appointments assigned to you.</p>

    <?php if ($flashMessage !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($flashMessage) ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="filters">

        <input
            type="text"
            name="search"
            placeholder="Search by customer name or appointment ID"
            value="<?= htmlspecialchars($search) ?>"
        >

        <select name="status">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>
                All Statuses
            </option>

            <?php foreach ($allowedStatuses as $status): ?>
                <option
                    value="<?= htmlspecialchars($status) ?>"
                    <?= $statusFilter === $status ? 'selected' : '' ?>
                >
                    <?= ucfirst($status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search / Filter</button>

    </form>

    <div class="table-wrapper">

        <table>
            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Services</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Total (NPR)</th>
                    <th>Notes</th>
                    <th>Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($appointments) > 0): ?>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>
                            <td>
                                #<?= (int) $appointment['appointment_id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment['customer_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment['customer_phone'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment['services'] ?? 'No services listed') ?>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($appointment['appointment_date'])) ?>
                            </td>

                            <td>
                                <?= date('h:i A', strtotime($appointment['start_time'])) ?>
                                -
                                <?= date('h:i A', strtotime($appointment['end_time'])) ?>
                            </td>

                            <td>
                                NPR <?= number_format((float) $appointment['total_amount'], 2) ?>
                            </td>

                            <td class="notes">
                                <?= htmlspecialchars($appointment['notes'] ?? 'No notes') ?>
                            </td>

                            <td>
                                <span class="status <?= htmlspecialchars($appointment['status']) ?>">
                                    <?= htmlspecialchars($appointment['status']) ?>
                                </span>
                            </td>

                            <td>
                                <form method="POST" class="update-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="appointment_id"
                                        value="<?= (int) $appointment['appointment_id'] ?>"
                                    >

                                    <select name="status" required>
                                        <?php foreach ($allowedStatuses as $status): ?>
                                            <option
                                                value="<?= htmlspecialchars($status) ?>"
                                                <?= $appointment['status'] === $status ? 'selected' : '' ?>
                                            >
                                                <?= ucfirst($status) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit">Update</button>

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty">
                            No appointments found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
