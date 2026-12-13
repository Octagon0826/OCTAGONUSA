<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => [
                'nullable',
                'string',
                'in:invitation,employee,role,business,system',
            ],
            'status' => [
                'nullable',
                'string',
                'in:all,unread,read',
            ],
        ]);

        $filters = array_merge([
            'category' => '',
            'status' => 'all',
        ], $filters);

        $query = $request->user()
            ->notifications()
            ->latest();

        if ($filters['category'] !== '') {
            $query->where('category', $filters['category']);
        }

        if ($filters['status'] === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filters['status'] === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->paginate(15)->withQueryString();

        $unreadCount = $request->user()
            ->notifications()
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', compact(
            'notifications',
            'unreadCount',
            'filters'
        ));
    }

    public function markAsRead(
        Request $request,
        string $notification
    ): RedirectResponse {
        $item = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $item->markAsRead();

        $url = $item->data['url'] ?? null;

        if ($this->isSafeInternalUrl($url)) {
            return redirect()->to($url);
        }

        return back()->with(
            'success',
            'Notifikasi ditandai sudah dibaca.'
        );
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->notifications()
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return back()->with(
            'success',
            'Semua notifikasi sudah dibaca.'
        );
    }

    private function isSafeInternalUrl(mixed $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }

        if (
            ! str_starts_with($url, '/') ||
            str_starts_with($url, '//') ||
            str_contains($url, '\\') ||
            preg_match('/[\r\n]/', $url)
        ) {
            return false;
        }

        $parsed = parse_url($url);

        return $parsed !== false
            && ! isset($parsed['scheme'])
            && ! isset($parsed['host']);
    }
}
