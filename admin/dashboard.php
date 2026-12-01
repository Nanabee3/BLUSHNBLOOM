
<?php
/**
 * Admin Dashboard - Blush & Bloom
 * Displays overall parlour statistics and quick management links.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$serviceCount = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Blush & Bloom</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="admin-sidebar">

        <h2 class="admin-brand">Blush & Bloom</h2>
        <p class="admin-subtitle">Administration Panel</p>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="admin-nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="users.php">Manage Users</a>
            <a href="services.php">Manage Services</a>
            <a href="beauticians.php">Manage Beauticians</a>
            <a href="appointments.php">Appointments</a>
            <a href="activity_logs.php">Activity Logs</a>
        </nav>

        <a href="../logout.php" class="admin-logout">Logout</a>

    </aside>

    <!-- Main Content -->
    <main class="admin-main">

        <div class="admin-topbar">
            <div>
                <h1>Admin Dashboard</h1>
                <p class="admin-welcome">
                    Welcome back! Here's an overview of your parlour.
                </p>
            </div>

            <div class="admin-user">
                Administrator
            </div>
        </div>

        <!-- Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Registered Users</p>
                <h2><?php echo (int) $userCount; ?></h2>
            </div>

            <div class="stat-card">
                <p>Total Services</p>
                <h2><?php echo (int) $serviceCount; ?></h2>
            </div>

        </section>

        <!-- Quick Links -->
        <section class="admin-section">

            <h2>Quick Management</h2>

            <div class="quick-links">

                <a href="users.php" class="quick-link">
                    Manage Users
                </a>

                <a href="services.php" class="quick-link">
                    Manage Services
                </a>

                <a href="beauticians.php" class="quick-link">
                    Manage Beauticians
                </a>

                <a href="appointments.php" class="quick-link">
                    View Appointments
                </a>

                <a href="activity_logs.php" class="quick-link">
                    View Activity Logs
                </a>

            </div>

        </section>

    </main>

</div>

</body>
</html>
