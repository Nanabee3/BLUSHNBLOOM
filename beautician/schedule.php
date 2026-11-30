
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('beautician');

// Fetch beautician profile
$profileStmt = $pdo->prepare("
    SELECT
        beautician_id,
        specialization,
        experience,
        availability
    FROM beautician_profiles
    WHERE user_id = :user_id
");

$profileStmt->execute([
    ':user_id' => $_SESSION['user_id']
]);

$beautician = $profileStmt->fetch();

if (!$beautician) {
    die("Beautician profile not found. Please contact the administrator.");
}

$beauticianId = (int) $beautician['beautician_id'];

// Fetch weekly business hours
$hoursStmt = $pdo->query("
    SELECT day_of_week, opening_time, closing_time, is_closed
    FROM business_hours
    ORDER BY day_of_week
");

$businessHours = $hoursStmt->fetchAll();

// Map database day numbers to day names
$days = [
    1 => 'Sunday',
    2 => 'Monday',
    3 => 'Tuesday',
    4 => 'Wednesday',
    5 => 'Thursday',
    6 => 'Friday',
    7 => 'Saturday'
];

// Fetch upcoming and current appointments assigned to this beautician
$appointmentStmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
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
      AND a.appointment_date >= CURDATE()
      AND a.status IN ('pending', 'confirmed')
    GROUP BY
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        c.full_name,
        c.phone
    ORDER BY a.appointment_date ASC, a.start_time ASC
");

$appointmentStmt->execute([
    ':beautician_id' => $beauticianId
]);

$appointments = $appointmentStmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Schedule | Blush & Bloom</title>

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
            width: 92%;
            max-width: 1200px;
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

        .profile-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .summary-card h3 {
            color: #806b71;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .summary-card p {
            color: #9b536b;
            font-size: 20px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .section {
            margin-bottom: 35px;
        }

        .section h2 {
            color: #9b536b;
            margin-bottom: 18px;
        }

        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0dfe4;
        }

        th {
            background: #f5dce2;
            color: #704453;
        }

        tr:hover {
            background: #fffafb;
        }

        .open {
            display: inline-block;
            background: #dcf3e3;
            color: #286638;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .closed {
            display: inline-block;
            background: #f9dfe1;
            color: #a13c46;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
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

        .empty {
            text-align: center;
            padding: 30px;
            color: #806b71;
        }

        .availability-note {
            background: #fff0f3;
            border-left: 4px solid #b66c83;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            color: #704453;
        }

        @media (max-width: 700px) {
            .profile-summary {
                grid-template-columns: 1fr;
            }

            .container {
                width: 95%;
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

    <h1>My Schedule</h1>

    <p class="subtitle">
        View parlour opening hours and your assigned appointments.
    </p>

    <div class="profile-summary">

        <div class="summary-card">
            <h3>My Specialization</h3>
            <p>
                <?= htmlspecialchars($beautician['specialization'] ?? 'Not specified') ?>
            </p>
        </div>

        <div class="summary-card">
            <h3>Experience</h3>
            <p>
                <?= (int) $beautician['experience'] ?> Years
            </p>
        </div>

        <div class="summary-card">
            <h3>My Availability</h3>
            <p>
                <?= htmlspecialchars($beautician['availability']) ?>
            </p>
        </div>

    </div>

    <div class="availability-note">
        Your availability is currently
        <strong><?= htmlspecialchars($beautician['availability']) ?></strong>.
        Contact the administrator if you need your availability status changed.
    </div>

    <section class="section">

        <h2>Weekly Business Hours</h2>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Opening Time</th>
                        <th>Closing Time</th>
                        <th>Business Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($businessHours) > 0): ?>

                        <?php foreach ($businessHours as $hour): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($days[(int) $hour['day_of_week']] ?? 'Unknown') ?>
                                </td>

                                <?php if ((int) $hour['is_closed'] === 1): ?>

                                    <td>--</td>
                                    <td>--</td>

                                    <td>
                                        <span class="closed">Closed</span>
                                    </td>

                                <?php else: ?>

                                    <td>
                                        <?= date('h:i A', strtotime($hour['opening_time'])) ?>
                                    </td>

                                    <td>
                                        <?= date('h:i A', strtotime($hour['closing_time'])) ?>
                                    </td>

                                    <td>
                                        <span class="open">Open</span>
                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty">
                                Business hours have not been configured yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <section class="section">

        <h2>My Upcoming Appointments</h2>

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
                        <th>Status</th>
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

                                <td>
                                    <span class="status <?= htmlspecialchars($appointment['status']) ?>">
                                        <?= htmlspecialchars($appointment['status']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                You have no upcoming appointments.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</div>

</body>
</html>
