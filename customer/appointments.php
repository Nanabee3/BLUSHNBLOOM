
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

// Generate CSRF token for appointment cancellation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Display any cancellation error message
$cancellationError = $_SESSION['cancellation_error'] ?? '';
unset($_SESSION['cancellation_error']);

$customerId = (int) $_SESSION['user_id'];
// Fetch this customer's appointments and their services
$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        a.notes,
        GROUP_CONCAT(
            aps.service_name
            ORDER BY aps.service_name
            SEPARATOR ', '
        ) AS services
    FROM appointments a
    LEFT JOIN appointment_services aps
        ON a.appointment_id = aps.appointment_id
    WHERE a.customer_id = ?
    GROUP BY
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        a.notes
    ORDER BY
        a.appointment_date DESC,
        a.start_time DESC
");

$stmt->execute([$customerId]);
$appointments = $stmt->fetchAll();

// Escape output safely before displaying it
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
    <title>My Appointments | Blush & Bloom</title>

    <style>
        .message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 8px;
}

.message.error {
    background: #fbe1e1;
    color: #a33b3b;
}

.message.success {
    background: #dff3e5;
    color: #26733e;
}

.cancel-button {
    background: #b94b5b;
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 5px;
    cursor: pointer;
}

.cancel-button:hover {
    background: #963847;
}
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
            background: #ffffff;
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
            max-width: 1100px;
            margin: 45px auto;
            padding: 0 20px;
        }

        h1 {
            color: #a65e70;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #8b747c;
            margin-bottom: 30px;
        }

        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(120, 70, 85, 0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #f1e2e6;
        }

        th {
            background: #f8e8ed;
            color: #754956;
        }

        tr:hover {
            background: #fffafb;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .pending {
            background: #fff0cc;
            color: #936400;
        }

        .confirmed {
            background: #dff3e5;
            color: #26733e;
        }

        .completed {
            background: #e5e8f5;
            color: #46558a;
        }

        .cancelled {
            background: #fbe1e1;
            color: #a33b3b;
        }

        .empty {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 12px;
        }

        .book-link {
            display: inline-block;
            margin-top: 18px;
            padding: 11px 20px;
            background: #b76e79;
            color: white;
            text-decoration: none;
            border-radius: 6px;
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

    <h1>My Appointments</h1>

    <p class="subtitle">
        View and track all your parlour appointments.
    </p>
    <?php if (!empty($cancellationError)): ?>

    <div class="message error">
        <?php echo e($cancellationError); ?>
    </div>

<?php endif; ?>

<?php if (isset($_GET['cancelled'])): ?>

    <div class="message success">
        Your appointment has been cancelled successfully.
    </div>

<?php endif; ?>

    <?php if (empty($appointments)): ?>

        <div class="empty">
            <h3>No appointments found.</h3>

            <p>You have not booked any appointments yet.</p>

            <a href="book.php" class="book-link">
                Book an Appointment
            </a>
        </div>

    <?php else: ?>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Services</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>
                            <td>
                                #<?php echo e($appointment['appointment_id']); ?>
                            </td>

                            <td>
                                <?php echo e($appointment['services'] ?? 'No service'); ?>
                            </td>

                            <td>
                                <?php echo e(date(
                                    'd M Y',
                                    strtotime($appointment['appointment_date'])
                                )); ?>
                            </td>

                            <td>
                                <?php
                                echo e(date(
                                    'h:i A',
                                    strtotime($appointment['start_time'])
                                ));
                                ?>
                                -
                                <?php
                                echo e(date(
                                    'h:i A',
                                    strtotime($appointment['end_time'])
                                ));
                                ?>
                            </td>

                            <td>
                                NPR <?php echo number_format(
                                    (float) $appointment['total_amount'],
                                    2
                                ); ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($appointment['status']); ?>">
                                    <?php echo e($appointment['status']); ?>
                                </span>
                            </td>
                            <td>
    <?php if ($appointment['status'] === 'pending'): ?>

        <form action="cancel.php" method="POST"
              onsubmit="return confirm('Are you sure you want to cancel this appointment?');">

            <input
                type="hidden"
                name="appointment_id"
                value="<?php echo e($appointment['appointment_id']); ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e($_SESSION['csrf_token']); ?>"
            >

            <button type="submit" class="cancel-button">
                Cancel
            </button>

        </form>

    <?php else: ?>

        <span>Not available</span>

    <?php endif; ?>
</td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    <?php endif; ?>

    <a href="book.php" class="book-link">
        Book Another Appointment
    </a>

</div>

<footer>
    &copy; 2026 Blush & Bloom. All Rights Reserved.
</footer>

</body>
</html>
