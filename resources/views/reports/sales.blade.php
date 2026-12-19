@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Penjualan per Periode</h1>
    @include('reports._filters')

    <div class="mb-3">
        <a href="{{ route('reports.sales.export', request()->query()) }}"
           class="inline-block bg-green-600 text-white text-sm px-3 py-1 rounded">
            Ekspor CSV
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-4 text-sm">
        <div class="bg-white rounded shadow p-3">
            <div class="text-xs text-gray-500">Total Order</div>
            <div class="text-xl font-bold">{{ number_format($summary['orders']) }}</div>
        </div>
        <div class="bg-white rounded shadow p-3">
            <div class="text-xs text-gray-500">Omzet (Akrual)</div>
            <div class="text-xl font-bold">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded shadow p-3">
            <div class="text-xs text-gray-500">Sudah Lunas</div>
            <div class="text-xl font-bold text-green-700">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Tanggal</th>
                    <th class="px-4 py-2 text-right">Order</th>
                    <th class="px-4 py-2 text-right">Omzet</th>
                    <th class="px-4 py-2 text-right">Sudah Lunas</th>
                    <th class="px-4 py-2 text-right">Belum Lunas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr class="border-t">
                        <td class="px-4 py-2">{{ \Carbon\Carbon::parse($r->date)->format('d-m-Y') }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->order_count }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($r->revenue, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right text-green-700">Rp {{ number_format($r->paid_revenue, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right text-red-700">Rp {{ number_format($r->revenue - $r->paid_revenue, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
            @if($rows->count() > 0)
                <tfoot class="bg-gray-50 border-t font-semibold">
                    <tr>
                        <td class="px-4 py-2">Total</td>
                        <td class="px-4 py-2 text-right">{{ number_format($summary['orders']) }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($summary['revenue'] - $summary['paid'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection