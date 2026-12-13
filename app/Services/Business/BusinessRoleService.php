<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Audit\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusinessRoleService
{
    /**
     * Membuat Custom Role untuk bisnis.
     */
    public function create(Business $business, array $data): Role
    {
        return DB::transaction(function () use ($business, $data) {
            $lockedBusiness = $this->lockBusiness($business);

            $name = trim($data['name']);
            $slug = $this->generateUniqueSlug($lockedBusiness, $name);

            $role = Role::create([
                'business_id' => $lockedBusiness->id,
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);

            $role->permissions()->sync(
                $this->validatedPermissionIds($data['permission_ids'] ?? [])
            );

            app(ActivityLogger::class)->log(
                action: 'role.created',
                description: 'Membuat role baru: ' . $role->name,
                business: $lockedBusiness,
                subject: $role,
                properties: [
                    'role_name' => $role->name,
                    'permission_count' => $role->permissions()->count(),
                ],
            );

            return $role->load('permissions');
        });
    }

    /**
     * Memperbarui Custom Role.
     */
    public function update(
        Business $business,
        Role $role,
        array $data
    ): Role {
        return DB::transaction(function () use ($business, $role, $data) {
            $lockedBusiness = $this->lockBusiness($business);
            $lockedRole = $this->lockCustomRole($lockedBusiness, $role);

            $oldName = $lockedRole->name;

            $name = trim($data['name']);

            $lockedRole->update([
                'name' => $name,
                'slug' => $this->generateUniqueSlug(
                    $lockedBusiness,
                    $name,
                    $lockedRole->id
                ),
                'description' => $data['description'] ?? null,
            ]);

            $lockedRole->permissions()->sync(
                $this->validatedPermissionIds($data['permission_ids'] ?? [])
            );

            app(ActivityLogger::class)->log(
                action: 'role.updated',
                description: 'Memperbarui role: ' . $lockedRole->name,
                business: $lockedBusiness,
                subject: $lockedRole,
                properties: [
                    'old_name' => $oldName,
                    'new_name' => $lockedRole->name,
                    'permission_count' => $lockedRole->permissions()->count(),
                ],
            );

            return $lockedRole->load('permissions');
        });
    }

    /**
     * Menghapus Custom Role yang tidak sedang digunakan.
     */
    public function delete(Business $business, Role $role): void
    {
        DB::transaction(function () use ($business, $role) {
            $lockedBusiness = $this->lockBusiness($business);
            $lockedRole = $this->lockCustomRole($lockedBusiness, $role);

            if ($lockedRole->memberships()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Role tidak dapat dihapus karena masih digunakan anggota bisnis.',
                ]);
            }

            if ($lockedRole->invitations()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Role tidak dapat dihapus karena masih digunakan dalam undangan yang belum diproses.',
                ]);
            }

            $roleName = $lockedRole->name;

            app(ActivityLogger::class)->log(
                action: 'role.deleted',
                description: 'Menghapus role: ' . $roleName,
                business: $lockedBusiness,
                subject: $lockedRole,
                properties: [
                    'role_name' => $roleName,
                ],
            );

            $lockedRole->delete();
        });
    }

    /**
     * Mengunci data bisnis.
     */
    private function lockBusiness(Business $business): Business
    {
        return Business::query()
            ->whereKey($business->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Memastikan role adalah Custom Role milik bisnis tersebut.
     */
    private function lockCustomRole(
        Business $business,
        Role $role
    ): Role {
        return Role::query()
            ->whereKey($role->id)
            ->where('business_id', $business->id)
            ->where('is_system', false)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Membuat slug unik dalam satu bisnis.
     */
    private function generateUniqueSlug(
        Business $business,
        string $name,
        ?int $ignoreRoleId = null
    ): string {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama role harus memiliki karakter yang valid.',
            ]);
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Role::query()
                ->where('business_id', $business->id)
                ->where('slug', $slug)
                ->when(
                    $ignoreRoleId,
                    fn ($query) => $query->where('id', '!=', $ignoreRoleId)
                )
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Memastikan semua permission benar-benar tersedia.
     */
    private function validatedPermissionIds(array $permissionIds): array
    {
        $permissionIds = collect($permissionIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $existingCount = Permission::query()
            ->whereIn('id', $permissionIds)
            ->count();

        if ($existingCount !== $permissionIds->count()) {
            throw ValidationException::withMessages([
                'permission_ids' => 'Terdapat permission yang tidak valid.',
            ]);
        }

        return $permissionIds->all();
    }
}
