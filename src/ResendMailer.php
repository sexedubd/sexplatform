<?php
declare(strict_types=1);

/**
 * Sends transactional email through the Resend HTTPS API.
 * Requires only outbound HTTPS (443); never logs API keys or message content.
 */
final class ResendMailer {
    public static function sendFromEnv(string $to, string $subject, string $body): void {
        $apiKey = trim((string)getenv('RESEND_API_KEY'));
        $fromEmail = trim((string)getenv('RESEND_FROM_EMAIL'));
        $fromName = trim((string)(getenv('RESEND_FROM_NAME') ?: 'SexEdu'));

        if ($apiKey === '' || $fromEmail === ''
            || preg_match('/[\\r\\n]/', $apiKey)
            || !filter_var($to, FILTER_VALIDATE_EMAIL)
            || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)
            || preg_match('/[\\r\\n]/', $fromName)
            || preg_match('/[\\r\\n]/', $subject)) {
            throw new RuntimeException('Resend email configuration is incomplete or invalid.');
        }

        $payload = json_encode([
            'from' => $fromName . ' <' . $fromEmail . '>',
            'to' => [$to],
            'subject' => $subject,
            'text' => $body,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'User-Agent: SexEdu-OTP/1.0',
                ]),
                'content' => $payload,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $response = @file_get_contents('https://api.resend.com/emails', false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('#^HTTP/\\S+\\s+(\\d{3})#', $header, $matches)) {
                $status = (int)$matches[1];
            }
        }

        if ($response === false || $status < 200 || $status >= 300) {
            // Do not include response bodies: provider errors may contain sensitive metadata.
            throw new RuntimeException('Resend API rejected email delivery (HTTP ' . $status . ').');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded) || empty($decoded['id'])) {
            throw new RuntimeException('Resend API returned an unexpected response.');
        }
    }
}
