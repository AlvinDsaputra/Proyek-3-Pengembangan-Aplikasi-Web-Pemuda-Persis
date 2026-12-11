<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Modules\SuratKeluar\Http\Requests\LetterApprovalLogRequest;
use Modules\SuratKeluar\Models\LetterApprovalLog;

class LetterApprovalLogController extends Controller
{
    public function index(LetterApprovalLogRequest $request): View
    {
        $filters = $request->validated();

        $logs = LetterApprovalLog::query()
            ->with([
                'outgoingLetter:id,letter_number,subject,submitted_at,status',
                'user:id,name,npa',
            ])
            ->when(! empty($filters['date_from']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['date_to']))
            ->when(! empty($filters['action']), fn (Builder $q) => $q->where('action', $filters['action']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $term = trim((string) $filters['search']);
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('notes', 'like', "%{$term}%")
                        ->orWhereHas('outgoingLetter', function (Builder $letterQuery) use ($term): void {
                            $letterQuery->where('letter_number', 'like', "%{$term}%")
                                ->orWhere('subject', 'like', "%{$term}%");
                        })
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('surat-keluar.approval-logs.index', [
            'logs'         => $logs,
            'actionLabels' => LetterApprovalLog::ACTION_LABELS,
        ]);
    }
}
