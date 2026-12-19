@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold">Dashboard Owner</h1>
        <form method="GET" class="flex gap-2 text-sm items-end">
            <div>
                <label class="block text-xs text-gray-500">Dari</label>
                <input type="date" name="from" value="{{ $from->format('Y-m-d') }}"
                       class="border-gray-300 rounded px-2 py-1">
            </div>
            <div>
                <label class="block text-xs text-gray-500">Sampai</label>
                <input type="date" name="to" value="{{ $to->format('Y-m-d') }}"
                       class="border-gray-300 rounded px-2 py-1">
            </div>
            <button class="bg-slate-700 text-white px-3 py-1 rounded">Terapkan</button>
        </form>
    </div>

    {{-- Preset rentang cepat --}}
    <div class="flex gap-2 text-sm">
        <a href="{{ route('dashboard', ['from' => now()->format('Y-m-d'), 'to' => now()->format('Y-m-d')]) }}"
           class="px-3 py-1 border rounded bg-white hover:bg-gray-50">Hari ini</a>
        <a href="{{ route('dashboard', ['from' => now()->subDays(6)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]) }}"
           class="px-3 py-1 border rounded bg-white hover:bg-gray-50">7 hari</a>
        <a href="{{ route('dashboard', ['from' => now()->startOfMonth()->format('Y-m-d'), 'to' => now()->format('Y-m-d')]) }}"
           class="px-3 py-1 border rounded bg-white hover:bg-gray-50">Bulan ini</a>
    </div>

    {{-- KPI Utama --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Omzet</div>
            <div class="text-2xl font-bold">Rp {{ number_format($totals->revenue, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Order</div>
            <div class="text-2xl font-bold">{{ number_format($totals->order_count) }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Rata-rata Order</div>
            <div class="text-2xl font-bold">Rp {{ number_format($totals->avg_order, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-xs uppercase text-gray-500">Order Belum Lunas</div>
            <div class="text-2xl font-bold text-red-700">{{ number_format($unpaidCount) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Trend Harian --}}
        <div class="bg-white rounded-lg shadow p-4 lg:col-span-2">
            <h2 class="font-semibold mb-3">Omzet Harian</h2>
            @if($dailyTrend->isEmpty())
                <div class="text-sm text-gray-500">Tidak ada data pada rentang ini.</div>
            @else
                <div class="flex items-end gap-1 h-48 border-b pb-1">
                    @foreach($dailyTrend as $row)
                        <div class="flex-1 flex flex-col items-center justify-end h-full">
                            <div class="text-[9px] text-gray-600 mb-1 whitespace-nowrap">
                                @if($row->revenue > 0)
                                    {{ number_format($row->revenue / 1000, 0) }}k
                                @endif
                            </div>
                            <div class="w-full bg-blue-500 rounded-t"
                                 style="height: {{ $row->pct }}%; min-height: {{ $row->revenue > 0 ? 2 : 0 }}px;"
                                 title="{{ $row->d }} — Rp {{ number_format($row->revenue, 0, ',', '.') }}"></div>
                            <div class="text-[9px] text-gray-600 mt-1">{{ \Carbon\Carbon::parse($row->d)->format('d') }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Status & Metode Bayar --}}
        <div class="space-y-4">
            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="font-semibold mb-2">Status Order</h2>
                <ul class="text-sm space-y-1">
                    @php $labels = \App\Models\Order::statusLabels(); @endphp
                    @forelse($byStatus as $status => $total)
                        <li class="flex justify-between">
                            <span class="text-gray-600">{{ $labels[$status] ?? $status }}</span>
                            <span class="font-semibold">{{ $total }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500 text-xs">Tidak ada data.</li>
                    @endforelse
                </ul>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="font-semibold mb-2">Penerimaan per Metode</h2>
                <ul class="text-sm space-y-1">
                    @forelse($byPaymentMethod as $p)
                        <li class="flex justify-between">
                            <span class="text-gray-600">{{ $p->method_name }}</span>
                            <span class="font-semibold">Rp {{ number_format($p->total, 0, ',', '.') }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500 text-xs">Belum ada pembayaran pada periode ini.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Performa Cabang --}}
    <div class="bg-white rounded-lg shadow">
        <div class="px-4 py-3 border-b">
            <h2 class="font-semibold">Performa Cabang</h2>
        </div>
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Cabang</th>
                    <th class="px-4 py-2 text-right">Order</th>
                    <th class="px-4 py-2 text-right">Omzet</th>
                    <th class="px-4 py-2 text-right">Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                @forelse($byBranch as $b)
                    <tr class="border-t">
                        <td class="px-4 py-2">
                            {{ $b->branch_name }}
                            <span class="text-xs text-gray-500">({{ $b->branch_code }})</span>
                        </td>
                        <td class="px-4 py-2 text-right">{{ number_format($b->order_count) }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($b->revenue, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($b->avg_order, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection