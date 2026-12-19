@extends('layouts.app')

@section('title', 'Dashboard Cabang')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold">Dashboard Cabang</h1>
        <p class="text-sm text-gray-600">Cabang: {{ $activeBranch->name }}</p>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Order Hari Ini</div>
            <div class="text-2xl font-bold">{{ $ordersToday }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Omzet Hari Ini</div>
            <div class="text-2xl font-bold">Rp {{ number_format($revenueToday, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Dalam Proses</div>
            <div class="text-2xl font-bold">{{ $inProcess }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Siap Diambil</div>
            <div class="text-2xl font-bold text-green-700">{{ $ready }}</div>
        </div>
    </div>

    @if($unpaidCount > 0)
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded p-3 text-sm">
            Ada <strong>{{ $unpaidCount }}</strong> order aktif yang belum lunas.
            <a href="{{ route('reports.receivables') }}" class="underline">Lihat piutang →</a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Antrean Produksi --}}
        <div class="bg-white rounded-lg shadow p-4 lg:col-span-2">
            <div class="flex justify-between items-center mb-3">
                <h2 class="font-semibold">Antrean Produksi (prioritas)</h2>
                <a href="{{ route('production.index') }}" class="text-xs text-blue-600 underline">Papan produksi →</a>
            </div>
            @if($productionQueue->isEmpty())
                <div class="text-sm text-gray-500">Tidak ada order aktif.</div>
            @else
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-2 py-1 text-left">Nota</th>
                            <th class="px-2 py-1 text-left">Pelanggan</th>
                            <th class="px-2 py-1 text-left">Status</th>
                            <th class="px-2 py-1 text-left">Estimasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($productionQueue as $o)
                            <tr class="border-t">
                                <td class="px-2 py-1 font-mono text-xs">
                                    <a href="{{ route('orders.show', $o) }}" class="text-blue-600 underline">
                                        {{ $o->order_number }}
                                    </a>
                                </td>
                                <td class="px-2 py-1">{{ $o->customer->name }}</td>
                                <td class="px-2 py-1">{{ $o->statusLabel() }}</td>
                                <td class="px-2 py-1 text-xs">
                                    {{ $o->estimated_completion_at?->format('d-m H:i') ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Sesi Kas --}}
        <div class="bg-white rounded-lg shadow p-4">
            <h2 class="font-semibold mb-2">Sesi Kas</h2>
            @if($cashSession)
                <div class="text-sm">
                    <div class="text-green-700 font-semibold">Terbuka</div>
                    <div class="text-xs text-gray-600">
                        Sejak {{ $cashSession->opened_at->format('d-m-Y H:i') }}
                    </div>
                    <div class="mt-2 text-xs">
                        Kas awal:
                        <span class="font-semibold">
                            Rp {{ number_format($cashSession->opening_balance, 0, ',', '.') }}
                        </span>
                    </div>
                    <a href="{{ route('cash-sessions.close-form', $cashSession) }}"
                       class="inline-block mt-3 text-xs bg-red-600 text-white px-2 py-1 rounded">
                        Tutup Kasir
                    </a>
                </div>
            @else
                <div class="text-sm text-gray-500 mb-2">Belum ada sesi terbuka.</div>
                <a href="{{ route('cash-sessions.index') }}"
                   class="inline-block bg-blue-600 text-white text-xs px-2 py-1 rounded">
                    Buka Kasir
                </a>
            @endif
        </div>
    </div>

    {{-- Transaksi Terbaru --}}
    <div class="bg-white rounded-lg shadow">
        <div class="px-4 py-3 border-b flex justify-between items-center">
            <h2 class="font-semibold">Transaksi Terbaru</h2>
            <a href="{{ route('orders.index') }}" class="text-xs text-blue-600 underline">Semua order →</a>
        </div>
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Nota</th>
                    <th class="px-4 py-2 text-left">Pelanggan</th>
                    <th class="px-4 py-2 text-right">Total</th>
                    <th class="px-4 py-2 text-center">Status</th>
                    <th class="px-4 py-2 text-center">Bayar</th>
                    <th class="px-4 py-2 text-left">Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $o)
                    <tr class="border-t">
                        <td class="px-4 py-2 font-mono text-xs">
                            <a href="{{ route('orders.show', $o) }}" class="text-blue-600 underline">
                                {{ $o->order_number }}
                            </a>
                        </td>
                        <td class="px-4 py-2">{{ $o->customer->name }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($o->total_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-center text-xs">{{ $o->statusLabel() }}</td>
                        <td class="px-4 py-2 text-center text-xs">{{ $o->payment_status }}</td>
                        <td class="px-4 py-2 text-xs">{{ $o->received_at->format('d-m H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada order.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection