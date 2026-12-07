<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ActivityLogger
{
    public static function record(
        string $module,
        string $action,
        string $description,
        ?int $overrideUserId = null,
        ?string $overrideUsername = null
    ): void {
        try {
            $db = Database::getConnection();
            $currentUser = Auth::user();

            $userId = $overrideUserId ?? ($currentUser['id'] ?? null);
            $username = $overrideUsername ?? ($currentUser['username'] ?? 'system');

            $ipAddress = self::resolveClientIp();
            $userAgent = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $db->prepare(
                'INSERT INTO activity_logs 
                 (user_id, username_snapshot, action, module, description, ip_address, user_agent)
                 VALUES 
                 (:user_id, :username_snapshot, :action, :module, :description, :ip_address, :user_agent)'
            );

            $stmt->execute([
                'user_id' => $userId,
                'username_snapshot' => mb_substr($username, 0, 50),
                'action' => strtoupper(mb_substr($action, 0, 50)),
                'module' => strtoupper(mb_substr($module, 0, 50)),
                'description' => mb_substr($description, 0, 255),
                'ip_address' => mb_substr($ipAddress, 0, 45),
                'user_agent' => $userAgent !== '' ? $userAgent : null,
            ]);
        } catch (Throwable) {
            // Fail-safe: jangan ganggu alur utama jika logging gagal
        }
    }

    private static function resolveClientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $ips = explode(',', $forwarded);
            $candidate = trim($ips[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                return $candidate;
            }
        }

        $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '0.0.0.0';
    }
}