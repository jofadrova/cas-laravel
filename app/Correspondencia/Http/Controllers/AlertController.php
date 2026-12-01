<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\SystemSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'priority' => ['nullable', 'in:urgent,overdue,due_soon,normal']]);
        $days = max(1, SystemSetting::integer('deadline_warning_days', 3));
        $base = DocumentDerivation::query()->where('derived_to', $request->user()->id)->whereIn('status', ['sent', 'pending', 'in_progress']);
        $counts = [
            'total' => (clone $base)->count(),
            'urgent' => (clone $base)->where('urgent', true)->count(),
            'overdue' => (clone $base)->whereDate('response_due_at', '<', today())->count(),
            'due_soon' => (clone $base)->whereBetween('response_due_at', [today(), today()->addDays($days)])->count(),
        ];
        $alerts = $base->with(['document.type', 'document.routeSheet'])
            ->when($filters['priority'] ?? null, function (Builder $q, string $priority) use ($days): void {
                match ($priority) {
                    'urgent' => $q->where('urgent', true),
                    'overdue' => $q->whereDate('response_due_at', '<', today()),
                    'due_soon' => $q->whereBetween('response_due_at', [today(), today()->addDays($days)]),
                    'normal' => $q->where('urgent', false)->where(fn (Builder $n) => $n->whereNull('response_due_at')->orWhereDate('response_due_at', '>', today()->addDays($days))),
                };
            })
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->whereHas('document', fn (Builder $documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')))
            ->orderByRaw('CASE WHEN response_due_at IS NULL THEN 1 ELSE 0 END')->orderBy('response_due_at')->paginate(20)->withQueryString();
        return view('correspondencia.alerts.index', compact('alerts', 'counts', 'filters', 'days'));
    }
}
