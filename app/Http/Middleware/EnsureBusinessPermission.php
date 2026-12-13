<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $membership = $request->attributes->get('currentMembership');

        if (!$membership || !$membership->role) {
            abort(403, 'Keanggotaan bisnis tidak ditemukan.');
        }

        $hasPermission = $membership->role
            ->permissions
            ->contains('slug', $permission);

        if (!$hasPermission) {
            abort(403, 'Kamu tidak memiliki izin untuk melakukan tindakan ini.');
        }

        return $next($request);
    }
}
