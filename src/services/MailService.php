<?php
// Wrapper for PHPMailer or native mail()

class MailService {
    /**
     * Send professional HTML Email
     */
    /**
     * Send professional HTML Email (Synchronous)
     */
    public static function send($to, $subject, $body) {
        require_once __DIR__ . '/SmtpService.php';
        $htmlContent = self::wrapTemplate($body);
        
        try {
        $sender = SmtpService::configuration()['user'];
        $headers = [
            "MIME-Version" => "1.0",
            "Content-type" => "text/html; charset=UTF-8",
            "From" => "Hệ thống Quản lý Khóa luận CTUT <" . $sender . ">"
        ];

            return SmtpService::send($to, $subject, $htmlContent, $headers);
        } catch (Throwable $e) {
            error_log('EMAIL_DELIVERY_UNAVAILABLE');
            return false;
        }
    }

    /**
     * Store email in queue for background processing (Asynchronous)
     * Now wraps in template by default for consistency.
     */
    public static function queue($to, $subject, $body, $priority = 0, ?string $scheduledAt = null) {
        $htmlContent = self::wrapTemplate($body);
        $scheduledFormatted = null;
        if ($scheduledAt !== null && trim($scheduledAt) !== '') {
            $ts = strtotime($scheduledAt);
            if ($ts !== false) {
                $scheduledFormatted = date('Y-m-d H:i:s', $ts);
            }
        }

        global $conn;
        $pdo = ($conn instanceof PDO)
            ? $conn
            : \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()->getPdo();

        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }
        try {
            $sql = "INSERT INTO mail_queue (recipient_email, subject, body, priority) VALUES (?, ?, ?, ?)";
            $ok = execute($sql, [$to, $subject, $htmlContent, $priority]);
            if ($ok && $scheduledFormatted !== null) {
                $mailId = function_exists('lastId') ? lastId() : (int)$pdo->lastInsertId();
                if ($mailId > 0) {
                    execute(
                        "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                        ['mail_queue_scheduled_at_' . $mailId, $scheduledFormatted]
                    );
                }
            }
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $ok;
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Professional HTML Template Wrapper
     */
    private static function wrapTemplate($body) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { margin: 0; padding: 0; background-color: #f4f7f9; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
                .email-wrapper { width: 100%; background-color: #f4f7f9; padding: 40px 0; }
                .email-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
                .email-header { background-color: #004ac6; padding: 32px; text-align: center; }
                .email-header h1 { color: #ffffff; margin: 0; font-size: 20px; font-weight: 800; text-transform: uppercase; }
                .email-body { padding: 40px 32px; color: #1a1c1e; line-height: 1.7; font-size: 15px; }
                .email-footer { padding: 32px; text-align: center; color: #8e9196; font-size: 12px; }
                .btn-primary { display: inline-block; padding: 14px 28px; background-color: #004ac6; color: #ffffff !important; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 14px; }
                .divider { height: 1px; background-color: #e2e8f0; margin: 32px 0; }
            </style>
        </head>
        <body>
            <div class='email-wrapper'>
                <div class='email-container'>
                    <div class='email-header'><h1>THESIS MANAGEMENT</h1></div>
                    <div class='email-body'>
                        $body
                        <div class='divider'></div>
                        <p style='font-size: 13px; color: #64748b; font-style: italic;'>Đây là email tự động từ hệ thống. Vui lòng không trả lời email này.</p>
                    </div>
                    <div class='email-footer'>
                        <p><b>TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</b></p>
                        <p>&copy; " . date('Y') . " All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>";
    }

}

