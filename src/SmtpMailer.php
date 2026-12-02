<?php
declare(strict_types=1);

/**
 * Minimal authenticated SMTP sender for the one-time initial Admin OTP.
 * Supports implicit TLS (465) and STARTTLS (587). Never logs message content.
 */
final class SmtpMailer {
    public static function sendFromEnv(string $to, string $subject, string $body): void {
        $host = trim((string)getenv('SMTP_HOST'));
        $port = (int)(getenv('SMTP_PORT') ?: 587);
        $username = (string)getenv('SMTP_USERNAME');
        $password = (string)getenv('SMTP_PASSWORD');
        $encryption = strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls')));
        $from = trim((string)getenv('MAIL_FROM_ADDRESS'));
        $fromName = trim((string)(getenv('MAIL_FROM_NAME') ?: 'SexEdu'));

        foreach ([$host, $username, $password, $from] as $value) {
            if ($value === '' || preg_match('/[\r\n]/', $value)) {
                throw new RuntimeException('SMTP configuration is incomplete.');
            }
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP email address is invalid.');
        }
        if (!in_array($encryption, ['tls', 'ssl'], true) || $port < 1 || $port > 65535) {
            throw new RuntimeException('SMTP transport configuration is invalid.');
        }
        if (preg_match('/[\r\n]/', $fromName) || preg_match('/[\r\n]/', $subject)) {
            throw new RuntimeException('Invalid email header.');
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ]]);
        $socket = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('SMTP connection failed.');
        }

        stream_set_timeout($socket, 15);
        try {
            self::expect($socket, [220]);
            self::command($socket, 'EHLO sexedu.local', [250]);
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('SMTP TLS negotiation failed.');
                }
                self::command($socket, 'EHLO sexedu.local', [250]);
            }
            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode($username), [334]);
            self::command($socket, base64_encode($password), [235]);
            self::command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                'From: ' . $encodedName . ' <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date(DATE_RFC2822),
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n"
                . chunk_split(base64_encode($body), 76, "\r\n");
            $message = preg_replace('/(^|\r\n)\./', '$1..', $message) ?? $message;
            self::write($socket, $message . "\r\n.\r\n");
            self::expect($socket, [250]);
            self::command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private static function command($socket, string $command, array $expected): string {
        self::write($socket, $command . "\r\n");
        return self::expect($socket, $expected);
    }

    /** @param resource $socket */
    private static function write($socket, string $data): void {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('SMTP write failed.');
            }
            $written += $result;
        }
    }

    /** @param resource $socket */
    private static function expect($socket, array $expected): string {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new RuntimeException('SMTP server response timed out.');
            }
            $response .= $line;
            if (strlen($line) < 4 || !ctype_digit(substr($line, 0, 3))) {
                throw new RuntimeException('Invalid SMTP server response.');
            }
            $code = (int)substr($line, 0, 3);
            $more = $line[3] === '-';
        } while ($more);

        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('SMTP server rejected the operation (code ' . $code . ').');
        }
        return $response;
    }
}
