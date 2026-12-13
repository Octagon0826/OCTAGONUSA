<?php

namespace App\Services\Notifications;

use App\Models\Business;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class NotificationService
{
    private const CATEGORIES = [
        'invitation',
        'employee',
        'role',
        'business',
        'system',
    ];

    /**
     * Mengirim notifikasi database kepada pengguna.
     */
    public function send(
        User $recipient,
        string $category,
        string $title,
        string $message,
        ?Business $business = null,
        ?string $url = null,
        array $extra = [],
    ): DatabaseNotification {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException(
                "Kategori notifikasi tidak valid: {$category}"
            );
        }

        $data = array_merge($extra, [
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'business_id' => $business?->id,
            'url' => $url,
        ]);

        return $recipient->notifications()->create([
    'id' => (string) Str::uuid(),

    'notifiable_type' => $recipient->getMorphClass(),
    'notifiable_id' => $recipient->getKey(),

    'type' => 'system',
    'data' => $data,
    'business_id' => $business?->id,
    'category' => $category,
    'read_at' => null,
]);

    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(
        User $user,
        string $notificationId,
    ): bool {
        $notification = $user->notifications()
            ->whereKey($notificationId)
            ->first();

        if (! $notification) {
            return false;
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return true;
    }

    /**
     * Menandai seluruh notifikasi sebagai sudah dibaca.
     */
    public function markAllAsRead(User $user): int
    {
        return $user->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);
    }
}
