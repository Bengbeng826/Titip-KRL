<?php
namespace App\Helpers;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger {
    public static function log($activity, $description) {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'activity' => $activity,
            'description' => $description,
            'ip_address' => request()->ip()
        ]);
    }
}