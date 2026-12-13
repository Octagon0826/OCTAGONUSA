<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusinessInvitationService
{
    /**
     * Membuat undangan anggota bisnis.
     * Token asli hanya dikembalikan sekali.
     */
    public function invite(
        Business $business,
        User $inviter,
        string $email,
        Role $role
    ): array {
        return DB::transaction(function () use (
            $business,
            $inviter,
            $email,
            $role
        ) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $membership = BusinessUser::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('user_id', $inviter->id)
                ->where('status', 'active')
                ->first();

            if (!$membership) {
                throw ValidationException::withMessages([
                    'invitation' => 'Kamu bukan anggota aktif bisnis ini.',
                ]);
            }

            $this->validateInvitableRole($lockedBusiness, $role);

            $email = Str::lower(trim($email));

            if (Str::lower($inviter->email) === $email) {
                throw ValidationException::withMessages([
                    'email' => 'Kamu tidak perlu mengundang akunmu sendiri.',
                ]);
            }

            $existingMembership = BusinessUser::query()
                ->where('business_id', $lockedBusiness->id)
                ->whereHas('user', function ($query) use ($email) {
                    $query->whereRaw('LOWER(email) = ?', [$email]);
                })
                ->where('status', 'active')
                ->exists();

            if ($existingMembership) {
                throw ValidationException::withMessages([
                    'email' => 'Pengguna tersebut sudah menjadi anggota aktif bisnis ini.',
                ]);
            }

            $pendingInvitation = BusinessInvitation::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('invited_email', $email)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pendingInvitation) {
                if ($pendingInvitation->expires_at->isFuture()) {
                    throw ValidationException::withMessages([
                        'email' => 'Masih ada undangan aktif untuk alamat email tersebut.',
                    ]);
                }

                $pendingInvitation->update([
                    'status' => 'expired',
                ]);
            }

            $plainToken = Str::random(64);

            $invitation = BusinessInvitation::create([
                'business_id' => $lockedBusiness->id,
                'role_id' => $role->id,
                'invited_by' => $inviter->id,
                'invited_email' => $email,
                'token_hash' => hash('sha256', $plainToken),
                'status' => 'pending',
                'expires_at' => now()->addDays(7),
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.invited',
                description: 'Mengundang ' . $email . ' untuk bergabung ke bisnis.',
                business: $lockedBusiness,
                subject: $invitation,
                properties: [
                    'invited_email' => $email,
                    'role_name' => $role->name,
                ],
                user: $inviter,
            );

            DB::afterCommit(function () use (
                $email,
                $lockedBusiness,
                $inviter,
                $role
            ) {
                $recipient = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if (!$recipient) {
                    return;
                }

                app(NotificationService::class)->send(
                    recipient: $recipient,
                    category: 'invitation',
                    title: 'Undangan bergabung ke bisnis',
                    message: $inviter->name . ' mengundangmu bergabung ke ' . $lockedBusiness->name . ' sebagai ' . $role->name . '.',
                    business: $lockedBusiness,
                );
            });

            return [
                'invitation' => $invitation,
                'token' => $plainToken,
            ];
        });
    }

    /**
     * Mengirim ulang undangan yang masih pending.
     * Token lama diganti dengan token baru.
     */
    public function resend(
        Business $business,
        User $inviter,
        BusinessInvitation $invitation
    ): array {
        return DB::transaction(function () use (
            $business,
            $inviter,
            $invitation
        ) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $membership = BusinessUser::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('user_id', $inviter->id)
                ->where('status', 'active')
                ->first();

            if (!$membership) {
                throw ValidationException::withMessages([
                    'invitation' => 'Kamu bukan anggota aktif bisnis ini.',
                ]);
            }

            $lockedInvitation = BusinessInvitation::query()
                ->whereKey($invitation->id)
                ->where('business_id', $lockedBusiness->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'invitation' => 'Hanya undangan yang masih menunggu yang dapat dikirim ulang.',
                ]);
            }

            if ($lockedInvitation->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'invitation' => 'Undangan sudah kedaluwarsa dan tidak dapat dikirim ulang.',
                ]);
            }

            $this->validateInvitableRole(
                $lockedBusiness,
                $lockedInvitation->role
            );

            $plainToken = Str::random(64);

            $lockedInvitation->update([
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addDays(7),
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.invitation.resent',
                description: 'Mengirim ulang undangan kepada ' . $lockedInvitation->invited_email . '.',
                business: $lockedBusiness,
                subject: $lockedInvitation,
                properties: [
                    'invited_email' => $lockedInvitation->invited_email,
                    'role_name' => $lockedInvitation->role->name,
                ],
                user: $inviter,
            );

            $email = $lockedInvitation->invited_email;
            $roleName = $lockedInvitation->role->name;

            DB::afterCommit(function () use (
                $email,
                $lockedBusiness,
                $inviter,
                $roleName
            ) {
                $recipient = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if (!$recipient) {
                    return;
                }

                app(NotificationService::class)->send(
                    recipient: $recipient,
                    category: 'invitation',
                    title: 'Undangan bisnis dikirim ulang',
                    message: $inviter->name . ' mengirim ulang undangan untuk bergabung ke ' . $lockedBusiness->name . ' sebagai ' . $roleName . '.',
                    business: $lockedBusiness,
                );
            });

            return [
                'invitation' => $lockedInvitation->fresh(),
                'token' => $plainToken,
            ];
        });
    }

    /**
     * Menerima undangan berdasarkan token dan akun yang sedang login.
     */
    public function accept(
        string $plainToken,
        User $user
    ): BusinessUser {
        $tokenHash = hash('sha256', $plainToken);

        $existingInvitation = BusinessInvitation::query()
            ->where('token_hash', $tokenHash)
            ->first();

        if (!$existingInvitation) {
            throw ValidationException::withMessages([
                'invitation' => 'Undangan tidak ditemukan atau tidak valid.',
            ]);
        }

        $result = DB::transaction(function () use (
            $existingInvitation,
            $tokenHash,
            $user
        ) {
            $business = Business::query()
                ->whereKey($existingInvitation->business_id)
                ->lockForUpdate()
                ->firstOrFail();

            $invitation = BusinessInvitation::query()
                ->whereKey($existingInvitation->id)
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invitation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'invitation' => 'Undangan ini sudah tidak dapat digunakan.',
                ]);
            }

            if ($invitation->expires_at->isPast()) {
                $invitation->update([
                    'status' => 'expired',
                ]);

                return ['expired' => true];
            }

            if (
                Str::lower($user->email)
                !== Str::lower($invitation->invited_email)
            ) {
                throw ValidationException::withMessages([
                    'invitation' => 'Undangan ini ditujukan untuk alamat email lain.',
                ]);
            }

            $this->validateInvitableRole(
                $business,
                $invitation->role
            );

            $membership = BusinessUser::query()
                ->where('business_id', $business->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($membership && $membership->status === 'active') {
                throw ValidationException::withMessages([
                    'invitation' => 'Kamu sudah menjadi anggota aktif bisnis ini.',
                ]);
            }

            if ($membership) {
                $membership->update([
                    'role_id' => $invitation->role_id,
                    'invited_by' => $invitation->invited_by,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            } else {
                $membership = BusinessUser::create([
                    'business_id' => $business->id,
                    'user_id' => $user->id,
                    'role_id' => $invitation->role_id,
                    'invited_by' => $invitation->invited_by,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }

            $invitation->update([
                'status' => 'accepted',
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.joined',
                description: $user->name . ' bergabung ke bisnis melalui undangan.',
                business: $business,
                subject: $membership,
                properties: [
                    'employee_name' => $user->name,
                    'employee_email' => $user->email,
                    'role_name' => $invitation->role->name,
                ],
                user: $user,
            );

            $inviter = User::query()->find($invitation->invited_by);
            $businessName = $business->name;
            $roleName = $invitation->role->name;

            if ($inviter) {
                DB::afterCommit(function () use (
                    $inviter,
                    $user,
                    $business,
                    $businessName,
                    $roleName
                ) {
                    app(NotificationService::class)->send(
                        recipient: $inviter,
                        category: 'invitation',
                        title: 'Undangan diterima',
                        message: $user->name . ' telah menerima undangan dan bergabung ke ' . $businessName . ' sebagai ' . $roleName . '.',
                        business: $business,
                    );
                });
            }

            return ['membership' => $membership];
        });

        if (isset($result['expired'])) {
            throw ValidationException::withMessages([
                'invitation' => 'Undangan ini sudah kedaluwarsa.',
            ]);
        }

        return $result['membership'];
    }

    /**
     * Membatalkan undangan yang masih pending.
     */
    public function revoke(
        Business $business,
        BusinessInvitation $invitation
    ): void {
        DB::transaction(function () use ($business, $invitation) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedInvitation = BusinessInvitation::query()
                ->whereKey($invitation->id)
                ->where('business_id', $lockedBusiness->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvitation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'invitation' => 'Hanya undangan pending yang dapat dibatalkan.',
                ]);
            }

            $lockedInvitation->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);

            app(ActivityLogger::class)->log(
                action: 'employee.invitation.revoked',
                description: 'Membatalkan undangan untuk ' . $lockedInvitation->invited_email . '.',
                business: $lockedBusiness,
                subject: $lockedInvitation,
                properties: [
                    'invited_email' => $lockedInvitation->invited_email,
                ],
            );

            $email = $lockedInvitation->invited_email;

            DB::afterCommit(function () use ($email, $lockedBusiness) {
                $recipient = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if (!$recipient) {
                    return;
                }

                app(NotificationService::class)->send(
                    recipient: $recipient,
                    category: 'invitation',
                    title: 'Undangan dibatalkan',
                    message: 'Undangan untuk bergabung ke ' . $lockedBusiness->name . ' telah dibatalkan.',
                    business: $lockedBusiness,
                );
            });
        });
    }

    /**
     * Owner tidak boleh diberikan melalui undangan.
     */
    private function validateInvitableRole(
        Business $business,
        Role $role
    ): void {
        $isValidRole = $role->is_system
            ? $role->business_id === null
                && $role->slug !== 'owner'
            : $role->business_id === $business->id;

        if (!$isValidRole) {
            throw ValidationException::withMessages([
                'role' => 'Role tersebut tidak dapat digunakan untuk undangan ini.',
            ]);
        }
    }
}
