
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? 'Customer';

// Count all customer appointments
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM appointments WHERE customer_id = ?"
);
$countStmt->execute([$user_id]);
$totalAppointments = $countStmt->fetchColumn();

// Get upcoming appointments
$appointmentStmt = $pdo->prepare(
    "SELECT a.appointment_id, a.appointment_date,
            a.start_time, a.status, a.total_amount,
            GROUP_CONCAT(aps.service_name SEPARATOR ', ') AS services
     FROM appointments a
     LEFT JOIN appointment_services aps
        ON a.appointment_id = aps.appointment_id
     WHERE a.customer_id = ?
       AND a.appointment_date >= CURDATE()
       AND a.status IN ('pending', 'confirmed')
     GROUP BY a.appointment_id
     ORDER BY a.appointment_date ASC, a.start_time ASC
     LIMIT 5"
);
$appointmentStmt->execute([$user_id]);
$upcomingAppointments = $appointmentStmt->fetchAll();

// Get active services
$serviceStmt = $pdo->query(
    "SELECT service_id, service_name, description, price, duration
     FROM services
     WHERE status = 'active'
     ORDER BY service_name ASC
     LIMIT 6"
);
$services = $serviceStmt->fetchAll();

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Blush & Bloom</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            margin: 0;
            background: #fff8fa;
            font-family: Arial, sans-serif;
            color: #44343b;
        }

        .dashboard {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .welcome {
            background: #f8dce6;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .welcome h1 {
            margin-top: 0;
            color: #8b4561;
        }

        .nav {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 30px;
        }

        .nav a, .book-btn {
            background: #a95778;
            color: white;
            padding: 11px 18px;
            text-decoration: none;
            border-radius: 6px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .card h3 {
            color: #96516c;
        }

        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .service-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        .service-card .book-btn {
    display: inline-block;
    margin-top: 15px;
}

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8dce6;
        }

        .empty {
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        @media (max-width: 600px) {
            .dashboard {
                margin: 15px auto;
                padding: 12px;
            }

            table {
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <section class="welcome">
        <h1>Welcome, <?= e($full_name) ?>!</h1>
        <p>Welcome to your Blush & Bloom customer dashboard.</p>
        <p>Manage your appointments and explore our beauty services.</p>
    </section>

    <nav class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="book.php">Book Appointment</a>
        <a href="appointments.php">My Appointments</a>
        <a href="profile.php">My Profile</a>
        <a href="../logout.php">Logout</a>
    </nav>

    <section class="stats">
        <div class="card">
            <h3>Total Appointments</h3>
            <h2><?= e($totalAppointments) ?></h2>
        </div>

        <div class="card">
            <h3>Upcoming Appointments</h3>
            <h2><?= count($upcomingAppointments) ?></h2>
        </div>
    </section>

    <section>
        <h2>My Upcoming Appointments</h2>

        <?php if (empty($upcomingAppointments)): ?>
            <div class="empty">
                <p>You don't have any upcoming appointments.</p>
                <a class="book-btn" href="book.php">Book an Appointment</a>
            </div>
        <?php else: ?>

            <table>
                <thead>
                    <tr>
                        <th>Appointment ID</th>
                        <th>Services</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Amount</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($upcomingAppointments as $appointment): ?>
                        <tr>
                            <td><?= e($appointment['appointment_id']) ?></td>
                            <td><?= e($appointment['services'] ?? 'No service') ?></td>
                            <td><?= e($appointment['appointment_date']) ?></td>
                            <td><?= e($appointment['start_time']) ?></td>
                            <td><?= e(ucfirst($appointment['status'])) ?></td>
                            <td>NPR <?= number_format((float)$appointment['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>
    </section>

    <section>
        <h2>Our Available Services</h2>

        <?php if (empty($services)): ?>
            <div class="empty">
                <p>No active services are available yet.</p>
                <p>Please check again later.</p>
            </div>
        <?php else: ?>

            <div class="service-grid">

                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <h3><?= e($service['service_name']) ?></h3>

                        <p><?= e($service['description'] ?? '') ?></p>

                        <p>
                            <strong>Price:</strong>
                            NPR <?= number_format((float)$service['price'], 2) ?>
                        </p>

                        <p>
                            <strong>Duration:</strong>
                            <?= e($service['duration']) ?> minutes
                        </p>

                        <a class="book-btn" href="book.php">
                            Book Now
                        </a>
                    </div>
                <?php endforeach; ?>

            </div>

        <?php endif; ?>
    </section>

</div>

</body>
</html>
