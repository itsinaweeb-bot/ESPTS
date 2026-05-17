<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait LogsActivity
{
    protected static function logActivity($action, $module, $description, $departmentId = null, $oldValues = null, $newValues = null)
    {
        return ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'department_id' => $departmentId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    protected static function logDepartmentActivity($action, $description, $departmentId, $oldValues = null, $newValues = null)
    {
        return static::logActivity($action, 'department', $description, $departmentId, $oldValues, $newValues);
    }

    protected static function logTrainingActivity($action, $description, $departmentId, $oldValues = null, $newValues = null)
    {
        return static::logActivity($action, 'training', $description, $departmentId, $oldValues, $newValues);
    }

    protected static function logUserActivity($action, $description, $departmentId, $oldValues = null, $newValues = null)
    {
        return static::logActivity($action, 'user', $description, $departmentId, $oldValues, $newValues);
    }

    protected static function logEnrollmentActivity($action, $description, $departmentId, $oldValues = null, $newValues = null)
    {
        return static::logActivity($action, 'enrollment', $description, $departmentId, $oldValues, $newValues);
    }
}

