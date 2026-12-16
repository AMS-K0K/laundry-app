<?php
namespace App\Services;
use App\Models\CashSession;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;
class CashSessionService
{
    /**
     * Sesi terbuka milik kasir ini pada cabang ini.
     * Wajib ada sebelum pembayaran tunai.
     */
    public function requireOpenSession(int $branchId, int $kasirId): CashSession
    {
        $session = CashSession::where('branch_id', $branchId)
            ->where('kasir_id', $kasirId)
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        if (!$session) {
            throw ValidationException::withMessages([
                'cash_session' => 'Buka kasir terlebih dahulu sebelum menerima pembayaran tunai.',
            ]);
        }
        return $session;
    }
    public function openSession(int $branchId, int $kasirId, int $openingBalance): CashSession
    {
        $existing = CashSession::where('branch_id', $branchId)
            ->where('kasir_id', $kasirId)
            ->where('status', CashSession::STATUS_OPEN)
            ->exists();
        if ($existing) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Masih ada sesi kas terbuka. Tutup dulu sebelum membuka sesi baru.',
            ]);
        }
        return CashSession::create([
            'branch_id' => $branchId,
            'kasir_id' => $kasirId,
            'opened_at' => now(),
            'opening_balance' => $openingBalance,
            'status' => CashSession::STATUS_OPEN,
        ]);
    }
    public function closeSession(CashSession $session, int $actualBalance, ?string $notes = null): CashSession
    {
        if ($session->status !== CashSession::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'actual_balance' => 'Sesi kas ini sudah ditutup.',
            ]);
        }
        $cashIn = Payment::where('cash_session_id', $session->id)
            ->where('status', Payment::STATUS_SUCCESS)
            ->sum('amount');
        $expected = (int) $session->opening_balance + (int) $cashIn;
        $diff = $actualBalance - $expected;
        $session->update([
            'closed_at' => now(),
            'expected_balance' => $expected,
            'actual_balance' => $actualBalance,
            'difference_amount' => $diff,
            'status' => CashSession::STATUS_CLOSED,
            'notes' => $notes,
        ]);
        return $session;
    }
}