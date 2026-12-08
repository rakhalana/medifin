<?php

namespace App\Modules\Report;

use App\Mail\OrderReportsMailable;
use App\Models\CheckoutGroup;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Generates PDF attachments and dispatches confirmation emails via Laravel Mail
 * (Mailpit locally, Brevo HTTPS API in Render cloud). Delivery failures are caught
 * gracefully and tracked in `order_reports` without cancelling committed orders.
 */
class OrderCheckoutMailService
{
    public function __construct(
        private readonly PdfReportService $pdfService,
    ) {}

    /**
     * Generate PDFs for all orders inside a checkout group and send 1 combined email.
     */
    public function generateAndSendForGroup(CheckoutGroup $group, User $buyer, string $locale): bool
    {
        /** @var Collection<int, Order> $orders */
        $orders = $group->orders()->with(['items', 'payment', 'shop.city', 'report'])->orderBy('id')->get();
        $attachments = [];

        foreach ($orders as $order) {
            $generated = $this->pdfService->generateWithBytes($order);
            $order->setRelation('report', $generated['report']);
            $attachments["Laporan-Belanja-{$order->order_number}.pdf"] = $generated['bytes'];
        }

        return $this->dispatchMail($group, $orders, $attachments, $buyer, $locale);
    }

    /**
     * Resend the PDF shopping report email for a single vendor order.
     */
    public function resendForOrder(Order $order): bool
    {
        $order->loadMissing(['checkoutGroup', 'user', 'items', 'payment', 'shop.city', 'report']);
        $bytes = $this->pdfService->getPdfBytes($order);

        $orders = collect([$order]);
        $attachments = ["Laporan-Belanja-{$order->order_number}.pdf" => $bytes];

        return $this->dispatchMail(
            $order->checkoutGroup,
            $orders,
            $attachments,
            $order->user,
            $order->locale ?: 'id',
        );
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  array<string, string>  $attachments
     */
    private function dispatchMail(
        CheckoutGroup $group,
        Collection $orders,
        array $attachments,
        User $recipient,
        string $locale,
    ): bool {
        try {
            Mail::to($recipient->email, $recipient->name)->send(
                new OrderReportsMailable(
                    group: $group,
                    orders: $orders,
                    pdfAttachments: $attachments,
                    recipientName: $recipient->name,
                    mailLocale: in_array($locale, ['id', 'en'], true) ? $locale : 'id',
                )
            );

            foreach ($orders as $order) {
                $report = $order->report;
                if ($report !== null) {
                    $report->forceFill([
                        'email_status' => 'sent',
                        'email_attempts' => $report->email_attempts + 1,
                        'last_error' => null,
                        'sent_at' => now(),
                    ])->save();
                }
            }

            return true;
        } catch (Throwable $e) {
            $safeMessage = Str::limit($e->getMessage(), 300);

            Log::warning('Order report email delivery failed', [
                'checkout_group' => $group->group_code,
                'mailer' => config('mail.default'),
                'error' => $safeMessage,
            ]);

            foreach ($orders as $order) {
                $report = $order->report;
                if ($report !== null) {
                    $report->forceFill([
                        'email_status' => 'failed',
                        'email_attempts' => $report->email_attempts + 1,
                        'last_error' => $safeMessage,
                    ])->save();
                }
            }

            return false;
        }
    }
}
