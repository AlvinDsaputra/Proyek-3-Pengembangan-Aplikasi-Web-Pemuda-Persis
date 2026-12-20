@props(['name', 'value' => ''])

@php
    $initial = trim((string) $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $initial)) {
        $initial = \Carbon\CarbonImmutable::parse($initial)->format('d/m/Y');
    }
    $parts = array_pad(explode('/', $initial), 3, '');
    $day = preg_match('/^\d{1,2}$/', $parts[0]) ? str_pad($parts[0], 2, '0', STR_PAD_LEFT) : '';
    $month = preg_match('/^\d{1,2}$/', $parts[1]) ? str_pad($parts[1], 2, '0', STR_PAD_LEFT) : '';
    $year = preg_match('/^\d{4}$/', $parts[2]) ? $parts[2] : '';
    $iso = ($day !== '' && $month !== '' && $year !== '') ? "{$year}-{$month}-{$day}" : '';
@endphp

<div
    class="flex flex-wrap items-center gap-1.5"
    x-data="{
        day: '{{ $day }}',
        month: '{{ $month }}',
        year: '{{ $year }}',
        get iso() {
            return this.day.length === 2 && this.month.length === 2 && this.year.length === 4
                ? `${this.year}-${this.month}-${this.day}` : '';
        },
        get formatted() {
            return this.iso ? `${this.day}/${this.month}/${this.year}` : '';
        },
        digits(value, max) {
            return value.replace(/\D/g, '').slice(0, max);
        },
        handleInput(part, event) {
            const max = part === 'year' ? 4 : 2;
            this[part] = this.digits(event.target.value, max);
            event.target.value = this[part];
            if (part === 'day' && this.day.length === 2) {
                this.$refs.month.focus();
            }
            if (part === 'month' && this.month.length === 2) {
                this.$refs.year.focus();
            }
        },
        padOnBlur(part) {
            if (this[part].length === 1) {
                this[part] = this[part].padStart(2, '0');
            }
        },
        focusPrevious(part, event) {
            if (event.key !== 'Backspace' || event.target.value !== '') {
                return;
            }
            if (part === 'month') {
                this.$refs.day.focus();
            }
            if (part === 'year') {
                this.$refs.month.focus();
            }
        },
        pasteDate(event) {
            const text = (event.clipboardData || window.clipboardData).getData('text').trim();
            const match = text.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
            if (! match) {
                return;
            }
            event.preventDefault();
            this.day = match[1].padStart(2, '0');
            this.month = match[2].padStart(2, '0');
            this.year = match[3];
            this.$refs.year.focus();
        },
        fillFromIso(value) {
            if (! value) {
                this.day = '';
                this.month = '';
                this.year = '';
                return;
            }
            const [year, month, day] = value.split('-');
            this.day = day ?? '';
            this.month = month ?? '';
            this.year = year ?? '';
        },
        openPicker() {
            const picker = this.$refs.picker;
            if (! picker) {
                return;
            }
            picker.value = this.iso;
            if (typeof picker.showPicker === 'function') {
                picker.showPicker();
            } else {
                picker.focus();
                picker.click();
            }
        }
    }"
>
    <input
        id="{{ $name }}_day"
        type="text"
        inputmode="numeric"
        maxlength="2"
        placeholder="DD"
        aria-label="Tanggal (DD)"
        x-ref="day"
        :value="day"
        @input="handleInput('day', $event)"
        @blur="padOnBlur('day')"
        @keydown.backspace="focusPrevious('day', $event)"
        @paste="pasteDate($event)"
        class="h-11 w-14 rounded-xl border border-stone-line bg-white px-2 text-center text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
    >
    <span class="text-ink-muted" aria-hidden="true">/</span>
    <input
        id="{{ $name }}_month"
        type="text"
        inputmode="numeric"
        maxlength="2"
        placeholder="MM"
        aria-label="Bulan (MM)"
        x-ref="month"
        :value="month"
        @input="handleInput('month', $event)"
        @blur="padOnBlur('month')"
        @keydown.backspace="focusPrevious('month', $event)"
        @paste="pasteDate($event)"
        class="h-11 w-14 rounded-xl border border-stone-line bg-white px-2 text-center text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
    >
    <span class="text-ink-muted" aria-hidden="true">/</span>
    <input
        id="{{ $name }}_year"
        type="text"
        inputmode="numeric"
        maxlength="4"
        placeholder="YYYY"
        aria-label="Tahun (YYYY)"
        x-ref="year"
        :value="year"
        @input="handleInput('year', $event)"
        @keydown.backspace="focusPrevious('year', $event)"
        @paste="pasteDate($event)"
        class="h-11 w-20 rounded-xl border border-stone-line bg-white px-2 text-center text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
    >
    <button
        type="button"
        @click="openPicker()"
        aria-label="Buka kalender"
        title="Pilih tanggal dari kalender"
        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-stone-line bg-white text-ink hover:bg-stone-soft focus:outline-none focus:ring-2 focus:ring-brand/20"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="4.5" width="18" height="16" rx="2" />
            <path stroke-linecap="round" d="M8 3v3M16 3v3M3 9.5h18" />
        </svg>
    </button>
    <input
        x-ref="picker"
        type="date"
        value="{{ $iso }}"
        tabindex="-1"
        aria-hidden="true"
        autocomplete="off"
        class="sr-only"
        @change="fillFromIso($event.target.value)"
    >
    <input type="hidden" name="{{ $name }}" value="{{ $iso ? $initial : '' }}" :value="formatted">
</div>
