<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Services\Business\BusinessInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController extends Controller
{
    /**
     * Membuat undangan baru.
     * Tautan dibagikan secara manual oleh pemilik bisnis.
     */
    public function store(
        Request $request,
        Business $business,
        BusinessInvitationService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        $result = $service->invite(
            $business,
            $request->user(),
            $validated['email'],
            $role
        );

        $url = route('invitations.show', [
            'token' => $result['token'],
        ]);

        return back()
            ->with(
                'success',
                'Undangan berhasil dibuat. Salin tautan dan bagikan kepada calon karyawan.'
            )
            ->with('invitation_url', $url);
    }

    /**
     * Membuat ulang token undangan.
     * Tautan lama otomatis tidak berlaku.
     */
    public function resend(
        Request $request,
        Business $business,
        BusinessInvitation $invitation,
        BusinessInvitationService $service
    ): RedirectResponse {
        $result = $service->resend(
            $business,
            $request->user(),
            $invitation
        );

        $url = route('invitations.show', [
            'token' => $result['token'],
        ]);

        return back()
            ->with(
                'success',
                'Tautan undangan berhasil diperbarui. Bagikan tautan terbaru kepada calon karyawan.'
            )
            ->with('invitation_url', $url);
    }

    /**
     * Menampilkan detail undangan.
     */
    public function show(
        Request $request,
        string $token
    ): View {
        $invitation = BusinessInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->with(['business', 'role', 'invitedBy'])
            ->firstOrFail();

        $isGuest = ! $request->user();

        if ($isGuest && $invitation->status === 'pending'
            && ! $invitation->expires_at->isPast()) {
            // Simpan token agar tidak hilang saat login atau registrasi.
            $request->session()->put('invitation_token', $token);

            $request->session()->put(
                'url.intended',
                route('invitations.show', ['token' => $token])
            );
        }

        $isExpired = $invitation->expires_at->isPast();

        $emailMatches = $request->user()
            ? strtolower($request->user()->email)
                === strtolower($invitation->invited_email)
            : false;

        return view('invitations.show', [
            'invitation' => $invitation,
            'isExpired' => $isExpired,
            'emailMatches' => $emailMatches,
            'isGuest' => $isGuest,
        ]);
    }

    /**
     * Menerima undangan dan menghapus token dari session.
     */
    public function accept(
        Request $request,
        string $token,
        BusinessInvitationService $service
    ): RedirectResponse {
        $membership = $service->accept(
            $token,
            $request->user()
        );

        $business = $membership->business;

        // Undangan berhasil diterima, token tidak diperlukan lagi.
        $request->session()->forget([
            'invitation_token',
            'url.intended',
        ]);

        return redirect()
            ->route('business.workspace', [
                'business' => $business->slug,
            ])
            ->with(
                'success',
                'Undangan berhasil diterima. Selamat bergabung dengan bisnis ini!'
            );
    }

    /**
     * Membatalkan undangan.
     */
    public function revoke(
        Business $business,
        BusinessInvitation $invitation,
        BusinessInvitationService $service
    ): RedirectResponse {
        $service->revoke($business, $invitation);

        return back()->with(
            'success',
            'Undangan berhasil dibatalkan.'
        );
    }
}
