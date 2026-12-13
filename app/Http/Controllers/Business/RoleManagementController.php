<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Business\BusinessRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    /**
     * Menampilkan role sistem dan Custom Role bisnis.
     */
    public function index(
        Request $request,
        Business $business
    ): View {
        $roles = Role::query()
            ->withCount(['permissions', 'memberships'])
            ->with(['permissions'])
            ->where(function ($query) use ($business) {
                $query->where(function ($system) {
                    $system->whereNull('business_id')
                        ->where('is_system', true);
                })->orWhere('business_id', $business->id);
            })
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('business.roles.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $request->user()
                ->businessMemberships()
                ->with(['business', 'role'])
                ->where('status', 'active')
                ->whereHas('business')
                ->get(),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'roles' => $roles,
        ]);
    }

    /**
     * Form membuat Custom Role.
     */
    public function create(
        Request $request,
        Business $business
    ): View {
        return view('business.roles.form', [
            'activeBusiness' => $business,
            'businessMemberships' => $request->user()
                ->businessMemberships()
                ->with(['business', 'role'])
                ->where('status', 'active')
                ->whereHas('business')
                ->get(),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'role' => null,
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Menyimpan Custom Role.
     */
    public function store(
        Request $request,
        Business $business,
        BusinessRoleService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'permission_ids' => [
                'nullable',
                'array',
            ],
            'permission_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id'),
            ],
        ]);

        $service->create($business, $validated);

        return redirect()
            ->route('business.roles.index', $business->slug)
            ->with('success', 'Custom Role berhasil dibuat.');
    }

    /**
     * Form mengedit Custom Role.
     */
    public function edit(
        Request $request,
        Business $business,
        Role $role
    ): View {
        $role = $this->findCustomRole($business, $role);

        $role->load('permissions');

        return view('business.roles.form', [
            'activeBusiness' => $business,
            'businessMemberships' => $request->user()
                ->businessMemberships()
                ->with(['business', 'role'])
                ->where('status', 'active')
                ->whereHas('business')
                ->get(),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'role' => $role,
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Memperbarui Custom Role.
     */
    public function update(
        Request $request,
        Business $business,
        Role $role,
        BusinessRoleService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'permission_ids' => [
                'nullable',
                'array',
            ],
            'permission_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id'),
            ],
        ]);

        $service->update($business, $role, $validated);

        return redirect()
            ->route('business.roles.index', $business->slug)
            ->with('success', 'Custom Role berhasil diperbarui.');
    }

    /**
     * Menghapus Custom Role.
     */
    public function destroy(
        Business $business,
        Role $role,
        BusinessRoleService $service
    ): RedirectResponse {
        $service->delete($business, $role);

        return redirect()
            ->route('business.roles.index', $business->slug)
            ->with('success', 'Custom Role berhasil dihapus.');
    }

    /**
     * Mengambil Custom Role milik bisnis.
     */
    private function findCustomRole(
        Business $business,
        Role $role
    ): Role {
        return Role::query()
            ->whereKey($role->id)
            ->where('business_id', $business->id)
            ->where('is_system', false)
            ->firstOrFail();
    }

    /**
     * Mengelompokkan permission berdasarkan modul.
     */
    private function permissionGroups()
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($permission) => $permission->module ?: 'Lainnya');
    }
}