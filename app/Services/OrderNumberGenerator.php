<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\OrderSequence;

class OrderNumberGenerator
{
    /**
     * Generate nomor nota unik per cabang + per hari.
     * Format: LDR-{KODE_CABANG}-{YYYYMMDD}-{000001}
     * Contoh: LDR-BJM-20261128-000123
     *
     * HARUS dipanggil di dalam DB::transaction() agar row lock
     * bekerja dan sequence tidak balapan dengan request lain.
     */
    public function generate(int $branchId): string
    {
        $period = now()->format('Ymd');
        $branch = Branch::findOrFail($branchId);

        // Buat baris sequence hari ini kalau belum ada.
        // Kalau sudah ada, perintah ini diabaikan.
        OrderSequence::insertOrIgnore([
            'branch_id' => $branchId,
            'period' => $period,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kunci row dan naikkan counter
        $sequence = OrderSequence::where('branch_id', $branchId)
            ->where('period', $period)
            ->lockForUpdate()
            ->first();

        $sequence->increment('last_number');
        $sequence->refresh();

        return sprintf(
            'LDR-%s-%s-%06d',
            $branch->code,
            $period,
            $sequence->last_number
        );
    }
}