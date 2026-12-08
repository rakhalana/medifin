<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Modules\Report\MonthlySummaryService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Monthly sales recap (DPP, VAT, Grand Total, Prepaid vs Postpaid) for the vendor's own shop.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly MonthlySummaryService $monthlySummary,
    ) {}

    /**
     * Display monthly sales totals and order breakdown for the vendor's shop.
     */
    public function index(Request $request): View
    {
        $shop = $request->user()->shop()->firstOrFail();
        $month = $this->monthlySummary->normalizeMonth($request->query('month'));
        $data = $this->monthlySummary->build($month, $shop->id);

        return view('vendor.reports', [
            'shop' => $shop,
            'month' => $data['month'],
            'totals' => $data['totals'],
            'orders' => $data['orders'],
        ]);
    }

    /**
     * Download the monthly sales summary CSV for the vendor's shop.
     */
    public function exportCsv(Request $request): Response
    {
        $shop = $request->user()->shop()->firstOrFail();
        $month = $this->monthlySummary->normalizeMonth($request->query('month'));
        $data = $this->monthlySummary->build($month, $shop->id);
        $csv = $this->monthlySummary->toCsv($data['orders']);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"rekap-{$shop->slug}-{$month}.csv\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
