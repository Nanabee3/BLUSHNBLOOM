
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$successMessage = '';
$errorMessage = '';

// Save updated business hours
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare("
            UPDATE business_hours
            SET opening_time = :opening_time,
                closing_time = :closing_time,
                is_closed = :is_closed
            WHERE day_of_week = :day_of_week
        ");

        foreach ($days as $dayNumber => $dayName) {

            $isClosed = isset($_POST['is_closed'][$dayNumber]) ? 1 : 0;

            $openingTime = $_POST['opening_time'][$dayNumber] ?? '';
            $closingTime = $_POST['closing_time'][$dayNumber] ?? '';

            if (!$isClosed) {

                if (
                    !preg_match('/^\d{2}:\d{2}$/', $openingTime) ||
                    !preg_match('/^\d{2}:\d{2}$/', $closingTime)
                ) {
                    throw new Exception("Please enter valid times for $dayName.");
                }

                if ($openingTime >= $closingTime) {
                    throw new Exception(
                        "Closing time must be later than opening time on $dayName."
                    );
                }

            } else {
                $openingTime = null;
                $closingTime = null;
            }

            $updateStmt->execute([
                ':opening_time' => $openingTime,
                ':closing_time' => $closingTime,
                ':is_closed' => $isClosed,
                ':day_of_week' => $dayNumber
            ]);

            if ($updateStmt->rowCount() === 0) {
                $checkStmt = $pdo->prepare("
                    SELECT business_hour_id
                    FROM business_hours
                    WHERE day_of_week = ?
                ");
                $checkStmt->execute([$dayNumber]);

                if (!$checkStmt->fetch()) {
                    throw new Exception(
                        "Business hours record missing for $dayName."
                    );
                }
            }
        }

        $pdo->commit();
        $successMessage = 'Business hours updated successfully.';

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $errorMessage = $e->getMessage();
    }
}

// Fetch business hours
$stmt = $pdo->query("
    SELECT day_of_week, opening_time, closing_time, is_closed
    FROM business_hours
    ORDER BY day_of_week ASC
");

$businessHours = $stmt->fetchAll();

$hoursByDay = [];

foreach ($businessHours as $hour) {
    $hoursByDay[(int) $hour['day_of_week']] = $hour;
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Business Hours - Blush & Bloom</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fbf8f7;
            margin: 0;
            color: #382e31;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            width: 255px;
            min-height: 100vh;
            background: #fff;
            border-right: 1px solid #eee3e5;
            padding: 32px 22px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            box-sizing: border-box;
        }

        .sidebar-brand {
            padding: 4px 8px 28px;
            border-bottom: 1px solid #eee3e5;
        }

        .admin-brand {
            color: #92535e;
            font-family: Georgia, serif;
            font-size: 25px;
            font-weight: 600;
        }

        .admin-subtitle {
            color: #8b7b7e;
            font-size: 12px;
            margin-top: 8px;
        }

        .sidebar-label {
            color: #a29497;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.6px;
            margin: 30px 8px 14px;
        }

        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .admin-nav a {
            display: flex;
            align-items: center;
            min-height: 45px;
            padding: 12px 14px;
            border-radius: 8px;
            color: #695a5e;
            text-decoration: none;
            font-size: 13px;
            box-sizing: border-box;
        }

        .admin-nav a:hover {
            background: #fcf3f5;
        }

        .admin-nav a.active {
            background: #f9e9ed;
            color: #92535e;
            font-weight: bold;
            border-left: 3px solid #b76e79;
        }

        .admin-logout {
            display: block;
            margin-top: auto;
            padding: 12px 15px;
            text-decoration: none;
            color: #a34f5d;
            border: 1px solid #eee3e5;
            border-radius: 8px;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
        }

        .admin-main {
            flex: 1;
            min-width: 0;
            padding: 38px 42px;
        }

        .page-eyebrow {
            color: #b76e79;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 9px;
        }

        h1 {
            font-family: Georgia, serif;
            font-size: 31px;
            font-weight: 600;
            margin: 0;
        }

        .page-description {
            color: #8b7b7e;
            font-size: 13px;
            margin-top: 9px;
            line-height: 1.6;
        }

        .hours-card {
            background: #fff;
            border: 1px solid #eee3e5;
            border-radius: 12px;
            padding: 26px;
            margin-top: 30px;
            box-shadow: 0 5px 24px rgba(65, 35, 42, 0.045);
        }

        .hours-card h2 {
            font-family: Georgia, serif;
            font-size: 21px;
            margin: 0 0 8px;
        }

        .card-description {
            color: #8b7b7e;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .hours-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 110px;
            align-items: center;
            gap: 18px;
            padding: 17px 0;
            border-bottom: 1px solid #f1e8ea;
        }

        .hours-row:last-child {
            border-bottom: none;
        }

        .day-name {
            font-size: 14px;
            font-weight: bold;
        }

        .time-field label {
            display: block;
            color: #8b7b7e;
            font-size: 11px;
            margin-bottom: 7px;
        }

        .time-field input {
            width: 100%;
            padding: 10px;
            border: 1px solid #eadde0;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 13px;
        }

        .closed-option {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            color: #695a5e;
        }

        .closed-option input {
            accent-color: #b76e79;
        }

        .closed-status {
            color: #b76e79;
            font-size: 12px;
            font-weight: bold;
        }

        .message {
            padding: 13px 16px;
            border-radius: 7px;
            margin-top: 20px;
            font-size: 13px;
        }

        .success {
            background: #e8f7ec;
            color: #287a3e;
        }

        .error {
            background: #fff0f0;
            color: #b42332;
        }

        .save-button {
            margin-top: 25px;
            background: #b76e79;
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: 13px 25px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-button:hover {
            background: #92535e;
        }

        @media (max-width: 850px) {
            .admin-sidebar {
                width: 210px;
            }

            .admin-main {
                padding: 25px 20px;
            }

            .hours-row {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 600px) {
            .admin-layout {
                flex-direction: column;
            }

            .admin-sidebar {
                width: 100%;
                min-height: auto;
            }

            .admin-main {
                padding: 25px 15px;
            }

            .hours-row {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
    </style>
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
            <a href="reports.php">Reports & Analytics</a>
            <a href="business_hours.php" class="active">Business Hours</a>
            <a href="activity_logs.php">Activity Logs</a>
        </nav>

        <a href="../logout.php" class="admin-logout">Logout</a>

    </aside>

    <main class="admin-main">

        <p class="page-eyebrow">BUSINESS SETTINGS</p>

        <h1>Business Hours</h1>

        <p class="page-description">
            Manage the opening and closing schedule of Blush & Bloom.
        </p>

        <?php if ($successMessage): ?>
            <div class="message success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="message error">
                <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <section class="hours-card">

            <h2>Weekly Schedule</h2>

            <p class="card-description">
                Set the opening and closing times for each day.
                Select Closed if the parlour does not operate that day.
            </p>

            <form method="POST">

                <?php foreach ($days as $dayNumber => $dayName): ?>

                    <?php
                    $hour = $hoursByDay[$dayNumber] ?? null;
                    $isClosed = !$hour || (int) $hour['is_closed'] === 1;
                    ?>

                    <div class="hours-row">

                        <div class="day-name">
                            <?php echo htmlspecialchars($dayName); ?>
                        </div>

                        <div class="time-field">
                            <label for="opening_<?php echo $dayNumber; ?>">
                                Opening Time
                            </label>

                            <input
                                type="time"
                                id="opening_<?php echo $dayNumber; ?>"
                                name="opening_time[<?php echo $dayNumber; ?>]"
                                value="<?php echo htmlspecialchars(
                                    $hour['opening_time'] ? substr($hour['opening_time'], 0, 5) : ''
                                ); ?>"
                                <?php echo $isClosed ? 'disabled' : 'required'; ?>
                            >
                        </div>

                        <div class="time-field">
                            <label for="closing_<?php echo $dayNumber; ?>">
                                Closing Time
                            </label>

                            <input
                                type="time"
                                id="closing_<?php echo $dayNumber; ?>"
                                name="closing_time[<?php echo $dayNumber; ?>]"
                                value="<?php echo htmlspecialchars(
                                    $hour['closing_time'] ? substr($hour['closing_time'], 0, 5) : ''
                                ); ?>"
                                <?php echo $isClosed ? 'disabled' : 'required'; ?>
                            >
                        </div>

                        <label class="closed-option">
                            <input
                                type="checkbox"
                                name="is_closed[<?php echo $dayNumber; ?>]"
                                value="1"
                                <?php echo $isClosed ? 'checked' : ''; ?>
                                onchange="toggleTimeInputs(this, <?php echo $dayNumber; ?>)"
                            >
                            Closed
                        </label>

                    </div>

                <?php endforeach; ?>

                <button type="submit" class="save-button">
                    Save Business Hours
                </button>

            </form>

        </section>

    </main>

</div>

<script>
function toggleTimeInputs(checkbox, dayNumber) {
    const opening = document.getElementById('opening_' + dayNumber);
    const closing = document.getElementById('closing_' + dayNumber);

    opening.disabled = checkbox.checked;
    closing.disabled = checkbox.checked;

    opening.required = !checkbox.checked;
    closing.required = !checkbox.checked;
}
</script>

</body>
</html>
