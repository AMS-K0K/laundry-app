@extends('layouts.app')
@section('title', 'Buat Order Baru')

@section('content')
<div class="max-w-5xl mx-auto bg-white p-6 rounded shadow"
     x-data="orderForm({{ $servicesJson }}, {{ json_encode(array_values(old('items', []))) }})">

    <h1 class="text-xl font-bold mb-1">Buat Order Baru</h1>
    <p class="text-sm text-gray-600 mb-4">
        Cabang aktif: <strong>{{ $activeBranch->name }}</strong>
    </p>

    @if($errors->any())
        <div class="bg-red-100 border border-red-300 text-red-800 p-3 rounded mb-4 text-sm">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('orders.store') }}">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-6">
            <div>
                <label class="block text-sm font-medium">Pelanggan</label>
                <select name="customer_id" required class="w-full border-gray-300 rounded">
                    <option value="">-- pilih pelanggan --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>
                            {{ $c->name }} — {{ $c->phone }}
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">
                    Pelanggan baru?
                    <a href="{{ route('customers.create') }}" target="_blank" class="text-blue-600 underline">Tambah di sini</a>.
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium">Estimasi Selesai</label>
                <input type="datetime-local" name="estimated_completion_at"
                       value="{{ old('estimated_completion_at', $defaultEstimate) }}"
                       class="w-full border-gray-300 rounded">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium">Catatan Order (opsional)</label>
                <textarea name="notes" rows="2" class="w-full border-gray-300 rounded"
                          placeholder="Contoh: pisahkan pakaian putih">{{ old('notes') }}</textarea>
            </div>
        </div>

        <h2 class="font-semibold mb-2">Item</h2>
        <div class="overflow-x-auto border rounded">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-2 text-left w-72">Layanan</th>
                        <th class="px-2 py-2 text-right w-24">Qty</th>
                        <th class="px-2 py-2 text-left">Catatan Item</th>
                        <th class="px-2 py-2 text-right w-28">Harga</th>
                        <th class="px-2 py-2 text-right w-32">Subtotal</th>
                        <th class="w-16"></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, idx) in items" :key="item.uid">
                        <tr class="border-t align-top">
                            <td class="px-2 py-2">
                                <select x-model.number="item.service_id" @change="updateLine(item)"
                                        class="w-full border-gray-300 rounded">
                                    <option value="">-- pilih layanan --</option>
                                    <template x-for="s in services" :key="s.id">
                                        <option :value="s.id"
                                                :selected="s.id == item.service_id"
                                                x-text="s.name + ' (' + s.unit + ') — ' + formatRupiah(s.price) + '/' + s.unit">
                                        </option>
                                    </template>
                                </select>
                                <p class="text-xs text-gray-500 mt-1"
                                   x-show="selectedService(item)"
                                   x-text="minInfo(selectedService(item))"></p>
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="0.001" min="0"
                                       x-model.number="item.quantity" @input="updateLine(item)"
                                       class="w-full border-gray-300 rounded text-right">
                                <p class="text-xs text-gray-500 mt-1 text-right"
                                   x-text="selectedService(item)?.unit ?? ''"></p>
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" x-model="item.item_notes" maxlength="500"
                                       class="w-full border-gray-300 rounded" placeholder="Opsional">
                            </td>
                            <td class="px-2 py-2 text-right">
                                <span x-text="formatRupiah(item.unit_price)"></span>
                            </td>
                            <td class="px-2 py-2 text-right font-medium">
                                <span x-text="formatRupiah(item.subtotal)"></span>
                            </td>
                            <td class="px-2 py-2 text-center">
                                <button type="button" @click="removeItem(idx)"
                                        :disabled="items.length === 1"
                                        class="text-red-600 disabled:text-gray-300">✕</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="mt-3 flex justify-between items-center">
            <button type="button" @click="addItem()"
                    class="text-sm px-3 py-1 border rounded hover:bg-gray-50">
                + Tambah Item
            </button>
            <div class="text-right">
                <div class="text-sm text-gray-600">Total</div>
                <div class="text-2xl font-bold" x-text="formatRupiah(grandTotal)"></div>
            </div>
        </div>

        {{-- Harga tidak dikirim. Server menghitung sendiri. --}}
        <template x-for="(item, idx) in items" :key="'hidden-' + item.uid">
            <div>
                <input type="hidden" :name="`items[${idx}][service_id]`" :value="item.service_id">
                <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                <input type="hidden" :name="`items[${idx}][item_notes]`" :value="item.item_notes">
            </div>
        </template>

        <div class="mt-6 flex gap-2">
            <button class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">
                Simpan Order
            </button>
            <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded text-sm border">Batal</a>
        </div>
    </form>
</div>

<script>
function orderForm(services, oldItems) {
    const rows = oldItems.length ? oldItems : [{}];

    return {
        services: services,
        nextUid: rows.length + 1,
        items: rows.map((row, i) => ({
            uid: i + 1,
            service_id: row.service_id ? Number(row.service_id) : '',
            quantity: oldItems.length ? Number(row.quantity) : 1,
            item_notes: row.item_notes ?? '',
            unit_price: 0,
            subtotal: 0,
        })),
        init() {
            this.items.forEach(item => this.updateLine(item));
        },
        get grandTotal() {
            return this.items.reduce((sum, i) => sum + (Number(i.subtotal) || 0), 0);
        },
        selectedService(item) {
            return this.services.find(s => Number(s.id) === Number(item.service_id)) || null;
        },
        minInfo(s) {
            if (!s) return '';
            return `Min ${Number(s.minimum_quantity)} ${s.unit} · step ${Number(s.quantity_step)}`;
        },
        addItem() {
            this.items.push({
                uid: this.nextUid++,
                service_id: '',
                quantity: 1,
                item_notes: '',
                unit_price: 0,
                subtotal: 0,
            });
        },
        removeItem(index) {
            if (this.items.length === 1) return;
            this.items.splice(index, 1);
        },
        updateLine(item) {
            const s = this.selectedService(item);
            item.unit_price = s ? Number(s.price) || 0 : 0;
            item.subtotal = Math.round(item.unit_price * (Number(item.quantity) || 0));
        },
        formatRupiah(v) {
            return 'Rp ' + (Number(v) || 0).toLocaleString('id-ID');
        },
    };
}
</script>
@endsection