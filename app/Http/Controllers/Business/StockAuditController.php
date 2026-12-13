<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Services\Inventory\StockAuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class StockAuditController extends Controller
{
    public function __construct(
        private StockAuditService $stockAuditService
    ) {
    }

    /**
     * Daftar audit stok.
     */
    public function index(Request $request, Business $business): View
    {
        $query = $business->stockAudits()
            ->with(['creator', 'approver'])
            ->withCount('items');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('audit_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return view('business.stock-audits.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'audits' => $query->latest()->paginate(15)->withQueryString(),
        ]);
    }

    /**
     * Form pembuatan audit.
     */
    public function create(Request $request, Business $business): View
    {
        return view('business.stock-audits.create', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'trackedProductCount' => $business->products()
                ->where('track_inventory', true)
                ->count(),
        ]);
    }

    /**
     * Membuat audit baru.
     */
    public function store(
        Request $request,
        Business $business
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $audit = $this->stockAuditService->createAudit(
            $business,
            $request->user(),
            $validated['title'],
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('business.stock-audits.show', [
                'business' => $business->slug,
                'stockAudit' => $audit->id,
            ])
            ->with('success', 'Audit stok berhasil dibuat. Silakan mulai menghitung stok fisik.');
    }

    /**
     * Detail audit dan daftar produk.
     */
    public function show(
        Request $request,
        Business $business,
        StockAudit $stockAudit
    ): View {
        $audit = $business->stockAudits()
            ->with([
                'creator',
                'submitter',
                'approver',
                'items.product',
            ])
            ->findOrFail($stockAudit->id);

        return view('business.stock-audits.show', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')->role,
            'audit' => $audit,
        ]);
    }

    /**
     * Menyimpan hasil hitung fisik produk.
     */
    public function updateCount(
        Request $request,
        Business $business,
        StockAudit $stockAudit,
        StockAuditItem $item
    ): RedirectResponse {
        $audit = $business->stockAudits()
            ->findOrFail($stockAudit->id);

        $auditItem = $audit->items()
            ->findOrFail($item->id);

        $validated = $request->validate([
            'physical_quantity' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999.999',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->stockAuditService->updateCount(
            $audit,
            $auditItem,
            $validated['physical_quantity'],
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('business.stock-audits.show', [
                'business' => $business->slug,
                'stockAudit' => $audit->id,
            ])
            ->with('success', 'Hitungan stok fisik berhasil disimpan.');
    }

    /**
     * Mengirim audit untuk persetujuan.
     */
    public function submit(
        Request $request,
        Business $business,
        StockAudit $stockAudit
    ): RedirectResponse {
        $audit = $business->stockAudits()
            ->findOrFail($stockAudit->id);

        $this->stockAuditService->submitAudit(
            $audit,
            $request->user()
        );

        return redirect()
            ->route('business.stock-audits.show', [
                'business' => $business->slug,
                'stockAudit' => $audit->id,
            ])
            ->with('success', 'Audit berhasil dikirim untuk persetujuan.');
    }

    /**
     * Menyetujui hasil audit.
     */
    public function approve(
        Request $request,
        Business $business,
        StockAudit $stockAudit
    ): RedirectResponse {
        $audit = $business->stockAudits()
            ->findOrFail($stockAudit->id);

        $this->stockAuditService->approveAudit(
            $audit,
            $request->user()
        );

        return redirect()
            ->route('business.stock-audits.show', [
                'business' => $business->slug,
                'stockAudit' => $audit->id,
            ])
            ->with('success', 'Audit disetujui dan stok inventaris berhasil diperbarui.');
    }

    /**
     * Membatalkan audit yang masih berlangsung.
     */
    public function cancel(
        Request $request,
        Business $business,
        StockAudit $stockAudit
    ): RedirectResponse {
        $audit = $business->stockAudits()
            ->findOrFail($stockAudit->id);

        $this->stockAuditService->cancelAudit($audit);

        return redirect()
            ->route('business.stock-audits.index', [
                'business' => $business->slug,
            ])
            ->with('success', 'Audit stok berhasil dibatalkan.');
    }

    private function memberships(Request $request)
    {
        return $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();
    }
}
