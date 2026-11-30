
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$customerId = (int) $_SESSION['user_id'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        $errorMessage = 'Invalid request. Please try again.';

    } else {

        $appointmentId = filter_input(
            INPUT_POST,
            'appointment_id',
            FILTER_VALIDATE_INT
        );

        if (!$appointmentId || $appointmentId <= 0) {

            $errorMessage = 'Invalid appointment selected.';

        } else {

            try {

                // Cancel only this customer's pending appointment
                $stmt = $pdo->prepare("
                    UPDATE appointments
                    SET status = 'cancelled'
                    WHERE appointment_id = ?
                      AND customer_id = ?
                      AND status = 'pending'
                ");

                $stmt->execute([
                    $appointmentId,
                    $customerId
                ]);

                if ($stmt->rowCount() === 1) {

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: appointments.php?cancelled=1');
                    exit();

                } else {

                    $errorMessage = 'Appointment could not be cancelled. It may not belong to you or may no longer be pending.';

                }

            } catch (PDOException $e) {

                error_log('Appointment cancellation failed: ' . $e->getMessage());

                $errorMessage = 'Something went wrong. Please try again later.';

            }
        }
    }
}

// Display an error and return to appointments
if ($errorMessage !== '') {

    $_SESSION['cancellation_error'] = $errorMessage;

    header('Location: appointments.php');
    exit();

}

// Prevent direct access without submitting a form
header('Location: appointments.php');
exit();

?>

