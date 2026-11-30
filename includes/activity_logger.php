
<?php

/**
 * Record an activity performed by a user.
 *
 * @param PDO         $pdo         Database connection
 * @param int|null    $userId      ID of the user performing the action
 * @param string      $action      Activity type
 * @param string      $description Description of the activity
 */
function logActivity(PDO $pdo, ?int $userId, string $action, string $description): void
{
    try {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO activity_logs
                (user_id, action, description, ip_address)
            VALUES
                (:user_id, :action, :description, :ip_address)
        ");

        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':description' => $description,
            ':ip_address' => $ipAddress
        ]);

    } catch (PDOException $e) {
        // Logging failure should not interrupt the main application.
        error_log("Activity logging failed: " . $e->getMessage());
    }
}
