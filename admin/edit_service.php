
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Get service ID from URL
$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$serviceId || $serviceId <= 0) {
    header('Location: services.php');
    exit();
}

// Fetch selected service
$stmt = $pdo->prepare("
    SELECT service_id, service_name, description, price, duration, status
    FROM services
    WHERE service_id = ?
");

$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    header('Location: services.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {

        $serviceName = trim($_POST['service_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $duration = filter_var($_POST['duration'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';

        if ($serviceName === '') {
            $error = 'Service name is required.';
        } elseif (strlen($serviceName) > 100) {
            $error = 'Service name is too long.';
        } elseif (strlen($description) > 1000) {
            $error = 'Description is too long.';
        } elseif ($price === false || $price <= 0) {
            $error = 'Please enter a valid price greater than zero.';
        } elseif ($duration === false || $duration <= 0 || $duration > 1440) {
            $error = 'Duration must be between 1 and 1440 minutes.';
        } elseif (!in_array($status, ['active', 'inactive'], true)) {
            $error = 'Please select a valid service status.';
        } else {

            try {
                $update = $pdo->prepare("
                    UPDATE services
                    SET service_name = ?,
                        description = ?,
                        price = ?,
                        duration = ?,
                        status = ?
                    WHERE service_id = ?
                ");

                $update->execute([
                    $serviceName,
                    $description,
                    $price,
                    $duration,
                    $status,
                    $serviceId
                ]);

                header('Location: services.php?updated=1');
                exit();

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Unable to update service details.';
            }
        }

        if ($error !== '') {
            $service['service_name'] = $serviceName;
            $service['description'] = $description;
            $service['price'] = $_POST['price'] ?? '';
            $service['duration'] = $_POST['duration'] ?? '';
            $service['status'] = $status;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Service | Blush & Bloom</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #fff5f7;
            color: #49343c;
        }

        .container {
            max-width: 650px;
            margin: 30px auto;
            padding: 35px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }

        h1 {
            color: #b85c7a;
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e8c4d0;
            border-radius: 7px;
            font-size: 15px;
            font-family: Arial, sans-serif;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .error {
            background: #fde8e8;
            color: #a12e2e;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        button, .cancel {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        button {
            background: #b85c7a;
            color: white;
        }

        .cancel {
            background: #f4e8ec;
            color: #88435b;
        }

        @media (max-width: 500px) {
            .container {
                padding: 22px;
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

    <h1>Edit Service</h1>

    <p>Update the service details below.</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['csrf_token']) ?>"
        >

        <div class="form-group">
            <label for="service_name">Service Name</label>
            <input
                type="text"
                id="service_name"
                name="service_name"
                maxlength="100"
                value="<?= escape($service['service_name']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea
                id="description"
                name="description"
                maxlength="1000"
            ><?= escape($service['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="price">Price (NPR)</label>
            <input
                type="number"
                id="price"
                name="price"
                min="0.01"
                step="0.01"
                value="<?= escape($service['price']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="duration">Duration (Minutes)</label>
            <input
                type="number"
                id="duration"
                name="duration"
                min="1"
                max="1440"
                value="<?= escape($service['duration']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="active"
                    <?= $service['status'] === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="inactive"
                    <?= $service['status'] === 'inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>
            </select>
        </div>

        <div class="actions">
            <button type="submit">Save Changes</button>

            <a href="services.php" class="cancel">Cancel</a>
        </div>

    </form>

</div>

</body>
</html>
