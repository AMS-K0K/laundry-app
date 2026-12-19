<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ReportService $reportService,
    ) {}

    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->salesByPeriod($branchId, $from, $to);

        return view('reports.sales', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'summary' => [
                'orders' => (int) $rows->sum('order_count'),
                'revenue' => (int) $rows->sum('revenue'),
                'paid' => (int) $rows->sum('paid_revenue'),
            ],
        ]);
    }

        public function salesExport(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->salesByPeriod($branchId, $from, $to);
        $filename = 'penjualan-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Order', 'Omzet', 'Sudah Lunas', 'Belum Lunas'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->date,
                    $r->order_count,
                    $r->revenue,
                    $r->paid_revenue,
                    $r->revenue - $r->paid_revenue,
                ], ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function byService(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->byService($branchId, $from, $to);

        return view('reports.by-service', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'summary' => [
                'qty_per_unit' => $rows->groupBy('unit')->map(fn ($g) => $g->sum('total_qty')),
                'revenue' => (int) $rows->sum('total_revenue'),
                'order_count' => (int) $rows->max('order_count'),
            ],
        ]);
    }

    public function byPaymentMethod(Request $request)
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->byPaymentMethod($branchId, $from, $to);

        return view('reports.by-payment-method', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'total' => (int) $rows->sum('total'),
        ]);
    }

    public function byBranch(Request $request)
    {
        $this->authorizeOwnerOnly();

        [$from, $to] = $this->parseRange($request);

        $rows = $this->reportService->byBranch($from, $to);

        return view('reports.by-branch', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totalRevenue' => (int) $rows->sum('revenue'),
            'totalOrders' => (int) $rows->sum('order_count'),
        ]);
    }

    public function receivables(Request $request)
    {
        $branchId = $this->resolveBranchId($request);

        $rows = $this->reportService->receivables($branchId);

        return view('reports.receivables', $this->baseViewData(
            $request,
            now()->startOfMonth(),
            now()->endOfDay(),
            $branchId
        ) + [
            'rows' => $rows,
            'totalRemaining' => (int) $rows->sum('remaining'),
        ]);
    }

    /**
     * Parse rentang tanggal. Default: bulan berjalan.
     * Jika `from` > `to`, tukar agar filter tetap valid.
     */
    private function parseRange(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /**
     * Tentukan branch_id yang dipakai laporan.
     * - Non-owner: paksa cabang aktif (abaikan `branch_id` di request).
     * - Owner: kalau tidak memilih, fallback ke cabang aktif.
     */
    private function resolveBranchId(Request $request): int
    {
        $user = auth()->user();
        $activeBranchId = $this->branchContext->id();

        if ($user->isOwner() && $request->filled('branch_id')) {
            $branchId = (int) $request->input('branch_id');
            abort_unless(Branch::where('id', $branchId)->exists(), 422, 'Cabang tidak valid.');
            return $branchId;
        }

        abort_unless($activeBranchId, 400, 'Cabang aktif tidak ditemukan.');
        return (int) $activeBranchId;
    }

    private function baseViewData(Request $request, Carbon $from, Carbon $to, int $branchId): array
    {
        $user = auth()->user();
        $branches = $user->isOwner()
            ? Branch::where('is_active', true)->orderBy('name')->get()
            : collect();

        return [
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => $branches,
            'isOwner' => $user->isOwner(),
        ];
    }

    private function authorizeOwnerOnly(): void
    {
        abort_unless(auth()->user()->isOwner(), 403, 'Hanya owner yang dapat membuka laporan ini.');
    }
}