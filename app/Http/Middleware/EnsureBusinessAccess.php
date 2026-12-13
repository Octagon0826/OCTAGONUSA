<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessAccess
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user) {
            abort(401);
        }

        // Ambil bisnis dari route.
        $routeBusiness = $request->route('business');

        if ($routeBusiness instanceof Business) {
            $business = $routeBusiness;
        } elseif (is_string($routeBusiness)) {
            $business = Business::where('slug', $routeBusiness)
                ->firstOrFail();
        } else {
            abort(404);
        }

        // Cari keanggotaan aktif user di bisnis tersebut.
        $membership = $user->businessMemberships()
            ->where('business_id', $business->id)
            ->where('status', 'active')
            ->with('role.permissions')
            ->first();

        if (!$membership || !$membership->role) {
            abort(403, 'Kamu bukan anggota aktif bisnis ini.');
        }

        // Pastikan role memang berlaku untuk bisnis ini.
        $role = $membership->role;

        $validSystemRole = $role->is_system
            && $role->business_id === null;

        $validCustomRole = !$role->is_system
            && $role->business_id === $business->id;

        if (!$validSystemRole && !$validCustomRole) {
            abort(403, 'Role tidak valid untuk bisnis ini.');
        }

        // Simpan konteks bisnis dan keanggotaan.
        $request->attributes->set('currentBusiness', $business);
        $request->attributes->set('currentMembership', $membership);

        return $next($request);
    }
}
