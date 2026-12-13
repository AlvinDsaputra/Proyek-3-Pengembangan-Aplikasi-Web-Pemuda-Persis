{{-- Butuh: $value, $min, $max (rentang yang menjaga panjang bulan tetap 29/30 hari) --}}
<div>
    <label for="starts_on" class="block text-sm font-medium text-ink">Tanggal 1 bulan (Masehi) <span class="text-red-600">*</span></label>
    <input type="date" id="starts_on" name="starts_on" value="{{ $value }}" required
           @if ($min) min="{{ $min }}" @endif
           @if ($max) max="{{ $max }}" @endif
           class="mt-1 w-full max-w-xs rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
    @if ($min && $max)
        <p class="mt-1 text-xs text-gray-500">
            @if ($min === $max)
                Hanya {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($min) }} yang menjaga bulan sebelum dan sesudahnya tetap 29/30 hari.
                Untuk menggeser lebih jauh, koreksi dulu bulan di sebelahnya.
            @else
                Pilihan: {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($min) }} s.d. {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($max) }},
                agar setiap bulan tetap 29 atau 30 hari.
            @endif
        </p>
    @endif
    @error('starts_on') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>
