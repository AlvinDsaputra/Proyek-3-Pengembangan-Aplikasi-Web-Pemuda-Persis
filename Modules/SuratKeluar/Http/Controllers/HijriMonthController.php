<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\SuratKeluar\Models\HijriMonth;
use Modules\SuratKeluar\Services\LetterDate;

/** Master Kalender Hijriah: awal bulan Hijriah yang dipakai pada tanggal surat. */
class HijriMonthController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', HijriMonth::class);

        $all = HijriMonth::orderBy('starts_on')->get()->values();
        $today = CarbonImmutable::today();
        $todayHijri = LetterDate::hijri($today);

        $years = $all->pluck('hijri_year')->unique()->values();
        $year = (int) $request->input('year', $todayHijri['estimated'] ? $years->last() : $todayHijri['year']);

        // Panjang bulan & rentang Masehi dihitung dari baris berikutnya
        $months = $all->map(function (HijriMonth $month, int $i) use ($all) {
            $next = $all->get($i + 1);
            $month->setAttribute('ends_on', $next?->starts_on->copy()->subDay());
            $month->setAttribute('days', $next ? (int) $month->starts_on->diffInDays($next->starts_on) : null);

            return $month;
        })->where('hijri_year', $year)->values();

        return view('surat-keluar.master.hijri-months.index', [
            'months'     => $months,
            'years'      => $years,
            'year'       => $year,
            'today'      => $today,
            'todayText'  => LetterDate::dayDateText($today),
            'todayHijri' => $todayHijri,
            'first'      => $all->first(),
            'last'       => $all->last(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', HijriMonth::class);

        [$year, $month, $suggested] = $this->nextMonth();

        return view('surat-keluar.master.hijri-months.create', compact('year', 'month', 'suggested'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', HijriMonth::class);

        [$year, $month] = $this->nextMonth();
        $data = $request->validate(['starts_on' => ['required', 'date_format:Y-m-d']], [], ['starts_on' => 'tanggal 1 bulan']);
        $startsOn = CarbonImmutable::parse($data['starts_on']);

        $previous = HijriMonth::orderByDesc('starts_on')->first();
        if ($previous) {
            $this->assertLength($previous, $startsOn);
        }

        HijriMonth::create(['hijri_year' => $year, 'hijri_month' => $month, 'starts_on' => $startsOn->toDateString()]);

        return redirect()
            ->route('surat-keluar.master.hijri-months.index', ['year' => $year])
            ->with('success', 'Bulan '.HijriMonth::MONTH_NAMES[$month]." {$year} H berhasil ditambahkan.");
    }

    public function edit(HijriMonth $hijriMonth): View
    {
        $this->authorize('update', $hijriMonth);

        $previous = $hijriMonth->previous();
        $next = $hijriMonth->next();

        // Rentang yang menjaga bulan sebelumnya dan bulan ini tetap 29/30 hari
        $bounds = array_filter([
            'min' => array_filter([$previous?->starts_on->copy()->addDays(29), $next?->starts_on->copy()->subDays(30)]),
            'max' => array_filter([$previous?->starts_on->copy()->addDays(30), $next?->starts_on->copy()->subDays(29)]),
        ]);

        return view('surat-keluar.master.hijri-months.edit', [
            'month'    => $hijriMonth,
            'previous' => $previous,
            'next'     => $next,
            'min'      => isset($bounds['min']) ? max($bounds['min'])->toDateString() : null,
            'max'      => isset($bounds['max']) ? min($bounds['max'])->toDateString() : null,
        ]);
    }

    public function update(Request $request, HijriMonth $hijriMonth): RedirectResponse
    {
        $this->authorize('update', $hijriMonth);

        $data = $request->validate(['starts_on' => ['required', 'date_format:Y-m-d']], [], ['starts_on' => 'tanggal 1 bulan']);
        $startsOn = CarbonImmutable::parse($data['starts_on']);

        // Koreksi hanya boleh menggeser awal bulan selama bulan sebelum & sesudahnya tetap 29/30 hari
        if ($previous = $hijriMonth->previous()) {
            $this->assertLength($previous, $startsOn);
        }
        if ($next = $hijriMonth->next()) {
            $this->assertLength($hijriMonth, $next->starts_on, $startsOn);
        }

        $hijriMonth->update(['starts_on' => $startsOn->toDateString()]);

        return redirect()
            ->route('surat-keluar.master.hijri-months.index', ['year' => $hijriMonth->hijri_year])
            ->with('success', "Awal bulan {$hijriMonth->monthName()} {$hijriMonth->hijri_year} H diperbarui.");
    }

    /** @return array{0: int, 1: int, 2: ?string} tahun, bulan, dan usulan tanggal (30 hari setelah awal bulan terakhir) */
    private function nextMonth(): array
    {
        $last = HijriMonth::orderByDesc('starts_on')->first();
        if (! $last) {
            $today = LetterDate::hijri(CarbonImmutable::today());

            return [$today['year'], $today['month'], null];
        }

        $month = $last->hijri_month === 12 ? 1 : $last->hijri_month + 1;
        $year = $last->hijri_month === 12 ? $last->hijri_year + 1 : $last->hijri_year;

        return [$year, $month, $last->starts_on->copy()->addDays(30)->toDateString()];
    }

    /** Bulan Hijriah selalu 29 atau 30 hari. */
    private function assertLength(HijriMonth $month, $nextStart, ?CarbonImmutable $monthStart = null): void
    {
        $start = $monthStart ?? CarbonImmutable::parse($month->starts_on);
        $days = (int) $start->diffInDays(CarbonImmutable::parse($nextStart), false);

        if ($days < 29 || $days > 30) {
            throw ValidationException::withMessages([
                'starts_on' => "Tanggal ini membuat bulan {$month->monthName()} {$month->hijri_year} H berjumlah {$days} hari. Bulan Hijriah harus 29 atau 30 hari.",
            ]);
        }
    }
}
