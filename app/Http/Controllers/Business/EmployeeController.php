<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(
        Request $request,
        Business $business
    ): View {
        $members = BusinessUser::query()
            ->where('business_id', $business->id)
            ->with(['user', 'role', 'invitedBy'])
            ->latest()
            ->paginate(15, ['*'], 'members_page');

        $invitations = $business->invitations()
            ->with(['role', 'invitedBy'])
            ->latest()
            ->paginate(10, ['*'], 'invitations_page');

        $roles = Role::query()
            ->where(function ($query) use ($business) {
                $query->where(function ($system) {
                    $system->whereNull('business_id')
                        ->where('is_system', true)
                        ->where('slug', '!=', 'owner');
                })->orWhere('business_id', $business->id);
            })
            ->orderBy('name')
            ->get();

        return view('business.employees.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $request->user()
                ->businessMemberships()
                ->with(['business', 'role'])
                ->where('status', 'active')
                ->whereHas('business')
                ->get(),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'members' => $members,
            'invitations' => $invitations,
            'roles' => $roles,
        ]);
    }

    public function updateRole(
        Request $request,
        Business $business,
        User $user,
        BusinessMembershipService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        $service->changeRole($business, $user, $role);

        return back()->with(
            'success',
            'Role anggota berhasil diperbarui.'
        );
    }

    public function deactivate(
        Request $request,
        Business $business,
        User $user,
        BusinessMembershipService $service
    ): RedirectResponse {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'membership' => 'Kamu tidak dapat menonaktifkan keanggotaanmu sendiri melalui menu ini.',
            ]);
        }

        $service->deactivate($business, $user);

        return back()->with(
            'success',
            'Anggota berhasil dinonaktifkan.'
        );
    }
}
