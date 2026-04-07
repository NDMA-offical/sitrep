<?php

namespace App\Services;

use App\Models\ActivityLog;

class ActivityLoggerService
{
    /**
     * Log user activity.
     *
     * @param string $title
     * @param string|null $description
     * @param array|null $tags
     * @param int|null $userId
     */
    public function Activitylogs($action, $description = null, $userId = null)
    {
        ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
        ]);
    }
}
