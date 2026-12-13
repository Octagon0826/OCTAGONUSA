<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);
    }

    public function test_owner_can_view_business_profile(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Octagon',
        ]);

        $this->actingAs($user)
            ->get(route('business.profile.edit', $business->slug))
            ->assertOk()
            ->assertSee('Profil Bisnis')
            ->assertSee('Toko Octagon');
    }

    public function test_owner_can_update_business_profile(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Lama',
        ]);

        $this->actingAs($user)
            ->put(route('business.profile.update', $business->slug), [
                'name' => 'Toko Baru',
                'description' => 'Deskripsi toko',
                'email' => 'toko@example.com',
                'phone' => '08123456789',
                'website' => 'https://example.com',
                'address' => 'Jalan Merdeka',
                'city' => 'Jombang',
                'province' => 'Jawa Timur',
                'postal_code' => '61411',
                'country' => 'Indonesia',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(
                route('business.profile.edit', $business->slug)
            );

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Toko Baru',
            'city' => 'Jombang',
            'province' => 'Jawa Timur',
        ]);
    }

    public function test_owner_can_upload_business_logo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Logo',
        ]);

        $this->actingAs($user)
            ->put(route('business.profile.update', $business->slug), [
                'name' => 'Toko Logo',
                'country' => 'Indonesia',
                'timezone' => 'Asia/Jakarta',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect();

        $business->refresh();

        $this->assertNotNull($business->logo_path);

        Storage::disk('public')->assertExists(
            $business->logo_path
        );
    }

    public function test_user_cannot_edit_another_business_profile(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $business = app(BusinessService::class)->create($owner, [
            'name' => 'Bisnis Orang Lain',
        ]);

        $this->actingAs($outsider)
            ->get(route('business.profile.edit', $business->slug))
            ->assertForbidden();
    }
}
