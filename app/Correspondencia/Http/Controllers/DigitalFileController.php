<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\DocumentFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DigitalFileController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'kind' => ['nullable', 'in:pdf,image'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $user = $request->user();
        $base = DocumentFile::query()->whereHas('document', function (Builder $documents) use ($user): void {
            if (! $user->is_admin) $documents->where(fn (Builder $scope) => $scope->where('created_by', $user->id)->orWhereHas('derivations', fn (Builder $moves) => $moves->where(fn (Builder $parties) => $parties->where('created_by', $user->id)->orWhere('derived_to', $user->id)))->orWhereHas('archives', fn (Builder $archives) => $archives->where('user_id', $user->id)));
        });
        $files = (clone $base)->with(['document.type', 'document.routeSheet', 'uploader'])
            ->when($filters['kind'] ?? null, fn (Builder $q, string $kind) => $kind === 'pdf' ? $q->where('mime_type', 'application/pdf') : $q->where('mime_type', 'like', 'image/%'))
            ->when($filters['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->where(fn (Builder $nested) => $nested->where('original_name', 'like', '%'.$search.'%')->orWhereHas('document', fn (Builder $documents) => $documents->where('cite', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')->orWhereHas('routeSheet', fn (Builder $routes) => $routes->where('route_number', 'like', '%'.$search.'%')))))
            ->latest()->paginate(24)->withQueryString();
        $metrics = ['total' => (clone $base)->count(), 'pdf' => (clone $base)->where('mime_type', 'application/pdf')->count(), 'images' => (clone $base)->where('mime_type', 'like', 'image/%')->count(), 'size' => (int) (clone $base)->sum('size')];
        return view('correspondencia.digital-files.index', compact('files', 'filters', 'metrics'));
    }
}
