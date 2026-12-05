<?php
declare(strict_types=1);

/**
 * Tache 3 — Chargement de la configuration locale (.env).
 *
 * Aucun secret n'est écrit dans le code : les valeurs sensibles (SMTP, SMS,
 * contacts administrateurs) proviennent exclusivement de variables
 * d'environnement ou du fichier `.env` ignoré par Git.
 */

/**
 * Lit une variable d'environnement après avoir chargé `.env` si nécessaire.
 */
function mh_env(string $key, ?string $default = null): ?string
{
    static $loaded = false;

    if (!$loaded) {
        $loaded = true;
        $envFile = dirname(__DIR__) . '/.env';
        if (is_file($envFile) && is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$name, $value] = explode('=', $line, 2);
                $name  = trim($name);
                $value = trim($value);
                if ($name === '') {
                    continue;
                }
                if ((str_starts_with($value, '"') && str_ends_with($value, '"'))
                    || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                    $value = substr($value, 1, -1);
                }
                if (getenv($name) === false) {
                    putenv($name . '=' . $value);
                    $_ENV[$name] = $value;
                }
            }
        }
    }

    $value = getenv($key);
    if ($value === false && isset($_ENV[$key])) {
        $value = (string)$_ENV[$key];
    }

    return $value === false ? $default : (string)$value;
}

function mh_env_bool(string $key, bool $default = false): bool
{
    $value = mh_env($key);
    if ($value === null || $value === '') {
        return $default;
    }

    return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
}

function mh_env_list(string $key): array
{
    $value = mh_env($key, '') ?? '';
    if (trim($value) === '') {
        return [];
    }

    return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $item): bool => $item !== ''));
}

// Fuseau horaire applicatif : sert au calcul des rappels et à l'affichage
// des dates côté client. La base et PHP doivent idéalement partager ce fuseau.
$mhTimezone = mh_env('APP_TIMEZONE', 'Africa/Tunis');
if (is_string($mhTimezone) && in_array($mhTimezone, DateTimeZone::listIdentifiers(), true)) {
    date_default_timezone_set($mhTimezone);
}
