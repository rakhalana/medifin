<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Modules\Audit\AuditLogger;
use App\Modules\Checkout\OrderCancellationService;
use App\Modules\Report\OrderCheckoutMailService;
use App\Modules\Report\PdfReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Buyer order history, detail view, pre-shipment cancellation, PDF report download, and email resend.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderCancellationService $cancellationService,
        private readonly PdfReportService $pdfService,
        private readonly OrderCheckoutMailService $mailService,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List the authenticated buyer's orders with optional status filter.
     */
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->with(['items', 'payment', 'report', 'checkoutGroup:id,group_code'])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('storefront.orders.index', [
            'orders' => $orders,
            'activeStatus' => $status,
        ]);
    }

    /**
     * Display order details, payment summary, shipment tracking, and cancellation controls.
     */
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payment', 'report', 'checkoutGroup:id,group_code']);

        return view('storefront.orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Cancel an unshipped order and restore product stock atomically.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        try {
            $this->cancellationService->cancel($order, $request->user(), $validated['cancel_reason']);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                abort($e->statusCode, $e->getMessage());
            }

            return back()->with('danger', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', __('app.orders.cancelled_success', ['number' => $order->order_number]));
    }

    /**
     * Stream the A4 PDF shopping report download for an authorized user.
     */
    public function downloadReport(Order $order): Response
    {
        Gate::authorize('view', $order);

        $bytes = $this->pdfService->getPdfBytes($order);
        $filename = "Laporan-Belanja-{$order->order_number}.pdf";

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Rate-limited resend of the order's PDF shopping report email.
     */
    public function resendReport(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('resendReport', $order);

        $key = 'resend-report:'.$order->id.':'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->with('warning', __('app.orders.resend_throttled', ['minutes' => max(1, $minutes)]));
        }

        RateLimiter::hit($key, 600);
        $sent = $this->mailService->resendForOrder($order);

        $this->audit->record(
            action: 'order_report_resent',
            actorUserId: $request->user()->id,
            entityType: 'order',
            entityId: $order->id,
            newValues: ['email_status' => $sent ? 'sent' : 'failed'],
            request: $request,
        );

        return back()->with(
            $sent ? 'success' : 'danger',
            $sent ? __('app.orders.resend_success') : __('app.orders.resend_failed')
        );
    }
}
