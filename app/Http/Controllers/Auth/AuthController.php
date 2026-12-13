<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuthentication(request());
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuthentication($request);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAfterAuthentication(
            $request,
            'Akun OCTAGONUSA berhasil dibuat. Selamat datang!'
        );
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuthentication(request());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuthentication($request);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password yang kamu masukkan salah.',
            ]);
        }

        $request->session()->regenerate();

        return $this->redirectAfterAuthentication(
            $request,
            'Berhasil login. Selamat datang kembali!'
        );
    }

    /**
     * Menentukan tujuan setelah pengguna berhasil login atau registrasi.
     *
     * Jika pengguna sedang mengikuti undangan bisnis,
     * arahkan kembali ke halaman undangan terlebih dahulu.
     */
    private function redirectAfterAuthentication(
        Request $request,
        ?string $successMessage = null
    ): RedirectResponse {
        $invitationToken = $request->session()->get('invitation_token');

        if ($invitationToken) {
            $response = redirect()->route('invitations.show', [
                'token' => $invitationToken,
            ]);
        } else {
            $response = redirect()->intended(
                route('business.dashboard')
            );
        }

        if ($successMessage) {
            $response->with('success', $successMessage);
        }

        return $response;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil logout.');
    }
}
