<?php
/**
 * Background Email Processor for CTUT Thesis Management
 * Purpose: Process pending emails in the queue using persistent SMTP connections.
 * Run via CLI: php cron/process_mail_queue.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../services/SmtpService.php';

// --- CONFIGURATION ---
$chunk_size = 50; // Emails per execution
$max_attempts = 3; // Max retry for failed emails

echo "[".date('Y-m-d H:i:s')."] Starting email queue processor...\n";

$lockRow = fetchOne("SELECT GET_LOCK('st_process_mail_queue_lock', 0) AS acquired");
if (empty($lockRow['acquired'])) {
    echo "Another mail queue worker is running. Exiting.\n";
    exit(0);
}

try {
    // 1. Atomic fetch & mark as 'sending' inside transaction to prevent duplicate pickup
    // Evaluate future-scheduled tasks stored in system_settings (mail_queue_scheduled_at_<id>) inside the same locking read
    $conn->beginTransaction();
    try {
        $nowStr = date('Y-m-d H:i:s');
        $sql = "SELECT mq.*
                FROM mail_queue mq
                LEFT JOIN system_settings ss
                  ON ss.setting_key = CONCAT('mail_queue_scheduled_at_', mq.id)
                WHERE (mq.status = 'pending'
                   OR (mq.status = 'failed' AND mq.attempts < " . (int)$max_attempts . "))
                  AND (ss.setting_value IS NULL OR ss.setting_value <= ?)
                ORDER BY mq.priority DESC, mq.created_at ASC
                LIMIT " . (int)$chunk_size . " FOR UPDATE SKIP LOCKED";
        $emails = fetchAll($sql, [$nowStr]);
        if (!empty($emails)) {
            $ids = array_map(fn($e) => $e['id'], $emails);
            $idPlaceholders = implode(',', array_fill(0, count($ids), '?'));
            execute("UPDATE mail_queue SET status = 'sending' WHERE id IN ($idPlaceholders)", $ids);
        }
        $conn->commit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }

    if (empty($emails)) {
        echo "No pending emails. Exiting.\n";
        return;
    }

    echo "Found " . count($emails) . " emails to process.\n";

    $ids = array_map(fn($e) => $e['id'], $emails);
    $idPlaceholders = implode(',', array_fill(0, count($ids), '?'));

    // 3. Open Persistent Connection
    try {
        $smtpConfig = SmtpService::configuration();
        $fromEmail = $smtpConfig['user'];
        $socket = SmtpService::openConnection();
        echo "SMTP connection established.\n";
    } catch (Exception $e) {
        echo "FAILED to connect to SMTP: " . $e->getMessage() . "\n";
        // Revert status to pending
        execute("UPDATE mail_queue SET status = 'pending' WHERE id IN ($idPlaceholders)", $ids);
        return;
    }

    // 4. Send Loop
    $successCount = 0;
    $failCount = 0;

    foreach ($emails as $email) {
        echo "Sending to: " . $email['recipient_email'] . "... ";

        // Inject HTML boilerplate if not present
        $finalBody = $email['body'];

        $headers = [
            "MIME-Version" => "1.0",
            "Content-type" => "text/html; charset=UTF-8",
            "From" => "Hệ thống Quản lý Khóa luận CTUT <" . $fromEmail . ">"
        ];

        try {
            SmtpService::sendRaw($socket, $email['recipient_email'], $email['subject'], $finalBody, $headers);

            // Success
            execute("UPDATE mail_queue SET status = 'sent', sent_at = CURRENT_TIMESTAMP WHERE id = ?", [$email['id']]);
            execute("DELETE FROM system_settings WHERE setting_key = ?", ['mail_queue_scheduled_at_' . (int)$email['id']]);
            echo "SUCCESS\n";
            $successCount++;
        } catch (Exception $e) {
            // Failure
            $errMsg = $e->getMessage();
            execute("UPDATE mail_queue SET status = 'failed', attempts = attempts + 1, error_message = ? WHERE id = ?", [$errMsg, $email['id']]);
            echo "FAILED (" . $errMsg . ")\n";
            $failCount++;
        }

        // Optional sleep between emails to avoid hitting generic rate limits
        usleep(100000); // 100ms
    }

    // 5. Cleanup
    SmtpService::closeConnection($socket);
    echo "\nProcessing Summary:\n";
    echo "- Total: " . count($emails) . "\n";
    echo "- Sent: $successCount\n";
    echo "- Failed: $failCount\n";
    echo "[".date('Y-m-d H:i:s')."] Processor finished.\n";
} finally {
    execute("DO RELEASE_LOCK('st_process_mail_queue_lock')");
}
