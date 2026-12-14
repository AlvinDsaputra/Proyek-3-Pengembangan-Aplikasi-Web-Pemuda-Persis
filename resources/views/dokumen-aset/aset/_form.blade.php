@php
    $aset = $aset ?? null;
    $inputClass = 'mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine';
@endphp

<div>
    <label for="inventory_number" class="block text-sm font-medium text-ink">Nomor Inventaris <span class="text-red-600">*</span></label>
    <input type="text" id="inventory_number" name="inventory_number" required maxlength="50"
           value="{{ old('inventory_number', $aset?->inventory_number) }}" placeholder="Contoh: INV-001"
           class="{{ $inputClass }}">
    @error('inventory_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="name" class="block text-sm font-medium text-ink">Nama Aset <span class="text-red-600">*</span></label>
    <input type="text" id="name" name="name" required maxlength="150"
           value="{{ old('name', $aset?->name) }}" placeholder="Contoh: Proyektor"
           class="{{ $inputClass }}">
    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="asset_type_id" class="block text-sm font-medium text-ink">Jenis Aset <span class="text-red-600">*</span></label>
        <select id="asset_type_id" name="asset_type_id" required class="{{ $inputClass }}">
            <option value="">-- Pilih jenis --</option>
            @foreach ($types as $type)
                <option value="{{ $type->id }}" @selected(old('asset_type_id', $aset?->asset_type_id) == $type->id)>{{ $type->name }}</option>
            @endforeach
        </select>
        @error('asset_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="asset_condition_id" class="block text-sm font-medium text-ink">Kondisi <span class="text-red-600">*</span></label>
        <select id="asset_condition_id" name="asset_condition_id" required class="{{ $inputClass }}">
            <option value="">-- Pilih kondisi --</option>
            @foreach ($conditions as $condition)
                <option value="{{ $condition->id }}" @selected(old('asset_condition_id', $aset?->asset_condition_id) == $condition->id)>{{ $condition->name }}</option>
            @endforeach
        </select>
        @error('asset_condition_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="acquired_at" class="block text-sm font-medium text-ink">Tanggal Perolehan <span class="text-red-600">*</span></label>
        <input type="date" id="acquired_at" name="acquired_at" required max="{{ now()->toDateString() }}"
               value="{{ old('acquired_at', $aset?->acquired_at?->format('Y-m-d')) }}"
               class="{{ $inputClass }}">
        @error('acquired_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="quantity" class="block text-sm font-medium text-ink">Jumlah <span class="text-xs font-normal text-ink-muted">(opsional)</span></label>
        <input type="number" id="quantity" name="quantity" min="0" step="1"
               value="{{ old('quantity', $aset?->quantity) }}" placeholder="Boleh dikosongkan atau 0"
               class="{{ $inputClass }}">
        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label for="description" class="block text-sm font-medium text-ink">Keterangan <span class="text-xs font-normal text-ink-muted">(opsional)</span></label>
    <textarea id="description" name="description" rows="3" maxlength="1000"
              placeholder="Contoh: satuan kg, sumber perolehan, atau penjelasan lain"
              class="{{ $inputClass }}">{{ old('description', $aset?->description) }}</textarea>
    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>
