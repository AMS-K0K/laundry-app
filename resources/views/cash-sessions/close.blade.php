@extends('layouts.app')
@section('title', 'Tutup Kasir')
@section('content')
<div class="max-w-lg mx-auto bg-white p-6 rounded shadow">
    <a href="{{ route('cash-sessions.index') }}" class="text-sm text-blue-600 hover:underline">
        ← Sesi Kas
    </a>
    <h1 class="text-xl font-bold mt-1 mb-1">Tutup Kasir</h1>
    <div class="text-xs text-gray-600 mb-4">
        Sesi #{{ $session->id }} · dibuka {{ $session->opened_at->format('d-m-Y H:i') }}
    </div>
    <div class="bg-slate-50 border rounded p-3 text-sm mb-4">
        <div class="flex justify-between"><span>Kas Awal</span>
            <span>Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span>Pembayaran Tunai</span>
            <span>Rp {{ number_format($cashIn, 0, ',', '.') }}</span></div>
        <div class="flex justify-between font-semibold border-t mt-1 pt-1">
            <span>Expected (Sistem)</span>
            <span>Rp {{ number_format($expected, 0, ',', '.') }}</span>
        </div>
    </div>
    <form method="POST" action="{{ route('cash-sessions.close', $session) }}"
          onsubmit="return confirm('Tutup kasir sekarang? Tindakan ini tidak bisa dibatalkan.')">
        @csrf
        <div class="space-y-3">
            <div>
                <label class="block text-sm font-medium">Uang Fisik di Laci (Rp)</label>
                <input type="number" name="actual_balance" required min="0"
                       value="{{ old('actual_balance', $expected) }}"
                       class="w-full border-gray-300 rounded text-right text-lg font-semibold"
                       oninput="updateDiff(this.value)">
                @error('actual_balance') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="text-sm bg-gray-50 rounded p-2">
                Selisih:
                <span id="diffText" class="font-semibold">Rp 0</span>
            </div>
            <div>
                <label class="block text-sm font-medium">Catatan (opsional)</label>
                <textarea name="notes" rows="2" maxlength="500"
                          class="w-full border-gray-300 rounded"
                          placeholder="Contoh: selisih karena kembalian salah.">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button class="bg-red-600 text-white px-4 py-2 rounded text-sm">Tutup Kasir</button>
            <a href="{{ route('cash-sessions.index') }}"
               class="px-4 py-2 rounded text-sm border">Batal</a>
        </div>
    </form>
</div>
<script>
    const expected = {{ $expected }};
    function updateDiff(v) {
        const diff = (Number(v) || 0) - expected;
        const el = document.getElementById('diffText');
        el.textContent = (diff === 0 ? 'Rp 0' : (diff > 0 ? '+Rp ' : '−Rp ')
            + Math.abs(diff).toLocaleString('id-ID'));
        el.className = 'font-semibold ' + (diff === 0
            ? 'text-green-700'
            : (diff > 0 ? 'text-blue-700' : 'text-red-700'));
    }
</script>
@endsection