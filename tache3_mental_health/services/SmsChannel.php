<?php
declare(strict_types=1);

require_once __DIR__ . '/NotificationChannel.php';
require_once __DIR__ . '/../config/env.php';

/**
 * Tache 3 — Canal SMS générique.
 *
 * Le fournisseur est remplaçable sans modifier le service métier : il suffit
 * de pointer SMS_HTTP_URL vers une passerelle acceptant un POST JSON
 * {to, message, sender} et, si nécessaire, un jeton Bearer.
 */
final class SmsChannel implements NotificationChannelInterface
{
    public function __construct(
        private string $url,
        private string $token,
        private string $sender
    ) {
    }

    public static function fromEnv(): self
    {
        return new self(
            (string)mh_env('SMS_HTTP_URL', ''),
            (string)mh_env('SMS_HTTP_TOKEN', ''),
            (string)mh_env('SMS_SENDER', 'HIPPOCRATES')
        );
    }

    public function name(): string
    {
        return 'sms';
    }

    public function send(string $recipient, string $subject, string $message): bool
    {
        if ($this->url === '') {
            throw new RuntimeException('Passerelle SMS non configurée (SMS_HTTP_URL manquant).');
        }
        if (trim($recipient) === '') {
            throw new InvalidArgumentException('Numéro de téléphone du destinataire invalide.');
        }

        $payload = json_encode([
            'to'      => $recipient,
            'message' => $message,
            'sender'  => $this->sender,
        ], JSON_UNESCAPED_UNICODE);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($this->token !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers),
                'content'       => $payload,
                'timeout'       => 10,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($this->url, false, $context);
        if ($response === false) {
            throw new RuntimeException('Passerelle SMS injoignable.');
        }

        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches) === 1) {
                $status = (int)$matches[1];
            }
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Passerelle SMS : réponse HTTP ' . $status . '.');
        }

        return true;
    }
}
