<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Journalisation : fichier (technique) + table admin_logs (actions sensibles).
 */
final class Logger
{
    public static function file(string $channel, string $message): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf("[%s] [%s] %s%s", date('Y-m-d H:i:s'), $channel, $message, PHP_EOL);
        @file_put_contents($dir . '/' . $channel . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function exception(\Throwable $e): void
    {
        self::file('app', sprintf('%s: %s dans %s:%d%s%s', get_class($e), $e->getMessage(),
            $e->getFile(), $e->getLine(), PHP_EOL, $e->getTraceAsString()));
    }

    /** Trace une action administrative (audit). */
    public static function admin(string $action, ?string $entityType = null, ?int $entityId = null,
                                 ?string $details = null): void
    {
        try {
            Database::insert('admin_logs', [
                'admin_id'    => $_SESSION['admin_id'] ?? null,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'details'     => $details,
                'ip_address'  => client_ip(),
                'user_agent'  => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\Throwable $e) {
            self::exception($e);
        }
    }
}
