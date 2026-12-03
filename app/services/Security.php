<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Sécurité applicative : CSRF, mots de passe, limitation des tentatives.
 */
final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token);
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, ?string $hash): bool
    {
        return is_string($hash) && $hash !== '' && password_verify($password, $hash);
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    // -----------------------------------------------------------------
    // Limitation des tentatives de connexion (base de données)
    // -----------------------------------------------------------------
    public static function isLocked(string $identifier, string $ip): bool
    {
        $row = Database::fetch(
            'SELECT attempts, last_attempt_at FROM login_attempts WHERE identifier = ? AND ip_address = ?',
            [$identifier, $ip]
        );
        if (!$row) {
            return false;
        }
        $max = (int) config('security.max_login_attempts', 5);
        $lockout = (int) config('security.lockout_minutes', 15);
        $last = strtotime((string) $row['last_attempt_at']);
        $expired = (time() - $last) > ($lockout * 60);

        if ($expired) {
            self::clearAttempts($identifier, $ip);
            return false;
        }
        return (int) $row['attempts'] >= $max;
    }

    public static function recordAttempt(string $identifier, string $ip): void
    {
        Database::query(
            'INSERT INTO login_attempts (identifier, ip_address, attempts) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt_at = NOW()',
            [$identifier, $ip]
        );
    }

    public static function clearAttempts(string $identifier, string $ip): void
    {
        Database::query('DELETE FROM login_attempts WHERE identifier = ? AND ip_address = ?', [$identifier, $ip]);
    }

    /** Nettoyage des anciennes entrées (appelé par la tâche planifiée). */
    public static function purgeOldAttempts(int $hours = 24): void
    {
        Database::query('DELETE FROM login_attempts WHERE last_attempt_at < DATE_SUB(NOW(), INTERVAL ? HOUR)', [$hours]);
    }

    /** Valide un nom de fichier téléversé. */
    public static function safeFilename(string $name): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        return substr(slugify($base), 0, 60) ?: 'fichier';
    }
}
