
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('beautician');

// Get the logged-in beautician's profile.
$stmt = $pdo->prepare("
    SELECT beautician_id, specialization, experience, availability
    FROM beautician_profiles
    WHERE user_id = :user_id
");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$beautician = $stmt->fetch();

if (!$beautician) {
    die("Beautician profile not found. Please contact the administrator.");
}

$beauticianId = (int) $beautician['beautician_id'];

// Count all assigned appointments.
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE beautician_id = :beautician_id
");
$stmt->execute([':beautician_id' => $beauticianId]);
$totalAppointments = (int) $stmt->fetchColumn();

// Count pending appointments.
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE beautician_id = :beautician_id
    AND status = 'pending'
");
$stmt->execute([':beautician_id' => $beauticianId]);
$pendingAppointments = (int) $stmt->fetchColumn();

// Count confirmed appointments.
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE beautician_id = :beautician_id
    AND status = 'confirmed'
");
$stmt->execute([':beautician_id' => $beauticianId]);
$confirmedAppointments = (int) $stmt->fetchColumn();

// Count completed appointments.
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE beautician_id = :beautician_id
    AND status = 'completed'
");
$stmt->execute([':beautician_id' => $beauticianId]);
$completedAppointments = (int) $stmt->fetchColumn();

// Get upcoming appointments.
$stmt = $pdo->prepare("
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status,
        a.total_amount,
        u.full_name AS customer_name
    FROM appointments a
    INNER JOIN users u ON a.customer_id = u.user_id
    WHERE a.beautician_id = :beautician_id
    AND a.appointment_date >= CURDATE()
    AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date ASC, a.start_time ASC
    LIMIT 5
");
$stmt->execute([':beautician_id' => $beauticianId]);
$upcomingAppointments = $stmt->fetchAll();

$fullName = htmlspecialchars($_SESSION['full_name'] ?? 'Beautician');
$specialization = htmlspecialchars($beautician['specialization'] ?? 'Not specified');
$availability = ucfirst($beautician['availability']);

function formatNPR($amount)
{
    return 'NPR ' . number_format((float) $amount, 2);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beautician Dashboard - Blush & Bloom</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff7fa;
            color: #49343d;
        }

        .header {
            background: #ffffff;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f0dce5;
        }

        .logo {
            color: #b76e8c;
            font-size: 23px;
            font-weight: bold;
        }

        .header a {
            color: #a34f73;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            width: 86%;
            max-width: 1200px;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h1 {
            margin-bottom: 8px;
            color: #8e4966;
        }

        .welcome p {
            color: #806b74;
        }

        .profile-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 1px solid #f0dce5;
        }

        .profile-card p {
            margin: 8px 0;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #f0dce5;
            box-shadow: 0 3px 12px rgba(120, 60, 85, 0.05);
        }

        .stat-card h3 {
            margin: 0 0 12px;
            color: #806b74;
            font-size: 15px;
        }

        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #b76e8c;
        }

        .section {
            background: #ffffff;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #f0dce5;
            margin-bottom: 25px;
            overflow-x: auto;
        }

        .section h2 {
            color: #8e4966;
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #f2e5eb;
        }

        th {
            color: #8e4966;
            background: #fff7fa;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #fff0d9;
            color: #94651d;
            font-size: 12px;
            text-transform: capitalize;
        }

        .status.confirmed {
            background: #e6f5eb;
            color: #32744a;
        }

        .status.completed {
            background: #eee8fa;
            color: #6c4c9b;
        }

        .empty {
            color: #806b74;
            padding: 15px 0;
        }

        @media (max-width: 800px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .container {
                width: 92%;
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 18px 5%;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <div class="logo">Blush & Bloom</div>
    <a href="../logout.php">Logout</a>
</header>

<main class="container">

    <section class="welcome">
        <h1>Welcome, <?php echo $fullName; ?>!</h1>
        <p>Here is an overview of your appointments and work.</p>
    </section>

    <section class="profile-card">
        <h2>Your Profile</h2>
        <p><strong>Specialization:</strong> <?php echo $specialization; ?></p>
        <p><strong>Experience:</strong> <?php echo (int) $beautician['experience']; ?> years</p>
        <p><strong>Availability:</strong> <?php echo htmlspecialchars($availability); ?></p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <h3>Total Appointments</h3>
            <div class="number"><?php echo $totalAppointments; ?></div>
        </div>

        <div class="stat-card">
            <h3>Pending</h3>
            <div class="number"><?php echo $pendingAppointments; ?></div>
        </div>

        <div class="stat-card">
            <h3>Confirmed</h3>
            <div class="number"><?php echo $confirmedAppointments; ?></div>
        </div>

        <div class="stat-card">
            <h3>Completed</h3>
            <div class="number"><?php echo $completedAppointments; ?></div>
        </div>

    </section>

    <section class="section">
        <h2>Upcoming Appointments</h2>

        <?php if (count($upcomingAppointments) > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>Appointment ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($upcomingAppointments as $appointment): ?>
                        <tr>
                            <td>#<?php echo (int) $appointment['appointment_id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($appointment['customer_name']); ?>
                            </td>

                            <td>
                                <?php echo date('d M Y', strtotime($appointment['appointment_date'])); ?>
                            </td>

                            <td>
                                <?php
                                echo date('h:i A', strtotime($appointment['start_time']));
                                echo ' - ';
                                echo date('h:i A', strtotime($appointment['end_time']));
                                ?>
                            </td>

                            <td><?php echo formatNPR($appointment['total_amount']); ?></td>

                            <td>
                                <span class="status <?php echo htmlspecialchars($appointment['status']); ?>">
                                    <?php echo htmlspecialchars($appointment['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>

            <p class="empty">You currently have no upcoming appointments.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
