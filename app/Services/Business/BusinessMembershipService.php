<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessMembershipService
{
    /**
     * Menonaktifkan keanggotaan.
     * Owner aktif terakhir tidak boleh dinonaktifkan.
     */
    public function deactivate(Business $business, User $user): void
    {
        DB::transaction(function () use ($business, $user) {
            $lockedBusiness = $this->lockBusiness($business);

            $membership = $this->lockMembership(
                $lockedBusiness,
                $user
            );

            if ($membership->status !== 'active') {
                throw ValidationException::withMessages([
                    'membership' => 'Keanggotaan ini tidak sedang aktif.',
                ]);
            }

            if ($this->isOwner($membership)) {
                $this->ensureAnotherActiveOwnerExists($lockedBusiness);
            }

            $membership->update([
                'status' => 'inactive',
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.deactivated',
                description: 'Menonaktifkan anggota: ' . $user->name,
                business: $lockedBusiness,
                subject: $membership,
                properties: [
                    'employee_name' => $user->name,
                    'employee_email' => $user->email,
                ],
            );

            DB::afterCommit(function () use ($user, $lockedBusiness) {
                app(NotificationService::class)->send(
                    recipient: $user,
                    category: 'employee',
                    title: 'Keanggotaan dinonaktifkan',
                    message: 'Keanggotaanmu di ' . $lockedBusiness->name . ' telah dinonaktifkan.',
                    business: $lockedBusiness,
                );
            });
        });
    }

    /**
     * Mengubah role anggota.
     * Owner aktif terakhir tidak boleh diturunkan.
     */
    public function changeRole(
        Business $business,
        User $user,
        Role $newRole
    ): void {
        DB::transaction(function () use ($business, $user, $newRole) {
            $lockedBusiness = $this->lockBusiness($business);

            $membership = $this->lockMembership(
                $lockedBusiness,
                $user
            );

            $this->validateRoleForBusiness($lockedBusiness, $newRole);

            if ($this->isOwnerRole($newRole)) {
                if ($this->isOwner($membership)) {
                    return;
                }

                throw ValidationException::withMessages([
                    'role' => 'Pengangkatan Owner harus melalui proses transfer kepemilikan.',
                ]);
            }

            if (
                $membership->status === 'active'
                && $this->isOwner($membership)
                && !$this->isOwnerRole($newRole)
            ) {
                $this->ensureAnotherActiveOwnerExists($lockedBusiness);
            }

            $oldRole = Role::query()->findOrFail($membership->role_id);

            if ($oldRole->id === $newRole->id) {
                return;
            }

            $membership->update([
                'role_id' => $newRole->id,
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.role.updated',
                description: 'Mengubah role ' . $user->name . ' dari ' . $oldRole->name . ' menjadi ' . $newRole->name,
                business: $lockedBusiness,
                subject: $membership,
                properties: [
                    'employee_name' => $user->name,
                    'old_role' => $oldRole->name,
                    'new_role' => $newRole->name,
                ],
            );

            DB::afterCommit(function () use (
                $user,
                $lockedBusiness,
                $oldRole,
                $newRole
            ) {
                app(NotificationService::class)->send(
                    recipient: $user,
                    category: 'employee',
                    title: 'Role keanggotaan diperbarui',
                    message: 'Role-mu di ' . $lockedBusiness->name . ' telah diubah dari ' . $oldRole->name . ' menjadi ' . $newRole->name . '.',
                    business: $lockedBusiness,
                );
            });
        });
    }

    /**
     * Memindahkan kepemilikan kepada anggota aktif lain.
     * Owner lama otomatis menjadi Admin.
     */
    public function transferOwnership(
        Business $business,
        User $currentOwner,
        User $newOwner
    ): void {
        if ($currentOwner->is($newOwner)) {
            throw ValidationException::withMessages([
                'new_owner' => 'Penerima kepemilikan harus pengguna lain.',
            ]);
        }

        DB::transaction(function () use (
            $business,
            $currentOwner,
            $newOwner
        ) {
            $lockedBusiness = $this->lockBusiness($business);

            $currentMembership = $this->lockMembership(
                $lockedBusiness,
                $currentOwner
            );

            $newMembership = $this->lockMembership(
                $lockedBusiness,
                $newOwner
            );

            if (
                $currentMembership->status !== 'active'
                || !$this->isOwner($currentMembership)
            ) {
                throw ValidationException::withMessages([
                    'current_owner' => 'Pengguna saat ini bukan Owner aktif.',
                ]);
            }

            if ($newMembership->status !== 'active') {
                throw ValidationException::withMessages([
                    'new_owner' => 'Penerima harus merupakan anggota aktif bisnis.',
                ]);
            }

            $ownerRole = $this->systemRole('owner');
            $adminRole = $this->systemRole('admin');

            $newMembership->update([
                'role_id' => $ownerRole->id,
            ]);

            $currentMembership->update([
                'role_id' => $adminRole->id,
            ]);

            app(ActivityLogger::class)->log(
                action: 'business.ownership.transferred',
                description: 'Memindahkan kepemilikan bisnis dari ' . $currentOwner->name . ' kepada ' . $newOwner->name,
                business: $lockedBusiness,
                subject: $lockedBusiness,
                properties: [
                    'previous_owner_name' => $currentOwner->name,
                    'previous_owner_email' => $currentOwner->email,
                    'new_owner_name' => $newOwner->name,
                    'new_owner_email' => $newOwner->email,
                ],
            );

            DB::afterCommit(function () use (
                $currentOwner,
                $newOwner,
                $lockedBusiness
            ) {
                $notifications = app(NotificationService::class);

                $notifications->send(
                    recipient: $newOwner,
                    category: 'business',
                    title: 'Kamu menjadi Owner',
                    message: 'Kamu sekarang menjadi Owner bisnis ' . $lockedBusiness->name . '.',
                    business: $lockedBusiness,
                );

                $notifications->send(
                    recipient: $currentOwner,
                    category: 'business',
                    title: 'Kepemilikan bisnis dipindahkan',
                    message: 'Kepemilikan bisnis ' . $lockedBusiness->name . ' telah dipindahkan. Role-mu sekarang adalah Admin.',
                    business: $lockedBusiness,
                );
            });
        });
    }

    /**
     * Mengunci baris bisnis untuk menyerialisasi
     * perubahan keanggotaan dalam bisnis yang sama.
     */
    private function lockBusiness(Business $business): Business
    {
        return Business::query()
            ->whereKey($business->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockMembership(
        Business $business,
        User $user
    ): BusinessUser {
        return BusinessUser::query()
            ->where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function systemRole(string $slug): Role
    {
        return Role::query()
            ->whereNull('business_id')
            ->where('slug', $slug)
            ->where('is_system', true)
            ->firstOrFail();
    }

    private function isOwner(BusinessUser $membership): bool
    {
        return $membership->role_id === $this->systemRole('owner')->id;
    }

    private function isOwnerRole(Role $role): bool
    {
        return $role->business_id === null
            && $role->is_system
            && $role->slug === 'owner';
    }

    private function ensureAnotherActiveOwnerExists(
        Business $business
    ): void {
        $ownerRole = $this->systemRole('owner');

        $activeOwners = BusinessUser::query()
            ->where('business_id', $business->id)
            ->where('role_id', $ownerRole->id)
            ->where('status', 'active')
            ->count();

        if ($activeOwners <= 1) {
            throw ValidationException::withMessages([
                'owner' => 'Bisnis harus memiliki minimal satu Owner aktif. Transfer kepemilikan terlebih dahulu.',
            ]);
        }
    }

    private function validateRoleForBusiness(
        Business $business,
        Role $role
    ): void {
        $validRole = $role->is_system
            ? $role->business_id === null
            : $role->business_id === $business->id;

        if (!$validRole) {
            throw ValidationException::withMessages([
                'role' => 'Role tersebut tidak tersedia untuk bisnis ini.',
            ]);
        }
    }
}
