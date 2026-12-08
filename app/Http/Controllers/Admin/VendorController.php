<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin Master Module 2: Vendors / Shops approval, rejection, and suspension workflow.
 */
class VendorController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List vendor shops ordered with pending applications first.
     */
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Shop::query()
            ->with(['owner:id,name,username,email,contact_no', 'city:id,name'])
            ->withCount(['products', 'orders']);

        if (in_array($status, [Shop::STATUS_PENDING, Shop::STATUS_APPROVED, Shop::STATUS_REJECTED, Shop::STATUS_SUSPENDED], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('name', $op, '%'.$search.'%')
                    ->orWhereHas('owner', fn ($oq) => $oq->where('username', $op, '%'.$search.'%')->orWhere('name', $op, '%'.$search.'%'));
            });
        }

        return view('admin.vendors.index', [
            'shops' => $query
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->paginate(15)
                ->withQueryString(),
            'activeStatus' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Display detailed shop profile, owner info, and approval actions.
     */
    public function show(Shop $shop): View
    {
        $shop->load(['owner', 'city.province', 'reviewer:id,name,username']);
        $shop->loadCount(['products', 'orders']);

        return view('admin.vendors.show', [
            'shop' => $shop,
        ]);
    }

    /**
     * Approve a pending or suspended vendor shop for public listing.
     */
    public function approve(Request $request, Shop $shop): RedirectResponse
    {
        $old = $shop->status;
        $shop->forceFill([
            'status' => Shop::STATUS_APPROVED,
            'rejection_reason' => null,
            'reviewed_by' => $request->user()->id,
            'approved_at' => now(),
        ])->save();

        $this->audit->record(
            action: 'admin_shop_approved',
            actorUserId: $request->user()->id,
            entityType: 'shop',
            entityId: $shop->id,
            oldValues: ['status' => $old],
            newValues: ['status' => Shop::STATUS_APPROVED, 'name' => $shop->name],
            request: $request,
        );

        return back()->with('success', __('portal.messages.shop_approved', ['name' => $shop->name]));
    }

    /**
     * Reject a vendor shop application with a required reason.
     */
    public function reject(Request $request, Shop $shop): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $old = $shop->status;
        $shop->forceFill([
            'status' => Shop::STATUS_REJECTED,
            'rejection_reason' => trim($validated['rejection_reason']),
            'reviewed_by' => $request->user()->id,
        ])->save();

        $this->audit->record(
            action: 'admin_shop_rejected',
            actorUserId: $request->user()->id,
            entityType: 'shop',
            entityId: $shop->id,
            oldValues: ['status' => $old],
            newValues: ['status' => Shop::STATUS_REJECTED, 'rejection_reason' => $shop->rejection_reason],
            request: $request,
        );

        return back()->with('info', __('portal.messages.shop_rejected', ['name' => $shop->name]));
    }

    /**
     * Temporarily suspend an active vendor shop and hide its products.
     */
    public function suspend(Request $request, Shop $shop): RedirectResponse
    {
        $old = $shop->status;
        $shop->forceFill([
            'status' => Shop::STATUS_SUSPENDED,
            'reviewed_by' => $request->user()->id,
        ])->save();

        $this->audit->record(
            action: 'admin_shop_suspended',
            actorUserId: $request->user()->id,
            entityType: 'shop',
            entityId: $shop->id,
            oldValues: ['status' => $old],
            newValues: ['status' => Shop::STATUS_SUSPENDED],
            request: $request,
        );

        return back()->with('warning', __('portal.messages.shop_suspended', ['name' => $shop->name]));
    }

    /**
     * Re-activate a suspended or rejected vendor shop.
     */
    public function activate(Request $request, Shop $shop): RedirectResponse
    {
        return $this->approve($request, $shop);
    }
}
