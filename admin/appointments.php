
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/activity_logger.php';

requireAdmin();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Handle appointment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid security token. Please try again.';
    } else {

        $appointmentId = filter_input(
            INPUT_POST,
            'appointment_id',
            FILTER_VALIDATE_INT
        );

        $newStatus = $_POST['status'] ?? '';

        $allowedStatuses = [
            'pending',
            'confirmed',
            'completed',
            'cancelled'
        ];

        if (!$appointmentId || !in_array($newStatus, $allowedStatuses, true)) {
            $error = 'Invalid appointment information.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE appointments
                    SET status = :status
                    WHERE appointment_id = :appointment_id
                ");
               $stmt->execute([
    ':status' => $newStatus,
    ':appointment_id' => $appointmentId
]);

logActivity(
    $pdo,
    (int) $_SESSION['user_id'],
    'APPOINTMENT_UPDATED',
    'Admin changed appointment #' . $appointmentId . ' status to ' . $newStatus
);

$message = 'Appointment status updated successfully.';


            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Unable to update appointment status.';
            }
        }
    }
}

// Search and status filter
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = [
    'pending',
    'confirmed',
    'completed',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Fetch appointments
$sql = "
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        a.notes,

        customer.full_name AS customer_name,

        beautician_user.full_name AS beautician_name,

        GROUP_CONCAT(
            DISTINCT aps.service_name
            ORDER BY aps.service_name
            SEPARATOR ', '
        ) AS service_names

    FROM appointments a

    INNER JOIN users customer
        ON a.customer_id = customer.user_id

    LEFT JOIN beautician_profiles bp
        ON a.beautician_id = bp.beautician_id

    LEFT JOIN users beautician_user
        ON bp.user_id = beautician_user.user_id

    LEFT JOIN appointment_services aps
        ON a.appointment_id = aps.appointment_id

    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            customer.full_name LIKE :search
            OR CAST(a.appointment_id AS CHAR) LIKE :search_id
        )
    ";

    $params[':search'] = '%' . $search . '%';
    $params[':search_id'] = '%' . $search . '%';
}

if ($statusFilter !== '') {
    $sql .= " AND a.status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= "
    GROUP BY a.appointment_id
    ORDER BY a.appointment_date DESC, a.start_time DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$appointments = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Appointments - Blush & Bloom</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff5f7;
            margin: 0;
            padding: 30px;
            color: #4b2630;
        }

        h1 {
            color: #b76e79;
        }

        .description {
            color: #76545b;
        }

        .filter-section {
            background-color: white;
            padding: 20px;
            margin-top: 25px;
            border-radius: 8px;
            border: 1px solid #ead5da;
        }

        input, select, button {
            padding: 10px;
            margin: 5px;
            border: 1px solid #d9b5bd;
            border-radius: 5px;
        }

        button {
            background-color: #b76e79;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #96515d;
        }

        .reset-link {
            color: #b76e79;
            margin-left: 10px;
        }

        .message {
            background-color: #e8f5e9;
            color: #256029;
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
        }

        .error {
            background-color: #ffebee;
            color: #b71c1c;
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            background-color: white;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ead5da;
            text-align: left;
        }

        th {
            background-color: #e8b4bd;
            color: #4b2630;
        }

        tr:nth-child(even) {
            background-color: #fffafb;
        }

        .status {
            font-weight: bold;
            text-transform: capitalize;
        }

        .pending {
            color: #b7791f;
        }

        .confirmed {
            color: #2563a6;
        }

        .completed {
            color: #26834a;
        }

        .cancelled {
            color: #c0392b;
        }

        .status-form {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .status-form select {
            max-width: 125px;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #76545b;
        }

        .notes {
            max-width: 180px;
            overflow-wrap: anywhere;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .filter-section {
                padding: 12px;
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

    <h1>Manage Appointments</h1>

    <p class="description">
        View, search and manage customer appointments at Blush & Bloom.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="filter-section">

        <h3>Search and Filter Appointments</h3>

        <form method="GET" action="appointments.php">

            <input
                type="text"
                name="search"
                placeholder="Search by customer or appointment ID"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <select name="status">
                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $status): ?>
                    <option
                        value="<?php echo htmlspecialchars($status); ?>"
                        <?php echo $statusFilter === $status ? 'selected' : ''; ?>
                    >
                        <?php echo ucfirst($status); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit">Search</button>

            <a class="reset-link" href="appointments.php">Reset</a>

        </form>

    </div>

    <h3>Total Appointments: <?php echo count($appointments); ?></h3>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Customer</th>
                    <th>Beautician</th>
                    <th>Services</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Amount (NPR)</th>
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
                                <?php echo htmlspecialchars($appointment['appointment_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['customer_name']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $appointment['beautician_name'] ?? 'Not assigned'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $appointment['service_names'] ?? 'No services listed'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date('d M Y', strtotime($appointment['appointment_date']))
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    date('h:i A', strtotime($appointment['start_time']))
                                );
                                ?>
                                -
                                <?php
                                echo htmlspecialchars(
                                    date('h:i A', strtotime($appointment['end_time']))
                                );
                                ?>
                            </td>

                            <td>
                                NPR <?php
                                echo number_format((float)$appointment['total_amount'], 2);
                                ?>
                            </td>

                            <td class="notes">
                                <?php
                                echo htmlspecialchars(
                                    $appointment['notes'] ?? '—'
                                );
                                ?>
                            </td>

                            <td>
                                <span class="status <?php echo htmlspecialchars($appointment['status']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($appointment['status'])); ?>
                                </span>
                            </td>

                            <td>

                                <form method="POST" action="appointments.php" class="status-form">

                                    <input
                                        type="hidden"
                                        name="appointment_id"
                                        value="<?php echo htmlspecialchars($appointment['appointment_id']); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                                    >

                                    <select name="status" required>

                                        <?php foreach ($allowedStatuses as $status): ?>

                                            <option
                                                value="<?php echo htmlspecialchars($status); ?>"
                                                <?php echo $appointment['status'] === $status ? 'selected' : ''; ?>
                                            >
                                                <?php echo ucfirst($status); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" name="update_status">
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty-message">
                            No appointments found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</body>
</html>
