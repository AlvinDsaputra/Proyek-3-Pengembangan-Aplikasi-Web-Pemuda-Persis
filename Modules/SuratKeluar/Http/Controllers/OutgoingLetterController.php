<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SuratKeluar\Http\Requests\OutgoingLetterRequest;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterNumberSequence;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;

class OutgoingLetterController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OutgoingLetter::class);

        $query = OutgoingLetter::with(['letterType', 'letterTemplate', 'createdBy'])
            ->forUser($request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn ($q) => $q->where('subject', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('surat-keluar.draf.index', [
            'letters' => $query,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', OutgoingLetter::class);

        $letterTypes        = LetterType::active()->orderBy('name')->get();
        $destinationCodes   = LetterDestinationCode::active()->orderBy('code')->get();

        return view('surat-keluar.draf.create', compact('letterTypes', 'destinationCodes'));
    }

    public function store(OutgoingLetterRequest $request): RedirectResponse
    {
        $this->authorize('create', OutgoingLetter::class);

        $period = OrganizationalPeriod::active();
        abort_unless($period !== null, 422, 'Belum ada periode kepengurusan aktif.');

        $data = $request->validated();
        $data['organizational_period_id'] = $period->id;
        $data['created_by']               = $request->user()->id;
        $data['status']                   = 'draft';
        $data['attachment']               = $data['attachment'] ?? '-';
        $data['variables_data']           = $this->buildVariablesData($request->templateInput(), $data, $request->user());

        $letter = OutgoingLetter::create($data);

        return redirect()
            ->route('surat-keluar.draf.show', $letter)
            ->with('success', 'Draft surat berhasil disimpan.');
    }

    public function show(OutgoingLetter $draf): View
    {
        $this->authorize('view', $draf);

        $draf->load(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy']);

        $variableDefs = LetterVariable::whereIn('key', array_keys($draf->variables_data ?? []))
            ->get()
            ->keyBy('key');

        return view('surat-keluar.draf.show', ['letter' => $draf, 'variableDefs' => $variableDefs]);
    }

    public function edit(OutgoingLetter $draf): View
    {
        $this->authorize('update', $draf);

        $letterTypes      = LetterType::active()->orderBy('name')->get();
        $destinationCodes = LetterDestinationCode::active()->orderBy('code')->get();

        return view('surat-keluar.draf.edit', [
            'letter'           => $draf,
            'letterTypes'      => $letterTypes,
            'destinationCodes' => $destinationCodes,
        ]);
    }

    public function update(OutgoingLetterRequest $request, OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('update', $draf);

        $data = $request->validated();
        $data['attachment']     = $data['attachment'] ?? '-';
        $data['variables_data'] = $this->buildVariablesData($request->templateInput(), $data, $request->user());

        // Surat yang dikembalikan untuk revisi sudah memiliki nomor
        if (! empty($draf->variables_data['nomor_surat'])) {
            $data['variables_data']['nomor_surat'] = $draf->variables_data['nomor_surat'];
        }

        $draf->update($data);

        return redirect()
            ->route('surat-keluar.draf.show', $draf)
            ->with('success', 'Draft surat berhasil diperbarui.');
    }

    public function destroy(OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('delete', $draf);

        $draf->delete();

        return redirect()
            ->route('surat-keluar.draf.index')
            ->with('success', 'Draft surat berhasil dihapus.');
    }

    public function submit(OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('submit', $draf);

        $period = $draf->organizationalPeriod;
        $year   = $draf->letter_date->year;

        $seq    = LetterNumberSequence::nextNumber($period->id, $year);

        // Format: [seq]/[letterType.code]/[PC_code]/[month_roman]/[year]
        // example: 001/SK/PD-BDG/XII/2026
        $letterNumber = $this->formatLetterNumber($seq, $draf, $year);

        // Set nomor_surat in variables_data
        $vars = $draf->variables_data ?? [];
        $vars['nomor_surat'] = $letterNumber;

        $draf->update([
            'sequence_number' => $seq,
            'letter_number'   => $letterNumber,
            'status'          => 'pending_approval',
            'submitted_at'    => now(),
            'variables_data'  => $vars,
        ]);

        return redirect()
            ->route('surat-keluar.draf.show', $draf)
            ->with('success', 'Surat berhasil diajukan untuk persetujuan.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** Nilai variabel sumber "system" dan "form" (lihat Master Variabel) + isian template dari Sekretaris. */
    private function buildVariablesData(array $templateInput, array $data, $user): array
    {
        $date = \Carbon\Carbon::parse($data['letter_date']);

        $auto = [
            'tanggal_masehi'   => $date->locale('id')->translatedFormat('j F Y'),
            'tanggal_hijriyah' => $this->toHijriDate($date),
            'nama_ketua'       => $this->getOfficerName($user, 'ketua'),
            'npa_ketua'        => $this->getOfficerNpa($user, 'ketua'),
            'nama_sekretaris'  => $user->name,
            'npa_sekretaris'   => $user->npa ?? '',
            'perihal'          => $data['subject'],
            'kepada'           => $data['recipient_name'],
            'lampiran'         => $data['attachment'],
        ];

        return array_merge($templateInput, $auto);
    }

    private function toHijriDate(\Carbon\Carbon $date): string
    {
        // Use PHP intl IntlCalendar if available, otherwise simple calculation
        if (class_exists('\IntlCalendar')) {
            try {
                $cal = \IntlCalendar::createInstance(null, '@calendar=islamic-civil');
                $cal->setTime($date->getTimestamp() * 1000);

                $months = [
                    1 => 'Muharram', 2 => 'Safar', 3 => 'Rabiul Awal',
                    4 => 'Rabiul Akhir', 5 => 'Jumadil Awal', 6 => 'Jumadil Akhir',
                    7 => 'Rajab', 8 => 'Syaban', 9 => 'Ramadan',
                    10 => 'Syawal', 11 => 'Dzulqaidah', 12 => 'Dzulhijjah',
                ];

                $day   = $cal->get(\IntlCalendar::FIELD_DAY_OF_MONTH);
                $month = $cal->get(\IntlCalendar::FIELD_MONTH) + 1;
                $year  = $cal->get(\IntlCalendar::FIELD_YEAR);

                return "{$day} {$months[$month]} {$year} H";
            } catch (\Throwable) {
                // fall through to simple calculation
            }
        }

        // Simple Gregorian-to-Hijri approximation (Kuwaiti algorithm)
        [$jd] = $this->gregToJD($date->year, $date->month, $date->day);
        [$hY, $hM, $hD] = $this->jdToHijri($jd);

        $months = [
            1 => 'Muharram', 2 => 'Safar', 3 => 'Rabiul Awal',
            4 => 'Rabiul Akhir', 5 => 'Jumadil Awal', 6 => 'Jumadil Akhir',
            7 => 'Rajab', 8 => 'Syaban', 9 => 'Ramadan',
            10 => 'Syawal', 11 => 'Dzulqaidah', 12 => 'Dzulhijjah',
        ];

        return "{$hD} {$months[$hM]} {$hY} H";
    }

    private function gregToJD(int $y, int $m, int $d): array
    {
        $a = (int) ((14 - $m) / 12);
        $year = $y + 4800 - $a;
        $month = $m + 12 * $a - 3;
        $jdn = $d + (int) ((153 * $month + 2) / 5) + 365 * $year
            + (int) ($year / 4) - (int) ($year / 100) + (int) ($year / 400) - 32045;
        return [$jdn];
    }

    private function jdToHijri(int $jd): array
    {
        $l = $jd - 1948440 + 10632;
        $n = (int) (($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = (int) ((10985 - $l) / 5316) * (int) ((50 * $l) / 17719)
            + (int) ($l / 5670) * (int) ((43 * $l) / 15238);
        $l = $l - (int) ((30 - $j) / 15) * (int) ((17719 * $j) / 50)
            - (int) ($j / 16) * (int) ((15238 * $j) / 43) + 29;
        $m = (int) ((24 * $l) / 709);
        $d = $l - (int) ((709 * $m) / 24);
        $y = 30 * $n + $j - 30;
        return [$y, $m, $d];
    }

    private function formatLetterNumber(int $seq, OutgoingLetter $letter, int $year): string
    {
        $seqFormatted = str_pad($seq, 3, '0', STR_PAD_LEFT);
        $typeCode     = $letter->letterType->code ?? 'SK';

        $romanMonths  = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $month = $romanMonths[$letter->letter_date->month];

        // e.g. 001/SK/PD-BDG/XII/2026
        $pcCode = 'PD-BDG';

        return "{$seqFormatted}/{$typeCode}/{$pcCode}/{$month}/{$year}";
    }

    private function getOfficerName($currentUser, string $role): string
    {
        // Try to find user with the given role slug from the same period/organisation
        $officer = \App\Models\User::whereHas('roles', fn ($q) => $q->where('slug', $role))->first();
        return $officer?->name ?? '';
    }

    private function getOfficerNpa($currentUser, string $role): string
    {
        $officer = \App\Models\User::whereHas('roles', fn ($q) => $q->where('slug', $role))->first();
        return $officer?->npa ?? '';
    }
}
