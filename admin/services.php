<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$updated = isset($_GET['updated']) && $_GET['updated'] === '1';

// Fetch all services from the database
$stmt = $pdo->query("
    SELECT service_id, service_name, description, price, duration, status
    FROM services
    ORDER BY service_id ASC
");

$services = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Services - Blush & Bloom</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff5f7;
            margin: 0;
            padding: 30px;
        }

        h1 {
            color: #b76e79;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            margin-top: 20px;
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

        .active {
            color: green;
            font-weight: bold;
        }

        .inactive {
            color: red;
            font-weight: bold;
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

   <body>

    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <h1>Manage Services</h1>
    <p>View all services available at Blush & Bloom.</p>
    <?php if ($updated): ?>
    <p style="
        background: #e8f7ec;
        color: #287a3e;
        padding: 12px;
        border-radius: 6px;
    ">
        Service details updated successfully.
    </p>
<?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Service ID</th>
                <th>Service Name</th>
                <th>Description</th>
                <th>Price (NPR)</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (count($services) > 0): ?>

                <?php foreach ($services as $service): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($service['service_id']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($service['service_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($service['description'] ?? ''); ?>
                        </td>

                        <td>
                            NPR <?php echo number_format((float)$service['price'], 2); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($service['duration']); ?> minutes
                        </td>

                        <td class="<?php echo htmlspecialchars($service['status']); ?>">
                            <?php echo htmlspecialchars(ucfirst($service['status'])); ?>
                        </td>
                        <td>
    <a
        href="edit_service.php?id=<?= urlencode((string) $service['service_id']) ?>"
        style="display:inline-block; padding:8px 14px; background:#fce8ee; color:#88435b; border-radius:6px; text-decoration:none; font-weight:bold;"
    >
        Edit
    </a>
</td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">No services found.</td>
                </tr>

            <?php endif; ?>

        </tbody>
    </table>

</body>
</html>
