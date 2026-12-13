<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * Mencatat aktivitas pengguna pada bisnis.
     */
    public function log(
        string $action,
        string $description,
        ?Business $business = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
    ): ActivityLog {
        $actor = $user ?? Auth::user();

        $request = app()->bound('request')
            ? request()
            : null;

        return ActivityLog::create([
            'business_id' => $business?->id,
            'user_id' => $actor?->id,

            'action' => $action,
            'description' => $description,

            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),

            'properties' => $properties,

            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
