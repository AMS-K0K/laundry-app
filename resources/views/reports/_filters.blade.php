<form method="GET" class="bg-white p-3 rounded shadow mb-4 flex flex-wrap gap-2 items-end text-sm">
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
    @if(($isOwner ?? false) && !empty($branches) && count($branches) > 0 && ($showBranchFilter ?? true))
        <div>
            <label class="block text-xs text-gray-500">Cabang</label>
            <select name="branch_id" class="border-gray-300 rounded px-2 py-1">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <button class="bg-slate-700 text-white px-3 py-1 rounded">Terapkan</button>
    <a href="{{ url()->current() }}" class="text-xs text-gray-500 underline self-center">Reset</a>
</form>