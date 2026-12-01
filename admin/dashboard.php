/**
 * Admin Dashboard - Blush & Bloom
 * Displays overall parlour statistics and quick management links.
 */


<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

// Dashboard statistics
$customerCount = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'customer'
")->fetchColumn();

$serviceCount = $pdo->query("
    SELECT COUNT(*) FROM services
")->fetchColumn();

$beauticianCount = $pdo->query("
    SELECT COUNT(*) FROM beautician_profiles
")->fetchColumn();

$appointmentCount = $pdo->query("
    SELECT COUNT(*) FROM appointments
")->fetchColumn();

// Recent appointments
$recentStmt = $pdo->query("
    SELECT
        a.appointment_id,
        a.appointment_date,
        a.start_time,
        a.status,
        a.total_amount,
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
    GROUP BY a.appointment_id
    ORDER BY a.created_at DESC
    LIMIT 5
");

$recentAppointments = $recentStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Blush & Bloom</title>
<link rel="stylesheet" href="../assets/css/admin.css?v=3">
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">

        <div class="sidebar-brand">
            <h2 class="admin-brand">Blush & Bloom</h2>
            <p class="admin-subtitle">Administration Panel</p>
        </div>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="admin-nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="users.php">Manage Users</a>
            <a href="services.php">Manage Services</a>
            <a href="beauticians.php">Manage Beauticians</a>
            <a href="appointments.php">Appointments</a>
            <a href="reports.php">Reports & Analytics</a>
            <a href="activity_logs.php">Activity Logs</a>
        </nav>

        <a href="../logout.php" class="admin-logout">Logout</a>

    </aside>

    <!-- Main Dashboard -->
    <main class="admin-main">

        <header class="admin-topbar">

            <div>
                <p class="page-eyebrow">OVERVIEW</p>
                <h1>Dashboard</h1>
                <p class="admin-welcome">
                    Welcome back, Administrator. Here's what's happening at your parlour.
                </p>
            </div>

            <div class="admin-user">
                <span class="admin-user-dot"></span>
                Administrator
            </div>

        </header>

        <!-- Statistics -->
        <section class="dashboard-section">

            <div class="section-heading">
                <div>
                    <h2>Business Overview</h2>
                    <p>Summary of your parlour's activity</p>
                </div>
            </div>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-label">Total Customers</span>
                        <span class="stat-icon">CU</span>
                    </div>
                    <h2><?php echo (int) $customerCount; ?></h2>
                    <p class="stat-description">Registered customers</p>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-label">Total Services</span>
                        <span class="stat-icon">SV</span>
                    </div>
                    <h2><?php echo (int) $serviceCount; ?></h2>
                    <p class="stat-description">Available parlour services</p>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-label">Beauticians</span>
                        <span class="stat-icon">BE</span>
                    </div>
                    <h2><?php echo (int) $beauticianCount; ?></h2>
                    <p class="stat-description">Registered professionals</p>
                </div>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-label">Appointments</span>
                        <span class="stat-icon">AP</span>
                    </div>
                    <h2><?php echo (int) $appointmentCount; ?></h2>
                    <p class="stat-description">Total bookings received</p>
                </div>

            </div>

        </section>

        <!-- Recent Appointments -->
        <section class="dashboard-section recent-section">

            <div class="section-heading recent-heading">
                <div>
                    <h2>Recent Appointments</h2>
                    <p>The latest five bookings at Blush & Bloom</p>
                </div>

                <a href="appointments.php" class="view-all-link">
                    View all appointments
                </a>
            </div>

            <div class="recent-table-wrapper">

                <table class="recent-table">

                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Beautician</th>
                            <th>Date & Time</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($recentAppointments) > 0): ?>

                        <?php foreach ($recentAppointments as $appointment): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($appointment['customer_name']); ?>
                                    </strong>
                                    <span class="table-subtext">
                                        Booking #<?php echo (int) $appointment['appointment_id']; ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(
                                        $appointment['service_names'] ?? 'No services listed'
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(
                                        $appointment['beautician_name'] ?? 'Not assigned'
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(
                                        date('d M Y', strtotime($appointment['appointment_date']))
                                    ); ?>
                                    <span class="table-subtext">
                                        <?php echo htmlspecialchars(
                                            date('h:i A', strtotime($appointment['start_time']))
                                        ); ?>
                                    </span>
                                </td>

                                <td>
                                    NPR <?php echo number_format(
                                        (float) $appointment['total_amount'],
                                        2
                                    ); ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars($appointment['status']); ?>">
                                        <?php echo htmlspecialchars(ucfirst($appointment['status'])); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                No appointments have been received yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>

