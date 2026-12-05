@csrf
<div class="space-y-3">
    <div>
        <label class="block text-sm font-medium">Kode</label>
        <input type="text" name="code" required maxlength="30"
               value="{{ old('code', $method->code ?? '') }}" class="w-full border-gray-300 rounded">
        @error('code') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium">Nama</label>
        <input type="text" name="name" required maxlength="80"
               value="{{ old('name', $method->name ?? '') }}" class="w-full border-gray-300 rounded">
        @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="block text-sm font-medium">Tipe</label>
        <select name="type" required class="w-full border-gray-300 rounded">
            @foreach(\App\Models\PaymentMethod::TYPES as $t)
                <option value="{{ $t }}" @selected(old('type', $method->type ?? 'cash') === $t)>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Urutan</label>
        <input type="number" name="sort_order" min="0"
               value="{{ old('sort_order', $method->sort_order ?? 0) }}" class="w-full border-gray-300 rounded">
    </div>
    <label class="inline-flex items-center">
        <input type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $method->is_active ?? true)) class="rounded">
        <span class="ml-2 text-sm">Aktif</span>
    </label>
</div>