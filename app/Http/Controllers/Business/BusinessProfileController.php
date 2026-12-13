<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BusinessProfileController extends Controller
{
    private const DAYS = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ];

    private const TIMEZONES = [
        'Asia/Jakarta',
        'Asia/Makassar',
        'Asia/Jayapura',
    ];

    public function edit(Request $request, Business $business): View
    {
        $memberships = $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();

        return view('business.profile.edit', [
            'activeBusiness' => $business,
            'businessMemberships' => $memberships,
            'currentRole' => $request->attributes
                ->get('currentMembership')
                ->role,
        ]);
    }

    public function update(
        Request $request,
        Business $business
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:100'],

            'timezone' => [
                'required',
                Rule::in(self::TIMEZONES),
            ],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'operating_hours' => ['nullable', 'array'],
            'operating_hours.*' => ['required', 'array'],
            'operating_hours.*.is_closed' => [
                'required',
                Rule::in(['0', '1']),
            ],
            'operating_hours.*.open' => [
                'nullable',
                'date_format:H:i',
            ],
            'operating_hours.*.close' => [
                'nullable',
                'date_format:H:i',
            ],
        ]);

        $hours = $validated['operating_hours'] ?? [];

        foreach ($hours as $day => $schedule) {
            if (! in_array($day, self::DAYS, true)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'operating_hours' => 'Jadwal operasional tidak valid.',
                    ]);
            }

            if ($schedule['is_closed'] === '0') {
                if (
                    empty($schedule['open'])
                    || empty($schedule['close'])
                ) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            "operating_hours.$day.open" =>
                                'Jam buka dan tutup wajib diisi jika bisnis beroperasi.',
                        ]);
                }

                if ($schedule['close'] <= $schedule['open']) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            "operating_hours.$day.close" =>
                                'Jam tutup harus setelah jam buka.',
                        ]);
                }
            }
        }

        unset($validated['logo']);

        $oldLogo = $business->logo_path;
        $newLogo = null;

        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')
                ->store('business-logos', 'public');

            $validated['logo_path'] = $newLogo;
        }

        try {
            $business->update($validated);
        } catch (Throwable $exception) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }

        // Hapus logo lama hanya setelah data baru berhasil disimpan.
        if ($newLogo && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()
            ->route('business.profile.edit', $business->slug)
            ->with('success', 'Profil bisnis berhasil diperbarui.');
    }
}
