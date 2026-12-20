@php
    $inputClass = 'mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine';
@endphp

<div>
    <label for="letter_number" class="block text-sm font-medium text-ink">
        No. Surat <span class="text-red-600">*</span>
    </label>

    <input type="text"
           id="letter_number"
           name="letter_number"
           value="{{ old('letter_number', $letter?->letter_number) }}"
           class="{{ $inputClass }}"
           required>

    @error('letter_number')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="received_date" class="block text-sm font-medium text-ink">
        Tanggal Diterima <span class="text-red-600">*</span>
    </label>

    <input type="date"
           id="received_date"
           name="received_date"
           value="{{ old('received_date', $letter?->received_date?->format('Y-m-d') ?? now()->toDateString()) }}"
           max="{{ now()->toDateString() }}"
           class="{{ $inputClass }}"
           required>

    @error('received_date')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="sender" class="block text-sm font-medium text-ink">
        Pengirim <span class="text-red-600">*</span>
    </label>

    <input type="text"
           id="sender"
           name="sender"
           value="{{ old('sender', $letter?->sender) }}"
           class="{{ $inputClass }}"
           required>

    @error('sender')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="subject" class="block text-sm font-medium text-ink">
        Perihal <span class="text-red-600">*</span>
    </label>

    <input type="text"
           id="subject"
           name="subject"
           value="{{ old('subject', $letter?->subject) }}"
           class="{{ $inputClass }}"
           required>

    @error('subject')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="category" class="block text-sm font-medium text-ink">
        Kategori <span class="text-red-600">*</span>
    </label>

    <input type="text"
           id="category"
           name="category"
           value="{{ old('category', $letter?->category) }}"
           list="category-list"
           class="{{ $inputClass }}"
           required>

    <datalist id="category-list">
        @foreach ($categories as $category)
            <option value="{{ $category }}"></option>
        @endforeach
    </datalist>

    @error('category')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="file" class="block text-sm font-medium text-ink">
        {{ $letter ? 'Ganti File Surat' : 'File Surat' }}
        @if (! $letter)
            <span class="text-red-600">*</span>
        @endif
    </label>

    @if ($letter)
        <p class="mt-1 text-xs text-ink-muted">
            File saat ini: {{ $letter->original_name }}
        </p>
    @endif

    <input type="file"
           id="file"
           name="file"
           accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.odt,.xls,.xlsx,.ods,.ppt,.pptx,.odp"
           class="mt-2 w-full text-sm text-ink"
           @required(! $letter)>

    <p class="mt-1 text-xs text-ink-muted">
        PDF, gambar, atau dokumen Office. Maksimal 5 MB.
    </p>

    @if ($letter)
        <p class="mt-1 text-xs text-ink-muted">
            Kosongkan jika file surat tetap digunakan.
        </p>
    @endif

    @error('file')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>