
<?php
date_default_timezone_set('Asia/Kathmandu');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Fetch active services
$serviceStmt = $pdo->query("
    SELECT service_id, service_name, description, price, duration
    FROM services
    WHERE status = 'active'
    ORDER BY service_name ASC
");

$services = $serviceStmt->fetchAll();

// Fetch available beauticians
$beauticianStmt = $pdo->query("
    SELECT bp.beautician_id, bp.specialization,
           bp.experience, u.full_name
    FROM beautician_profiles bp
    JOIN users u ON bp.user_id = u.user_id
    WHERE bp.availability = 'available'
      AND u.role = 'beautician'
    ORDER BY u.full_name ASC
");

$beauticians = $beauticianStmt->fetchAll();

// Fetch business hours
$hoursStmt = $pdo->query("
    SELECT day_of_week, opening_time,
           closing_time, is_closed
    FROM business_hours
    ORDER BY day_of_week ASC
");

$businessHours = $hoursStmt->fetchAll();

// Escape output safely
function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Form messages
$successMessage = '';
$errorMessage = '';

// Selected form values
$selectedServices = [];
$selectedBeautician = '';
$appointmentDate = '';
$startTime = '';
$notes = '';

// Booking totals
$totalAmount = 0;
$totalDuration = 0;
$selectedServiceDetails = [];

// Process booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $selectedServices = $_POST['services'] ?? [];
    $selectedBeautician = $_POST['beautician_id'] ?? '';
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Validate CSRF token
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        $errorMessage = 'Invalid form submission. Please refresh the page.';
    }

    // Validate selected services
    if (empty($errorMessage)) {

        if (!is_array($selectedServices) || empty($selectedServices)) {
            $errorMessage = 'Please select at least one service.';
        } else {

            $selectedServices = array_values(array_unique(
                array_filter(
                    $selectedServices,
                    fn($id) => filter_var(
                        $id,
                        FILTER_VALIDATE_INT
                    ) !== false && (int)$id > 0
                )
            ));

            if (empty($selectedServices)) {
                $errorMessage = 'Please select valid services.';
            }
        }
    }

    // Validate beautician
    if (empty($errorMessage)) {

        if (!filter_var($selectedBeautician, FILTER_VALIDATE_INT)) {
            $errorMessage = 'Please select a valid beautician.';
        }
    }

    // Validate appointment date
    if (empty($errorMessage)) {

        $dateObject = DateTime::createFromFormat(
            'Y-m-d',
            $appointmentDate
        );

        if (
            !$dateObject ||
            $dateObject->format('Y-m-d') !== $appointmentDate ||
            $appointmentDate < date('Y-m-d')
        ) {
            $errorMessage = 'Please select a valid appointment date.';
        }
    }

    // Validate start time
    if (empty($errorMessage)) {

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)) {
            $errorMessage = 'Please select a valid appointment time.';
        }
    }

    // Validate notes
    if (strlen($notes) > 1000) {
        $errorMessage = 'Notes cannot exceed 1000 characters.';
    }

    // Fetch selected services from database
    if (empty($errorMessage)) {

        $serviceIds = array_map('intval', $selectedServices);

        $placeholders = implode(
            ',',
            array_fill(0, count($serviceIds), '?')
        );

        $selectedServiceStmt = $pdo->prepare("
            SELECT service_id, service_name, price, duration
            FROM services
            WHERE status = 'active'
              AND service_id IN ($placeholders)
        ");

        $selectedServiceStmt->execute($serviceIds);

        $selectedServiceDetails = $selectedServiceStmt->fetchAll();

        if (count($selectedServiceDetails) !== count($serviceIds)) {

            $errorMessage = 'One or more selected services are unavailable.';

        } else {

            foreach ($selectedServiceDetails as $service) {
                $totalAmount += (float)$service['price'];
                $totalDuration += (int)$service['duration'];
            }
        }
    }

    // Verify selected beautician
    if (empty($errorMessage)) {

        $checkBeautician = $pdo->prepare("
            SELECT beautician_id
            FROM beautician_profiles
            WHERE beautician_id = ?
              AND availability = 'available'
        ");

        $checkBeautician->execute([(int)$selectedBeautician]);

        if (!$checkBeautician->fetch()) {
            $errorMessage = 'The selected beautician is no longer available. Please choose another.';
        }
    }

// Check business hours and appointment conflicts
if (empty($errorMessage)) {

    // Convert PHP weekday to MySQL DAYOFWEEK:
    // Sunday = 1, Monday = 2, ..., Saturday = 7
    $dayOfWeek = (int)date('w', strtotime($appointmentDate)) + 1;

    $hoursStmt = $pdo->prepare("
        SELECT opening_time, closing_time, is_closed
        FROM business_hours
        WHERE day_of_week = ?
    ");

    $hoursStmt->execute([$dayOfWeek]);
    $dayHours = $hoursStmt->fetch();

    if (!$dayHours || (int)$dayHours['is_closed'] === 1) {

        $errorMessage = 'The parlour is closed on the selected day.';

    } else {

        // Calculate appointment start and end
        $startDateTime = DateTime::createFromFormat(
            'Y-m-d H:i',
            $appointmentDate . ' ' . $startTime
        );

        if (!$startDateTime) {

            $errorMessage = 'Invalid appointment date or time.';

        } else {

            $endDateTime = clone $startDateTime;
            $endDateTime->modify('+' . $totalDuration . ' minutes');

            $openingTime = new DateTime($dayHours['opening_time']);
            $closingTime = DateTime::createFromFormat(
    'Y-m-d H:i:s',
    $appointmentDate . ' ' . $dayHours['closing_time']
);
            $selectedStartTime = new DateTime($startTime);

            // Check opening and closing times
            if (
                $selectedStartTime < $openingTime ||
                $endDateTime > $closingTime
            ) {

                $errorMessage = 'Your appointment must be within business hours.';

            } else {

                // Store calculated end time
                $endTime = $endDateTime->format('H:i:s');

                // Check overlapping appointments
                $conflictStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM appointments
                    WHERE beautician_id = ?
                      AND appointment_date = ?
                      AND status IN ('pending', 'confirmed')
                      AND start_time < ?
                      AND end_time > ?
                ");

                $conflictStmt->execute([
                    (int)$selectedBeautician,
                    $appointmentDate,
                    $endTime,
                    $startTime . ':00'
                ]);

                if ((int)$conflictStmt->fetchColumn() > 0) {
                    $errorMessage = 'This time slot is already booked. Please choose another time.';
                }
            }
        }
    }

    }

    // Save the appointment if all validations pass
    if (empty($errorMessage)) {

        try {

            $pdo->beginTransaction();

            // Lock the selected beautician's row
            $lockBeautician = $pdo->prepare("
                SELECT beautician_id
                FROM beautician_profiles
                WHERE beautician_id = ?
                  AND availability = 'available'
                FOR UPDATE
            ");

            $lockBeautician->execute([(int)$selectedBeautician]);

            if (!$lockBeautician->fetch()) {
                throw new Exception(
                    'The selected beautician is no longer available.'
                );
            }

            // Check appointment conflicts again inside transaction
            $finalConflictCheck = $pdo->prepare("
                SELECT COUNT(*)
                FROM appointments
                WHERE beautician_id = ?
                  AND appointment_date = ?
                  AND status IN ('pending', 'confirmed')
                  AND start_time < ?
                  AND end_time > ?
            ");

            $finalConflictCheck->execute([
                (int)$selectedBeautician,
                $appointmentDate,
                $endTime,
                $startTime . ':00'
            ]);

            if ((int)$finalConflictCheck->fetchColumn() > 0) {
                throw new Exception(
                    'This time slot has just been booked. Please choose another.'
                );
            }

            // Insert the main appointment
            $insertAppointment = $pdo->prepare("
                INSERT INTO appointments (
                    customer_id,
                    beautician_id,
                    appointment_date,
                    start_time,
                    end_time,
                    status,
                    total_amount,
                    notes
                ) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)
            ");

            $insertAppointment->execute([
                $_SESSION['user_id'],
                (int)$selectedBeautician,
                $appointmentDate,
                $startTime . ':00',
                $endTime,
                $totalAmount,
                $notes
            ]);

            // Get the newly created appointment ID
            $appointmentId = $pdo->lastInsertId();

            // Insert each selected service
            $insertService = $pdo->prepare("
                INSERT INTO appointment_services (
                    appointment_id,
                    service_id,
                    service_name,
                    unit_price,
                    duration
                ) VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($selectedServiceDetails as $service) {

                $insertService->execute([
                    $appointmentId,
                    $service['service_id'],
                    $service['service_name'],
                    $service['price'],
                    $service['duration']
                ]);
            }

            // Commit the complete booking
            $pdo->commit();

            $successMessage = 'Your appointment has been booked successfully! Your booking is pending confirmation.';

            // Clear submitted form values
            $selectedServices = [];
            $selectedBeautician = '';
            $appointmentDate = '';
            $startTime = '';
            $notes = '';

            $totalAmount = 0;
            $totalDuration = 0;
            $selectedServiceDetails = [];

            // Generate a new CSRF token
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $csrfToken = $_SESSION['csrf_token'];

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errorMessage = $e->getMessage();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Appointment booking error: ' . $e->getMessage());

            $errorMessage = 'Unable to complete your booking. Please try again.';
        }
    }

}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment | Blush & Bloom</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff7f8;
            color: #49343b;
        }

        header {
            background: #ffffff;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .logo {
            color: #b76e79;
            font-size: 25px;
            font-weight: bold;
        }

        nav {
            display: flex;
            gap: 22px;
            flex-wrap: wrap;
        }

        nav a {
            text-decoration: none;
            color: #624b52;
            font-size: 14px;
        }

        nav a:hover {
            color: #b76e79;
        }

        .page-title {
            text-align: center;
            padding: 40px 15px 20px;
        }

        .page-title h1 {
            color: #a95f70;
            margin-bottom: 10px;
        }

        .page-title p {
            color: #826d74;
        }

        .container {
            max-width: 900px;
            margin: 20px auto 60px;
            padding: 0 20px;
        }

        .booking-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }

        .section-title {
            color: #a95f70;
            margin: 25px 0 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1dce1;
        }

        .section-title:first-child {
            margin-top: 0;
        }

        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
        }

        .service-option {
            border: 1px solid #efd5dc;
            border-radius: 9px;
            padding: 16px;
            display: flex;
            gap: 10px;
            cursor: pointer;
            transition: 0.2s;
        }

        .service-option:hover {
            border-color: #bd7787;
            background: #fff8fa;
        }

       .service-option input[type="checkbox"] {
    width: 16px;
    height: 16px;
    min-width: 16px;
    margin: 3px 0 0;
    padding: 0;
    accent-color: #b76e79;
    cursor: pointer;
}

        .service-name {
            font-weight: bold;
            margin-bottom: 6px;
        }

        .service-info {
            color: #806c72;
            font-size: 13px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e4cbd2;
            border-radius: 7px;
            font-size: 14px;
            font-family: inherit;
            background: white;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #b76e79;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .summary {
            background: #fff4f6;
            border: 1px solid #efd5dc;
            padding: 20px;
            border-radius: 9px;
            margin: 25px 0;
        }

        .summary h3 {
            color: #a95f70;
            margin-bottom: 12px;
        }

        .summary p {
            margin: 8px 0;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #b76e79;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #985563;
        }

        .message {
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 7px;
        }

        .success {
            background: #e9f7ee;
            color: #24683a;
        }

        .error {
            background: #fdebed;
            color: #a52b39;
        }

        .empty-message {
            padding: 15px;
            background: #fff4f6;
            border-radius: 8px;
            color: #826d74;
        }

        footer {
            text-align: center;
            padding: 20px;
            background: #ffffff;
            color: #826d74;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            nav {
                justify-content: center;
                gap: 12px;
            }

            .booking-card {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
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

<section class="page-title">
    <h1>Book Your Appointment</h1>
    <p>Choose your favourite services and schedule your beauty session.</p>
</section>

<main class="container">

    <div class="booking-card">

        <?php if (!empty($successMessage)): ?>
            <div class="message success">
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="message error">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($services)): ?>

            <div class="empty-message">
                No services are currently available. Please check again later.
            </div>

        <?php elseif (empty($beauticians)): ?>

            <div class="empty-message">
                No beauticians are currently available for booking.
                Please check again later.
            </div>

        <?php else: ?>

            <form method="POST" action="book.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <h2 class="section-title">1. Select Your Services</h2>

                <div class="service-grid">

                    <?php foreach ($services as $service): ?>

                        <label class="service-option">

                            <input
                                type="checkbox"
                                name="services[]"
                                value="<?= e($service['service_id']) ?>"
                                data-price="<?= e($service['price']) ?>"
                                data-duration="<?= e($service['duration']) ?>"
                                <?= in_array(
                                    (string)$service['service_id'],
                                    array_map('strval', $selectedServices),
                                    true
                                ) ? 'checked' : '' ?>
                            >

                            <div>
                                <div class="service-name">
                                    <?= e($service['service_name']) ?>
                                </div>

                                <div class="service-info">
                                    NPR <?= number_format((float)$service['price'], 2) ?>
                                </div>

                                <div class="service-info">
                                    <?= (int)$service['duration'] ?> minutes
                                </div>

                            </div>

                        </label>

                    <?php endforeach; ?>

                </div>

                <h2 class="section-title">2. Choose Your Beautician</h2>

                <div class="form-group">

                    <label for="beautician_id">Available Beautician</label>

                    <select
                        name="beautician_id"
                        id="beautician_id"
                        required
                    >

                        <option value="">-- Select Beautician --</option>

                        <?php foreach ($beauticians as $beautician): ?>

                            <option
                                value="<?= e($beautician['beautician_id']) ?>"
                                <?= (string)$selectedBeautician ===
                                    (string)$beautician['beautician_id']
                                    ? 'selected' : '' ?>
                            >
                                <?= e($beautician['full_name']) ?>
                                - <?= e($beautician['specialization']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <h2 class="section-title">3. Select Date and Time</h2>

                <div class="form-row">

                    <div class="form-group">

                        <label for="appointment_date">Appointment Date</label>

                        <input
                            type="date"
                            id="appointment_date"
                            name="appointment_date"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= e($appointmentDate) ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="start_time">Starting Time</label>

                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                            value="<?= e($startTime) ?>"
                            required
                        >

                    </div>

                </div>

                <h2 class="section-title">4. Additional Information</h2>

                <div class="form-group">

                    <label for="notes">Notes (Optional)</label>

                    <textarea
                        id="notes"
                        name="notes"
                        maxlength="1000"
                        placeholder="Any special requests or preferences?"
                    ><?= e($notes) ?></textarea>

                </div>

                <div class="summary">

                    <h3>Booking Summary</h3>

                    <p>
                        Selected Services:
                        <strong id="selectedCount">0</strong>
                    </p>

                    <p>
                        Total Duration:
                        <strong id="totalDuration">0 minutes</strong>
                    </p>

                    <p>
                        Estimated Total:
                        <strong id="totalAmount">NPR 0.00</strong>
                    </p>

                    <p class="service-info">
                        Final prices and duration are verified by the server.
                    </p>

                </div>

                <button type="submit" class="submit-btn">
                    Confirm Booking
                </button>

            </form>

        <?php endif; ?>

    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> Blush & Bloom. All Rights Reserved.
</footer>

<script>
    const serviceCheckboxes = document.querySelectorAll(
        'input[name="services[]"]'
    );

    function updateBookingSummary() {

        let totalPrice = 0;
        let totalMinutes = 0;
        let selectedCount = 0;

        serviceCheckboxes.forEach(function(checkbox) {

            if (checkbox.checked) {

                totalPrice += Number(checkbox.dataset.price);
                totalMinutes += Number(checkbox.dataset.duration);
                selectedCount++;

            }

        });

        document.getElementById('selectedCount').textContent =
            selectedCount;

        document.getElementById('totalDuration').textContent =
            totalMinutes + ' minutes';

        document.getElementById('totalAmount').textContent =
            'NPR ' + totalPrice.toFixed(2);
    }

    serviceCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', updateBookingSummary);
    });

    updateBookingSummary();
</script>

</body>
</html>

