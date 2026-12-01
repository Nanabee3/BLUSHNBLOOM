
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();



// Appointment statistics
$appointmentStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'confirmed') AS confirmed,
        SUM(status = 'completed') AS completed,
        SUM(status = 'cancelled') AS cancelled
    FROM appointments
")->fetch(PDO::FETCH_ASSOC);

// Revenue from completed appointments
$revenueStmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM appointments
    WHERE status = 'completed'
");

$totalRevenue = $revenueStmt->fetchColumn();

// Monthly appointment statistics for the last 6 months
$monthlyStmt = $pdo->query("
    SELECT
        DATE_FORMAT(appointment_date, '%Y-%m') AS month_key,
        DATE_FORMAT(appointment_date, '%b %Y') AS month_name,
        COUNT(*) AS total_appointments,
        SUM(status = 'completed') AS completed_appointments
    FROM appointments
    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
      AND appointment_date < DATE_ADD(
          LAST_DAY(CURDATE()), INTERVAL 1 DAY
      )
    GROUP BY DATE_FORMAT(appointment_date, '%Y-%m'),
             DATE_FORMAT(appointment_date, '%b %Y')
    ORDER BY month_key ASC
");

$monthlyStats = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);


// Most popular services
$popularServicesStmt = $pdo->query("
    SELECT
        aps.service_name,
        COUNT(*) AS booking_count
    FROM appointment_services aps
    INNER JOIN appointments a
        ON aps.appointment_id = a.appointment_id
    WHERE a.status != 'cancelled'
    GROUP BY aps.service_id, aps.service_name
    ORDER BY booking_count DESC
    LIMIT 5
");

$popularServices = $popularServicesStmt->fetchAll(PDO::FETCH_ASSOC);

// Beautician performance
$beauticianStmt = $pdo->query("
    SELECT
        u.full_name AS beautician_name,
        COUNT(a.appointment_id) AS total_appointments,
        SUM(a.status = 'completed') AS completed_appointments,
        COALESCE(
            SUM(
                CASE
                    WHEN a.status = 'completed'
                    THEN a.total_amount
                    ELSE 0
                END
            ), 0
        ) AS revenue_generated
    FROM beautician_profiles bp
    INNER JOIN users u
        ON bp.user_id = u.user_id
    LEFT JOIN appointments a
        ON bp.beautician_id = a.beautician_id
    GROUP BY bp.beautician_id, u.full_name
    ORDER BY completed_appointments DESC
");

$beauticianStats = $beauticianStmt->fetchAll(PDO::FETCH_ASSOC);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Blush & Bloom</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=3">

</head>

<body>

<div class="admin-layout">

    <aside class="admin-sidebar">

        <div class="sidebar-brand">
            <h2 class="admin-brand">Blush & Bloom</h2>
            <p class="admin-subtitle">Administration Panel</p>
        </div>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="admin-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="users.php">Manage Users</a>
            <a href="services.php">Manage Services</a>
            <a href="beauticians.php">Manage Beauticians</a>
            <a href="appointments.php">Appointments</a>
            <a href="reports.php" class="active">Reports & Analytics</a>
            <a href="activity_logs.php">Activity Logs</a>
        </nav>

        <a href="../logout.php" class="admin-logout">Logout</a>

    </aside>

    <main class="admin-main">


        <header class="admin-topbar">
            <div>
                <p class="page-eyebrow">BUSINESS INSIGHTS</p>
                <h1>Reports & Analytics</h1>
                <p class="admin-welcome">
                    Track appointments, revenue and business performance.
                </p>
            </div>

            <div class="admin-user">
                <span class="admin-user-dot"></span>
                Administrator
            </div>
        </header>


<!-- Business Overview -->
<section class="dashboard-section">

    <div class="section-heading">
        <div>
            <h2>Business Overview</h2>
            <p>Appointment and revenue summary</p>
        </div>
    </div>

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Total Appointments</span>
                <span class="stat-icon">AP</span>
            </div>
            <h2><?php echo (int) ($appointmentStats['total'] ?? 0); ?></h2>
            <p class="stat-description">All bookings received</p>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Completed</span>
                <span class="stat-icon">CO</span>
            </div>
            <h2><?php echo (int) ($appointmentStats['completed'] ?? 0); ?></h2>
            <p class="stat-description">Successfully completed bookings</p>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Pending</span>
                <span class="stat-icon">PE</span>
            </div>
            <h2><?php echo (int) ($appointmentStats['pending'] ?? 0); ?></h2>
            <p class="stat-description">Awaiting confirmation</p>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Total Revenue</span>
                <span class="stat-icon">RS</span>
            </div>
            <h2>Rs. <?php echo number_format((float) $totalRevenue, 2); ?></h2>
            <p class="stat-description">From completed appointments</p>
        </div>

    </div>

</section>

<!-- Monthly Appointment Report -->
<section class="dashboard-section recent-section">

    <div class="section-heading">
        <div>
            <h2>Monthly Appointments</h2>
            <p>Appointment activity over the last six months</p>
        </div>
    </div>

    <div class="recent-table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Total Appointments</th>
                    <th>Completed Appointments</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($monthlyStats)): ?>
                    <tr>
                        <td colspan="3">No appointment data available yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($monthlyStats as $month): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($month['month_name']); ?>
                            </td>
                            <td>
                                <?php echo (int) $month['total_appointments']; ?>
                            </td>
                            <td>
                                <?php echo (int) $month['completed_appointments']; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>

<!-- Most Popular Services -->
<section class="dashboard-section recent-section">

    <div class="section-heading">
        <div>
            <h2>Most Popular Services</h2>
            <p>Top five services based on customer bookings</p>
        </div>
    </div>

    <div class="recent-table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Service Name</th>
                    <th>Total Bookings</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($popularServices)): ?>
                    <tr>
                        <td colspan="3">No service booking data available yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($popularServices as $index => $service): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td>
                                <?php echo htmlspecialchars($service['service_name']); ?>
                            </td>
                            <td><?php echo (int) $service['booking_count']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>


<!-- Beautician Performance -->
<section class="dashboard-section recent-section">

    <div class="section-heading">
        <div>
            <h2>Beautician Performance</h2>
            <p>Appointment and revenue performance by beautician</p>
        </div>
    </div>

    <div class="recent-table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Beautician</th>
                    <th>Total Appointments</th>
                    <th>Completed</th>
                    <th>Revenue Generated</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($beauticianStats)): ?>
                    <tr>
                        <td colspan="4">No beautician data available yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($beauticianStats as $beautician): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($beautician['beautician_name']); ?>
                            </td>
                            <td>
                                <?php echo (int) $beautician['total_appointments']; ?>
                            </td>
                            <td>
                                <?php echo (int) $beautician['completed_appointments']; ?>
                            </td>
                            <td>
                                Rs. <?php echo number_format((float) $beautician['revenue_generated'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>



    </main>

</div>

</body>
</html>
