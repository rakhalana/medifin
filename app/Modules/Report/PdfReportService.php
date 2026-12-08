<?php

namespace App\Modules\Report;

use App\Models\Order;
use App\Models\OrderReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Renders A4 print-first PDF shopping reports per vendor order and archives them
 * on the configured private filesystem disk (local or Neon Object Storage S3).
 */
class PdfReportService
{
    /**
     * Generate, archive (best-effort on storage failure), and register an OrderReport record
     * while returning both the persisted model and the in-memory PDF binary bytes.
     *
     * @return array{report: OrderReport, bytes: string}
     */
    public function generateWithBytes(Order $order): array
    {
        $order->loadMissing(['items', 'payment', 'shop.city', 'user']);

        $disk = (string) config('medifin.private_disk', 'local');
        $reportMonth = $order->created_at?->format('Y-m') ?? now()->format('Y-m');
        $pdfPath = sprintf('reports/%s/%s.pdf', $reportMonth, $order->order_number);

        $binary = $this->renderPdfBytes($order);
        $stored = false;

        try {
            $stored = Storage::disk($disk)->put($pdfPath, $binary) === true;
            if (! $stored) {
                Log::warning('Order PDF report write returned false', [
                    'order_number' => $order->order_number,
                    'disk' => $disk,
                    'path' => $pdfPath,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Failed to archive order PDF report to storage', [
                'order_number' => $order->order_number,
                'disk' => $disk,
                'path' => $pdfPath,
                'error' => Str::limit($e->getMessage(), 200),
            ]);
        }

        $report = OrderReport::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'pdf_disk' => $disk,
                'pdf_path' => $pdfPath,
                'report_month' => $reportMonth,
            ]
        );

        return [
            'report' => $report,
            'bytes' => $binary,
        ];
    }

    /**
     * Generate, persist, and register an OrderReport PDF record for the given order.
     */
    public function generateForOrder(Order $order): OrderReport
    {
        return $this->generateWithBytes($order)['report'];
    }

    /**
     * Retrieve raw PDF bytes from private storage, regenerating seamlessly in memory if missing or unreadable.
     */
    public function getPdfBytes(Order $order): string
    {
        $report = $order->report;
        if ($report !== null) {
            $disk = $report->pdf_disk ?: (string) config('medifin.private_disk', 'local');
            try {
                if (Storage::disk($disk)->exists($report->pdf_path)) {
                    $contents = Storage::disk($disk)->get($report->pdf_path);
                    if (is_string($contents) && $contents !== '') {
                        return $contents;
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Failed to read archived PDF report; regenerating on demand', [
                    'order_number' => $order->order_number,
                    'disk' => $disk,
                    'error' => Str::limit($e->getMessage(), 200),
                ]);
            }
        }

        return $this->generateWithBytes($order)['bytes'];
    }

    /**
     * Render the Blade A4 template into PDF binary bytes using the order's stored locale.
     */
    private function renderPdfBytes(Order $order): string
    {
        $previousLocale = app()->getLocale();
        $targetLocale = in_array($order->locale, ['id', 'en'], true) ? $order->locale : 'id';

        try {
            app()->setLocale($targetLocale);

            return Pdf::loadView('pdf.order-report', [
                'order' => $order,
            ])
                ->setPaper('a4', 'portrait')
                ->output();
        } finally {
            app()->setLocale($previousLocale);
        }
    }
}
