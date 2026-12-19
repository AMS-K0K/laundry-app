<?php
namespace App\Http\Controllers;
use App\Models\CashSession;
use App\Models\Payment;
use App\Services\BranchContext;
use App\Services\CashSessionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class CashSessionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private CashSessionService $service,
    ) {}
    public function index()
    {
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');
        $openSession = CashSession::where('branch_id', $branchId)
            ->where('kasir_id', auth()->id())
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        $sessionSummary = null;
        if ($openSession) {
            $cashPayments = $openSession->payments()
                ->where('status', Payment::STATUS_SUCCESS);
            $nonCashPayments = Payment::where('branch_id', $branchId)
                ->where('received_by', auth()->id())
                ->whereNull('cash_session_id')
                ->where('status', Payment::STATUS_SUCCESS)
                ->where('paid_at', '>=', $openSession->opened_at);
            $sessionSummary = [
                'cash_total' => (int) (clone $cashPayments)->sum('amount'),
                'non_cash_total' => (int) (clone $nonCashPayments)->sum('amount'),
                'transaction_count' => (clone $cashPayments)->count() + (clone $nonCashPayments)->count(),
            ];
        }
        $history = CashSession::where('branch_id', $branchId)
            ->where('kasir_id', auth()->id())
            ->where('status', CashSession::STATUS_CLOSED)
            ->orderByDesc('closed_at')
            ->limit(20)
            ->get();
        return view('cash-sessions.index', [
            'openSession' => $openSession,
            'sessionSummary' => $sessionSummary,
            'history' => $history,
            'branchId' => $branchId,
        ]);
    }
    public function store(Request $request)
    {
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');
        $data = $request->validate([
            'opening_balance' => ['required', 'integer', 'min:0'],
        ]);
        try {
            $session = $this->service->openSession(
                $branchId,
                auth()->id(),
                (int) $data['opening_balance']
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        return redirect()->route('cash-sessions.index')
            ->with('success', 'Sesi kas dibuka. Kas awal Rp '
                . number_format($session->opening_balance, 0, ',', '.') . '.');
    }
    public function closeForm(CashSession $session)
    {
        $this->guardSession($session);
        if ($session->status !== CashSession::STATUS_OPEN) {
            return redirect()->route('cash-sessions.index')
                ->with('error', 'Sesi ini sudah ditutup.');
        }
        $cashIn = $session->payments()
            ->where('status', \App\Models\Payment::STATUS_SUCCESS)
            ->sum('amount');
        return view('cash-sessions.close', [
            'session' => $session,
            'cashIn' => (int) $cashIn,
            'expected' => (int) $session->opening_balance + (int) $cashIn,
        ]);
    }
    public function close(Request $request, CashSession $session)
    {
        $this->guardSession($session);
        $data = $request->validate([
            'actual_balance' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            $closed = $this->service->closeSession(
                $session,
                (int) $data['actual_balance'],
                $data['notes'] ?? null
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        $diffText = (int) $closed->difference_amount === 0
            ? 'cocok'
            : ((int) $closed->difference_amount > 0 ? 'lebih' : 'kurang')
                . ' Rp ' . number_format(abs((int) $closed->difference_amount), 0, ',', '.');
        return redirect()->route('cash-sessions.index')
            ->with('success', 'Sesi kas ditutup. Selisih: ' . $diffText . '.');
    }
    private function guardSession(CashSession $session): void
    {
        if (!$this->branchContext->userCanAccess($session->branch_id)) {
            abort(403);
        }
        if ($session->kasir_id !== auth()->id()) {
            abort(403, 'Sesi kas milik kasir lain.');
        }
    }
}