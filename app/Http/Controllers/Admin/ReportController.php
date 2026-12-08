<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Modules\Report\MonthlySummaryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Platform-wide monthly transaction summary report (filterable by vendor, exportable as CSV or A4 PDF).
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly MonthlySummaryService $monthlySummary,
    ) {}

    /**
     * Display monthly platform transaction totals and per-vendor breakdown.
     */
    public function index(Request $request): View
    {
        $month = $this->monthlySummary->normalizeMonth($request->query('month'));
        $shopId = $request->integer('shop_id');
        $data = $this->monthlySummary->build($month, $shopId > 0 ? $shopId : null);

        return view('admin.reports.monthly', [
            'month' => $data['month'],
            'totals' => $data['totals'],
            'byShop' => $data['by_shop'],
            'orders' => $data['orders'],
            'shops' => Shop::query()->orderBy('name')->get(['id', 'name']),
            'selectedShopId' => $shopId > 0 ? $shopId : null,
        ]);
    }

    /**
     * Download the monthly platform transaction recap as a formula-sanitized CSV.
     */
    public function exportCsv(Request $request): Response
    {
        $month = $this->monthlySummary->normalizeMonth($request->query('month'));
        $shopId = $request->integer('shop_id');
        $data = $this->monthlySummary->build($month, $shopId > 0 ? $shopId : null);
        $csv = $this->monthlySummary->toCsv($data['orders']);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"medifin-rekap-{$month}.csv\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Render and download the monthly platform transaction recap as an A4 PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $month = $this->monthlySummary->normalizeMonth($request->query('month'));
        $shopId = $request->integer('shop_id');
        $selectedShop = $shopId > 0 ? Shop::query()->find($shopId) : null;
        $data = $this->monthlySummary->build($month, $selectedShop?->id);

        $bytes = Pdf::loadView('pdf.monthly-report', [
            'month' => $data['month'],
            'totals' => $data['totals'],
            'byShop' => $data['by_shop'],
            'selectedShop' => $selectedShop,
        ])->setPaper('a4', 'portrait')->output();

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"medifin-rekap-{$month}.pdf\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
