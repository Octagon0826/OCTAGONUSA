<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Services\Business\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function create(): View
    {
        return view('business.onboarding');
    }

    public function store(
        Request $request,
        BusinessService $businessService
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $business = $businessService->create(
            $request->user(),
            $validated
        );

        $request->session()->put('active_business_id', $business->id);

        return redirect()
            ->route('business.workspace', [
                'business' => $business->slug,
            ])
            ->with('success', 'Bisnis berhasil dibuat. Kamu sekarang adalah Owner!');
    }
}
