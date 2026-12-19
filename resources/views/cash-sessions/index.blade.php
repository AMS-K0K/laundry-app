@extends('layouts.app')
@section('title', 'Sesi Kas')
@section('content')
<div class="max-w-4xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Sesi Kas</h1>
    @if(session('success'))
        <div class="bg-green-100 border border-green-300 text-green-800 p-2 rounded mb-3 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 border border-red-300 text-red-800 p-2 rounded mb-3 text-sm">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 border border-red-300 text-red-800 p-2 rounded mb-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif
    @if($openSession)
        <div class="bg-blue-50 border border-blue-200 rounded p-4 mb-4">
            <div class="flex justify-between items-start">
                <div>
                    <div class="text-xs uppercase text-blue-700">Sesi Aktif</div>
                    <div class="text-lg font-bold font-mono">#{{ $openSession->id }}</div>
                    <div class="text-xs text-gray-700 mt-1">
                        Dibuka {{ $openSession->opened_at->format('d-m-Y H:i') }}
                    </div>
                </div>
                <div class="text-right text-sm">
                    <div>Kas Awal</div>
                    <div class="font-semibold">
                        Rp {{ number_format($openSession->opening_balance, 0, ',', '.') }}
                    </div>
                </div>
            </div>
            @if($sessionSummary)
                <div class="grid grid-cols-3 gap-3 mt-3 pt-3 border-t border-blue-200 text-sm">
                    <div class="bg-white/70 rounded p-2">
                        <div class="text-xs text-gray-600">Total Tunai Sesi Ini</div>
                        <div class="font-semibold text-green-700">
                            Rp {{ number_format($sessionSummary['cash_total'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="bg-white/70 rounded p-2">
                        <div class="text-xs text-gray-600">Total Non-Tunai Sesi Ini</div>
                        <div class="font-semibold text-blue-700">
                            Rp {{ number_format($sessionSummary['non_cash_total'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="bg-white/70 rounded p-2">
                        <div class="text-xs text-gray-600">Jumlah Transaksi</div>
                        <div class="font-semibold">
                            {{ $sessionSummary['transaction_count'] }} transaksi
                        </div>
                    </div>
                </div>
            @endif
            <div class="mt-3">
                <a href="{{ route('cash-sessions.close-form', $openSession) }}"
                   class="inline-block bg-red-600 text-white px-3 py-2 rounded text-sm">
                    Tutup Kasir
                </a>
            </div>
        </div>
    @else
        <div class="bg-white rounded shadow p-4 mb-4">
            <h2 class="font-semibold mb-2">Buka Kasir</h2>
            <p class="text-xs text-gray-600 mb-3">
                Isi kas awal (uang tunai di laci) sebelum menerima pembayaran tunai.
            </p>
            <form method="POST" action="{{ route('cash-sessions.store') }}"
                  class="flex gap-2 items-end">
                @csrf
                <div class="flex-1">
                    <label class="block text-sm font-medium">Kas Awal (Rp)</label>
                    <input type="number" name="opening_balance" required min="0"
                           value="{{ old('opening_balance', 0) }}"
                           class="w-full border-gray-300 rounded">
                    @error('opening_balance') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <button class="bg-blue-600 text-white px-4 py-2 rounded text-sm">Buka Kasir</button>
            </form>
        </div>
    @endif
    <h2 class="font-semibold mb-2">Riwayat Sesi (20 terakhir)</h2>
    <div class="bg-white rounded shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">#</th>
                    <th class="px-4 py-2 text-left">Buka</th>
                    <th class="px-4 py-2 text-left">Tutup</th>
                    <th class="px-4 py-2 text-right">Kas Awal</th>
                    <th class="px-4 py-2 text-right">Expected</th>
                    <th class="px-4 py-2 text-right">Fisik</th>
                    <th class="px-4 py-2 text-right">Selisih</th>
                </tr>
            </thead>
            <tbody>
            @forelse($history as $s)
                <tr class="border-t">
                    <td class="px-4 py-2 font-mono text-xs">#{{ $s->id }}</td>
                    <td class="px-4 py-2 text-xs">{{ $s->opened_at->format('d-m H:i') }}</td>
                    <td class="px-4 py-2 text-xs">{{ $s->closed_at?->format('d-m H:i') }}</td>
                    <td class="px-4 py-2 text-right">Rp {{ number_format($s->opening_balance, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right">Rp {{ number_format($s->expected_balance ?? 0, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right">Rp {{ number_format($s->actual_balance ?? 0, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right font-semibold
                        @if(($s->difference_amount ?? 0) === 0) text-green-700
                        @elseif(($s->difference_amount ?? 0) > 0) text-blue-700
                        @else text-red-700
                        @endif">
                        {{ ($s->difference_amount ?? 0) === 0
                            ? 'cocok'
                            : (($s->difference_amount > 0 ? '+' : '−') . 'Rp ' . number_format(abs($s->difference_amount), 0, ',', '.')) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">
                    Belum ada riwayat sesi.
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection