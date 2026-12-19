<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private DashboardService $dashboardService,
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user->isOwner()) {
            $from = $request->filled('from')
                ? Carbon::parse($request->input('from'))->startOfDay()
                : now()->startOfMonth();
            $to = $request->filled('to')
                ? Carbon::parse($request->input('to'))->endOfDay()
                : now()->endOfDay();

            $data = $this->dashboardService->ownerSummary($from, $to);

            return view('dashboard.owner', $data + compact('from', 'to'));
        }

        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        $data = $this->dashboardService->branchSummary($branchId);
        $activeBranch = $this->branchContext->branch();

        return view('dashboard.branch', $data + compact('activeBranch'));
    }
}