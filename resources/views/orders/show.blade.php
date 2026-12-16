@extends('layouts.app')
@section('title', 'Detail Order')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-4">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-blue-600 hover:underline">← Kembali</a>
            <h1 class="text-xl font-bold font-mono">{{ $order->order_number }}</h1>
        </div>
        <a href="{{ route('orders.print', $order) }}" target="_blank"
           class="bg-slate-700 text-white px-3 py-2 rounded text-sm">
            Cetak Nota
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="bg-white rounded shadow p-4 md:col-span-2">
            <h2 class="font-semibold mb-2">Pelanggan</h2>
            <div class="text-sm">
                <div class="font-medium">{{ $order->customer->name }}</div>
                <div class="text-gray-600">{{ $order->customer->phone }}</div>
                @if($order->customer->address)
                    <div class="text-gray-600">{{ $order->customer->address }}</div>
                @endif
            </div>
            @if($order->notes)
                <div class="mt-3 text-sm">
                    <div class="text-gray-500 text-xs uppercase">Catatan Order</div>
                    {{ $order->notes }}
                </div>
            @endif
        </div>

        <div class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Info Order</h2>
            <dl class="text-sm space-y-1">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Cabang</dt>
                    <dd>{{ $order->branch->name }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Diterima</dt>
                    <dd>{{ $order->received_at->format('d-m-Y H:i') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Estimasi</dt>
                    <dd>{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Status</dt>
                    <dd>{{ $order->statusLabel() }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Pembayaran</dt>
                    <dd>{{ $order->payment_status }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden mb-4">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Layanan</th>
                    <th class="px-4 py-2 text-right">Qty</th>
                    <th class="px-4 py-2 text-right">Harga</th>
                    <th class="px-4 py-2 text-right">Subtotal</th>
                    <th class="px-4 py-2 text-left">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr class="border-t">
                        <td class="px-4 py-2">
                            <div>{{ $item->service_name_snapshot }}</div>
                            <div class="text-xs text-gray-500">{{ $item->unit_snapshot }}</div>
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ rtrim(rtrim(number_format($item->quantity, 3, '.', ','), '0'), '.') }}
                        </td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        <td class="px-4 py-2 text-xs text-gray-600">{{ $item->item_notes }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 border-t">
                <tr>
                    <td colspan="3" class="px-4 py-2 text-right text-gray-600">Subtotal</td>
                    <td class="px-4 py-2 text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="3" class="px-4 py-2 text-right font-semibold">Total</td>
                    <td class="px-4 py-2 text-right font-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="bg-white rounded shadow p-4 mb-4">
        <div class="flex justify-between items-center mb-2">
            <h2 class="font-semibold">Pembayaran</h2>
            @if($order->remainingAmount() > 0
                && !in_array($order->status, [\App\Models\Order::STATUS_CANCELLED]))
                <a href="{{ route('payments.create', $order) }}"
                   class="bg-blue-600 text-white text-sm px-3 py-1 rounded">
                    + Catat Pembayaran
                </a>
            @endif
        </div>
        <div class="grid grid-cols-3 gap-2 text-sm mb-3">
            <div>
                <div class="text-xs text-gray-500">Total</div>
                <div class="font-semibold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Dibayar</div>
                <div class="font-semibold text-green-700">Rp {{ number_format($order->paidAmount(), 0, ',', '.') }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Sisa</div>
                <div class="font-semibold {{ $order->remainingAmount() > 0 ? 'text-red-700' : 'text-gray-400' }}">
                    Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}
                </div>
            </div>
        </div>
        @if($order->payments->count() > 0)
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-1 text-left">No. Pembayaran</th>
                        <th class="px-2 py-1 text-left">Metode</th>
                        <th class="px-2 py-1 text-right">Nominal</th>
                        <th class="px-2 py-1 text-left">Waktu</th>
                        <th class="px-2 py-1 text-left">Kasir</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($order->payments as $p)
                    <tr class="border-t">
                        <td class="px-2 py-1 font-mono">{{ $p->payment_number }}</td>
                        <td class="px-2 py-1">{{ $p->paymentMethod->name }}</td>
                        <td class="px-2 py-1 text-right">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                        <td class="px-2 py-1">{{ $p->paid_at->format('d-m-Y H:i') }}</td>
                        <td class="px-2 py-1">{{ $p->receivedBy->name ?? '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="text-xs text-gray-500">Belum ada pembayaran.</div>
        @endif
    </div>
</div>
@endsection