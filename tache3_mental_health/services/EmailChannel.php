<?php
declare(strict_types=1);

require_once __DIR__ . '/NotificationChannel.php';
require_once __DIR__ . '/../config/env.php';

/**
 * Tache 3 — Canal e-mail via SMTP natif (sans dépendance externe).
 *
 * Variables d'environnement :
 *   MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD,
 *   MAIL_ENCRYPTION (none|tls|ssl), MAIL_FROM, MAIL_FROM_NAME.
 */
final class EmailChannel implements NotificationChannelInterface
{
    public function __construct(
        private string $host,
        private int $port,
        private string $username,
        private string $password,
        private string $encryption,
        private string $from,
        private string $fromName
    ) {
    }

    public static function fromEnv(): self
    {
        return new self(
            (string)mh_env('MAIL_HOST', ''),
            (int)mh_env('MAIL_PORT', '587'),
            (string)mh_env('MAIL_USERNAME', ''),
            (string)mh_env('MAIL_PASSWORD', ''),
            strtolower((string)mh_env('MAIL_ENCRYPTION', 'tls')),
            (string)mh_env('MAIL_FROM', ''),
            (string)mh_env('MAIL_FROM_NAME', 'Hippocrates')
        );
    }

    public function name(): string
    {
        return 'email';
    }

    public function send(string $recipient, string $subject, string $message): bool
    {
        if ($this->host === '' || $this->from === '') {
            throw new RuntimeException('SMTP non configuré (MAIL_HOST / MAIL_FROM manquants).');
        }
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Adresse e-mail du destinataire invalide.');
        }

        $remote = ($this->encryption === 'ssl' ? 'ssl://' : '') . $this->host . ':' . $this->port;
        $errno  = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 10);
        if (!is_resource($socket)) {
            throw new RuntimeException('Connexion SMTP impossible : ' . ($errstr !== '' ? $errstr : 'erreur réseau'));
        }
        stream_set_timeout($socket, 10);

        try {
            $this->expect($socket, '', [220]);
            $hostname = gethostname() ?: 'localhost';
            $this->expect($socket, 'EHLO ' . $hostname, [250]);

            if ($this->encryption === 'tls') {
                $this->expect($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Négociation STARTTLS impossible.');
                }
                $this->expect($socket, 'EHLO ' . $hostname, [250]);
            }

            if ($this->username !== '') {
                $this->expect($socket, 'AUTH LOGIN', [334]);
                $this->expect($socket, base64_encode($this->username), [334]);
                $this->expect($socket, base64_encode($this->password), [235]);
            }

            $this->expect($socket, 'MAIL FROM:<' . $this->from . '>', [250]);
            $this->expect($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            $this->expect($socket, 'DATA', [354]);

            $data = $this->buildMessage($recipient, $subject, $message);
            fwrite($socket, $data . "\r\n.\r\n");
            $this->expect($socket, '', [250]);
            $this->expect($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }

        return true;
    }

    /** @param resource $socket @param array<int, int> $expected */
    private function expect($socket, string $command, array $expected): string
    {
        if ($command !== '') {
            fwrite($socket, $command . "\r\n");
        }

        $response = '';
        while (($line = fgets($socket, 2048)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('Réponse SMTP inattendue : ' . trim($response));
        }

        return $response;
    }

    private function buildMessage(string $recipient, string $subject, string $message): string
    {
        $fromName = $this->fromName !== '' ? $this->fromName : 'Hippocrates';
        $body     = str_replace(["\r\n", "\r", "\n"], "\r\n", $message);
        $body     = preg_replace('/^\./m', '..', $body) ?? $body;

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->encodeHeader($fromName) . ' <' . $this->from . '>',
            'To: <' . $recipient . '>',
            'Subject: ' . $this->encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (gethostname() ?: 'hippocrates') . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function encodeHeader(string $value): string
    {
        return preg_match('/[\x80-\xFF]/', $value) === 1
            ? '=?UTF-8?B?' . base64_encode($value) . '?='
            : $value;
    }
}
