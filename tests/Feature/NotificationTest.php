<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createNotification(
        User $user,
        string $category,
        string $title,
        ?string $url = null
    ) {
        app(NotificationService::class)->send(
    $user,
    $category,
    $title,
    'Pesan pengujian: ' . $title,
    null,
    $url,
    []
);

        return $user->notifications()->latest()->firstOrFail();
    }

    public function test_user_can_view_own_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createNotification(
            $user,
            'system',
            'Notifikasi Milik Sendiri'
        );

        $this->createNotification(
            $otherUser,
            'system',
            'Notifikasi Pengguna Lain'
        );

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifikasi Milik Sendiri')
            ->assertDontSee('Notifikasi Pengguna Lain');
    }

    public function test_guest_cannot_view_notifications(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_notifications_can_be_filtered_by_category(): void
    {
        $user = User::factory()->create();

        $this->createNotification(
            $user,
            'system',
            'Notifikasi Sistem'
        );

        $this->createNotification(
            $user,
            'employee',
            'Notifikasi Karyawan'
        );

        $this->actingAs($user)
            ->get(route('notifications.index', [
                'category' => 'system',
            ]))
            ->assertOk()
            ->assertSee('Notifikasi Sistem')
            ->assertDontSee('Notifikasi Karyawan');
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();

        $notification = $this->createNotification(
            $user,
            'system',
            'Notifikasi Dibaca',
            '/notifications'
        );

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull(
            $user->notifications()
                ->whereKey($notification->id)
                ->firstOrFail()
                ->read_at
        );
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $notification = $this->createNotification(
            $otherUser,
            'system',
            'Notifikasi Pribadi'
        );

        $this->actingAs($owner)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull(
            $otherUser->notifications()
                ->whereKey($notification->id)
                ->firstOrFail()
                ->read_at
        );
    }

    public function test_user_can_mark_all_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $first = $this->createNotification(
            $user,
            'system',
            'Notifikasi Pertama'
        );

        $second = $this->createNotification(
            $user,
            'employee',
            'Notifikasi Kedua'
        );

        $other = $this->createNotification(
            $otherUser,
            'system',
            'Notifikasi Pengguna Lain'
        );

        $this->actingAs($user)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull(
            $user->notifications()->whereKey($first->id)->firstOrFail()->read_at
        );

        $this->assertNotNull(
            $user->notifications()->whereKey($second->id)->firstOrFail()->read_at
        );

        $this->assertNull(
            $otherUser->notifications()->whereKey($other->id)->firstOrFail()->read_at
        );
    }
}