<?php

namespace App\Services\Business;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessService
{
    /**
     * Membuat bisnis baru dan otomatis menjadikan
     * pembuatnya sebagai Owner.
     */
    public function create(User $user, array $data): Business
    {
        return DB::transaction(function () use ($user, $data) {

            // Cari system role Owner.
            $ownerRole = Role::query()
                ->whereNull('business_id')
                ->where('slug', 'owner')
                ->where('is_system', true)
                ->firstOrFail();

            // Buat slug unik.
            $baseSlug = Str::slug($data['name']);

            if ($baseSlug === '') {
                $baseSlug = 'business';
            }

            $slug = $baseSlug;
            $counter = 2;

            while (
                Business::withTrashed()
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            // Buat data bisnis.
            $business = Business::create([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'logo_path' => $data['logo_path'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => 'active',
                'is_marketplace_published' => false,
                'timezone' => $data['timezone'] ?? 'Asia/Jakarta',
                'settings' => $data['settings'] ?? null,
                'created_by' => $user->id,
            ]);

            // Otomatis daftarkan pembuat sebagai Owner.
            BusinessUser::create([
                'business_id' => $business->id,
                'user_id' => $user->id,
                'role_id' => $ownerRole->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            // Catat aktivitas pembuatan bisnis.
            app(ActivityLogger::class)->log(
                action: 'business.created',
                description: 'Membuat bisnis baru: ' . $business->name,
                business: $business,
                subject: $business,
                properties: [
                    'business_name' => $business->name,
                    'business_slug' => $business->slug,
                ],
                user: $user,
            );

            return $business;
        });
    }
}
