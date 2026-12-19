@extends('layouts.app')

@section('title', 'Laporan per Layanan')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Penjualan per Layanan</h1>
    @include('reports._filters')

    <div class="grid grid-cols-2 gap-3 mb-4 text-sm">
        <div class="bg-white rounded shadow p-3">
            <div class="text-xs text-gray-500">Total Omzet</div>
            <div class="text-xl font-bold">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded shadow p-3">
            <div class="text-xs text-gray-500">Qty per Satuan</div>
            <div class="text-sm font-semibold">
                @foreach($summary['qty_per_unit'] as $unit => $qty)
                    {{ rtrim(rtrim(number_format($qty, 3, '.', ','), '0'), '.') }} {{ $unit }}
                    @if(!$loop->last) · @endif
                @endforeach
            </div>
        </div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Kategori</th>
                    <th class="px-4 py-2 text-left">Layanan</th>
                    <th class="px-4 py-2 text-center">Satuan</th>
                    <th class="px-4 py-2 text-right">Total Qty</th>
                    <th class="px-4 py-2 text-right">Order</th>
                    <th class="px-4 py-2 text-right">Omzet</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr class="border-t">
                        <td class="px-4 py-2 text-gray-600">{{ $r->category }}</td>
                        <td class="px-4 py-2">{{ $r->service_name }}</td>
                        <td class="px-4 py-2 text-center text-xs">{{ $r->unit }}</td>
                        <td class="px-4 py-2 text-right">
                            {{ rtrim(rtrim(number_format($r->total_qty, 3, '.', ','), '0'), '.') }}
                        </td>
                        <td class="px-4 py-2 text-right">{{ $r->order_count }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($r->total_revenue, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="text-xs text-gray-500 mt-2">
        Catatan: nama layanan mengikuti master data saat ini.
    </p>
</div>
@endsection