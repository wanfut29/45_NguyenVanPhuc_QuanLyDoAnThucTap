<?php
require_once __DIR__ . '/../config/env.php';

class SmtpService {
    public static $debug_log = "";
    private static $persistent_socket = null;

    public static function send($to, $subject, $message, $headers = []) {
        if (!is_string($to) || !filter_var($to, FILTER_VALIDATE_EMAIL) || strpbrk($to, "\r\n") !== false) {
            throw new RuntimeException('INVALID_EMAIL');
        }
        $connection = null;
        try {
            $connection = self::openConnection();
            return self::sendRaw($connection, $to, $subject, $message, $headers);
        } finally {
            self::closeConnection($connection);
        }
    }

    public static function configuration(): array {
        $get = static fn(string $key, string $default = ''): string => defined($key) ? (string)constant($key) : (string)env($key, $default);
        $host = $get('SMTP_HOST');
        $port = $get('SMTP_PORT', '587');
        $user = $get('SMTP_USER');
        $pass = $get('SMTP_PASS');
        $encryption = $get('SMTP_ENCRYPTION', 'tls');
        $local = in_array((string)env('APP_ENV', 'production'), ['local', 'development', 'test'], true)
            && in_array($host, ['localhost', '127.0.0.1', '::1', 'mailpit'], true);
        if ($host === '' || !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535
            || strpbrk($host, "\r\n/") !== false || !filter_var($user, FILTER_VALIDATE_EMAIL)
            || !in_array($encryption, ['tls', 'ssl', 'none'], true)
            || ($encryption === 'none' && !$local) || ($pass === '' && !$local)) {
            throw new RuntimeException('EMAIL_NOT_CONFIGURED');
        }
        return compact('host', 'port', 'user', 'pass', 'encryption', 'local');
    }

    /**
     * Optimized for mass mailing (Persistent Connection)
     */
    public static function openConnection() {
        if (self::$persistent_socket) return self::$persistent_socket;

        $config = self::configuration();
        extract($config, EXTR_SKIP);
        $address = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
        $socket = @stream_socket_client($address, $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) { throw new RuntimeException('SMTP_UNAVAILABLE'); }
        stream_set_timeout($socket, 5);
        try {
            self::getResponse($socket, '220');
            self::sendCommand($socket, 'EHLO localhost', '250');
            if ($encryption === 'tls') {
                self::sendCommand($socket, 'STARTTLS', '220');
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('SMTP_TLS_FAILED');
                }
                self::sendCommand($socket, 'EHLO localhost', '250');
            }
            if ($pass !== '') {
                self::sendCommand($socket, 'AUTH LOGIN', '334');
                self::sendCommand($socket, base64_encode($user), '334');
                self::sendCommand($socket, base64_encode($pass), '235');
            }
        } catch (Throwable $e) {
            fclose($socket);
            throw $e;
        }

        self::$persistent_socket = $socket;
        return $socket;
    }

    public static function sendRaw($socket, $to, $subject, $message, $headers = []) {
        $user = self::configuration()['user'];
        self::sendCommand($socket, "MAIL FROM: <$user>", '250');
        self::sendCommand($socket, "RCPT TO: <$to>", '250');
        self::sendCommand($socket, "DATA", '354');

        $data = "To: $to\r\n";
        $data .= "Date: " . date('r') . "\r\n";
        $data .= "Message-ID: <" . time() . "." . uniqid() . "@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ">\r\n";
        $data .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";

        foreach ($headers as $key => $val) {
            if (!is_string($key) || !is_string($val) || strpbrk($key . $val, "\r\n") !== false) {
                throw new RuntimeException('INVALID_MAIL_HEADER');
            }
            $data .= "$key: $val\r\n";
        }
        $message = preg_replace("/\r\n|\r|\n/", "\r\n", (string)$message);
        $message = preg_replace('/(?m)^\./', '..', $message);
        $data .= "\r\n$message\r\n.";

        self::sendCommand($socket, $data, '250');
        return true;
    }

    public static function closeConnection($socket = null) {
        $s = $socket ?? self::$persistent_socket;
        if ($s) {
            @fwrite($s, "QUIT\r\n");
            fclose($s);
        }
        self::$persistent_socket = null;
    }

    private static function sendCommand($socket, $cmd, $expected) {

        fwrite($socket, $cmd . "\r\n");
        return self::getResponse($socket, $expected);
    }

    private static function getResponse($socket, $expected) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }

        if (substr($response, 0, 3) !== $expected) {
            throw new Exception("Lỗi SMTP: Mong đợi $expected nhưng nhận được " . substr($response, 0, 3));
        }
        return $response;
    }

}

