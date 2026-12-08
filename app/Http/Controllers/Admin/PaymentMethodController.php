<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 9: Payment Methods & Banks CRUD.
 */
class PaymentMethodController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List configured payment methods and bank channels with optional edit target.
     */
    public function index(Request $request): View
    {
        $editId = $request->integer('edit');
        $editing = $editId > 0 ? PaymentMethod::query()->find($editId) : null;

        return view('admin.payment_methods.index', [
            'methods' => PaymentMethod::query()->orderBy('type')->orderBy('name')->paginate(15),
            'editing' => $editing,
        ]);
    }

    /**
     * Create a new prepaid or postpaid payment method option.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[a-z0-9_-]+$/', Rule::unique('payment_methods', 'code')],
            'type' => ['required', Rule::in([PaymentMethod::TYPE_PREPAID_CARD, PaymentMethod::TYPE_PREPAID_PAYPAL, PaymentMethod::TYPE_POSTPAID_COD])],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $pm = PaymentMethod::query()->create([
            'code' => strtolower(trim($validated['code'])),
            'type' => $validated['type'],
            'name' => trim($validated['name']),
            'bank_name' => filled($validated['bank_name'] ?? null) ? trim((string) $validated['bank_name']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record('admin_payment_method_created', $request->user()->id, 'payment_method', $pm->id, null, $pm->only(['code', 'type', 'name']), $request);

        return redirect()->route('admin.payment_methods.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Update an existing payment method configuration.
     */
    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[a-z0-9_-]+$/', Rule::unique('payment_methods', 'code')->ignore($paymentMethod->id)],
            'type' => ['required', Rule::in([PaymentMethod::TYPE_PREPAID_CARD, PaymentMethod::TYPE_PREPAID_PAYPAL, PaymentMethod::TYPE_POSTPAID_COD])],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $paymentMethod->only(['code', 'type', 'name', 'is_active']);
        $paymentMethod->forceFill([
            'code' => strtolower(trim($validated['code'])),
            'type' => $validated['type'],
            'name' => trim($validated['name']),
            'bank_name' => filled($validated['bank_name'] ?? null) ? trim((string) $validated['bank_name']) : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ])->save();

        $this->audit->record('admin_payment_method_updated', $request->user()->id, 'payment_method', $paymentMethod->id, $old, $paymentMethod->only(['code', 'type', 'name', 'is_active']), $request);

        return redirect()->route('admin.payment_methods.index')->with('success', __('portal.messages.saved'));
    }

    /**
     * Delete an unused payment method (COD and referenced methods cannot be deleted).
     */
    public function destroy(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->code === 'cod' || Payment::query()->where('payment_method_id', $paymentMethod->id)->exists()) {
            return redirect()->route('admin.payment_methods.index')
                ->with('danger', __('portal.errors.master_in_use', ['name' => $paymentMethod->name]));
        }

        $old = $paymentMethod->only(['code', 'name']);
        $paymentMethod->delete();

        $this->audit->record('admin_payment_method_deleted', $request->user()->id, 'payment_method', $paymentMethod->id, $old, null, $request);

        return redirect()->route('admin.payment_methods.index')->with('info', __('portal.messages.deleted'));
    }
}
