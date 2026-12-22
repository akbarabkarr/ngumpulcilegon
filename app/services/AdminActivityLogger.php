<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Models\AdminActivityLog;
use Throwable;

/**
 * Pencatat aktivitas administratif ke tabel admin_activity_logs.
 */
final class AdminActivityLogger
{
    public static function log(
        string $action,
        ?string $targetType,
        ?int $targetId,
        string $description,
        ?Request $request = null,
    ): void {
        $adminId = Auth::id();

        if ($adminId === null) {
            return;
        }

        try {
            AdminActivityLog::create([
                'admin_id' => $adminId,
                'action' => mb_substr(trim($action), 0, 80),
                'target_type' => $targetType !== null ? mb_substr($targetType, 0, 60) : null,
                'target_id' => $targetId,
                'description' => mb_substr(trim($description), 0, 2000),
                'ip_address' => $request !== null ? mb_substr($request->ip, 0, 45) : null,
                'user_agent' => $request !== null ? mb_substr($request->userAgent, 0, 255) : null,
            ]);
        } catch (Throwable $exception) {
            Logger::warning('Gagal mencatat aktivitas admin.', [
                'action' => $action,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
