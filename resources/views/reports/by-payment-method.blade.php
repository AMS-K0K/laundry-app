@extends('layouts.app')

@section('title', 'Laporan Metode Bayar')

@section('content')
<div class="max-w-4xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Penerimaan per Metode Bayar</h1>
    @include('reports._filters')

    <div class="bg-white rounded shadow p-3 mb-4 text-sm">
        <div class="text-xs text-gray-500">Total Diterima</div>
        <div class="text-xl font-bold">Rp {{ number_format($total, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Metode</th>
                    <th class="px-4 py-2 text-left">Tipe</th>
                    <th class="px-4 py-2 text-right">Transaksi</th>
                    <th class="px-4 py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr class="border-t">
                        <td class="px-4 py-2">{{ $r->method_name }}</td>
                        <td class="px-4 py-2 text-xs text-gray-600">{{ $r->method_type }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->payment_count }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($r->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Tidak ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection