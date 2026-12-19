@extends('layouts.app')

@section('title', 'Piutang')

@section('content')
<div class="max-w-5xl mx-auto">
    <h1 class="text-xl font-bold mb-4">Piutang (Order Aktif Belum Lunas)</h1>

    @if($isOwner)
        <form method="GET" class="bg-white p-3 rounded shadow mb-4 flex gap-2 items-end text-sm">
            <div>
                <label class="block text-xs text-gray-500">Cabang</label>
                <select name="branch_id" onchange="this.form.submit()"
                        class="border-gray-300 rounded px-2 py-1">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    @endif

    <div class="bg-white rounded shadow p-3 mb-4 text-sm">
        <div class="text-xs text-gray-500">Total Piutang</div>
        <div class="text-xl font-bold text-red-700">Rp {{ number_format($totalRemaining, 0, ',', '.') }}</div>
        <div class="text-xs text-gray-600">{{ $rows->count() }} order belum lunas</div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Nota</th>
                    <th class="px-4 py-2 text-left">Pelanggan</th>
                    <th class="px-4 py-2 text-left">Diterima</th>
                    <th class="px-4 py-2 text-right">Total</th>
                    <th class="px-4 py-2 text-right">Dibayar</th>
                    <th class="px-4 py-2 text-right">Sisa</th>
                    <th class="px-4 py-2 text-center">Status</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $o)
                    <tr class="border-t">
                        <td class="px-4 py-2 font-mono text-xs">{{ $o->order_number }}</td>
                        <td class="px-4 py-2">
                            {{ $o->customer->name ?? '-' }}
                            <div class="text-xs text-gray-500">{{ $o->customer->phone ?? '' }}</div>
                        </td>
                        <td class="px-4 py-2 text-xs">{{ $o->received_at->format('d-m-Y H:i') }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($o->total_amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right text-green-700">Rp {{ number_format($o->paid_total ?? 0, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right font-semibold text-red-700">Rp {{ number_format($o->remaining, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-center text-xs">{{ $o->payment_status }}</td>
                        <td class="px-4 py-2 text-right">
                            <a href="{{ route('payments.create', $o) }}"
                               class="text-blue-600 text-xs hover:underline">Bayar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Tidak ada piutang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection