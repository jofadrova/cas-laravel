<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentType;
use App\Correspondencia\Models\Office;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdvancedSearchController extends Controller
{
    private const DOCUMENT_STATUSES = ['draft', 'composed', 'routed'];
    private const DERIVATION_STATUSES = ['sent', 'pending', 'in_progress', 'responded', 'concluded', 'forwarded', 'archived', 'cancelled'];

    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'cite' => ['nullable', 'string', 'max:300'],
            'route' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:300'],
            'person' => ['nullable', 'string', 'max:200'],
            'content' => ['nullable', 'string', 'max:300'],
            'origin_office_id' => ['nullable', 'integer', 'exists:correspondencia.offices,id'],
            'target_office_id' => ['nullable', 'integer', 'exists:correspondencia.offices,id'],
            'document_type_id' => ['nullable', 'integer', 'exists:correspondencia.document_types,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_merge(self::DOCUMENT_STATUSES, self::DERIVATION_STATUSES))],
            'archive_scope' => ['nullable', 'in:all,active,archived'],
        ]);
        $user = $request->user();
        $accessBase = Document::query();
        if (! $user->is_admin) {
            $accessBase->where(function (Builder $query) use ($user): void {
                $query->where('created_by', $user->id)
                    ->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('derived_to', $user->id))
                    ->orWhereHas('responseOrigin', fn (Builder $origin) => $origin->where('created_by', $user->id))
                    ->orWhereHas('archives', fn (Builder $archives) => $archives->where('user_id', $user->id)->whereNull('unarchived_at'));
            });
        }

        $scope = $filters['archive_scope'] ?? 'all';
        $archiveConstraint = fn ($archives) => $archives->where('user_id', $user->id)->whereNull('unarchived_at');
        $query = (clone $accessBase)
            ->with(['type', 'office', 'creator', 'recipient.office', 'routeSheet.identifiers', 'externalCorrespondence', 'derivations' => fn ($derivations) => $derivations->latest(), 'archives' => $archiveConstraint])
            ->when($scope === 'active', fn (Builder $documents) => $documents->whereDoesntHave('archives', $archiveConstraint))
            ->when($scope === 'archived', fn (Builder $documents) => $documents->whereHas('archives', $archiveConstraint))
            ->when($filters['cite'] ?? null, fn (Builder $documents, string $value) => $documents->where(fn (Builder $nested) => $nested->where('cite', 'like', '%'.$value.'%')->orWhereHas('externalCorrespondence', fn (Builder $external) => $external->where('external_cite', 'like', '%'.$value.'%'))))
            ->when($filters['route'] ?? null, fn (Builder $documents, string $value) => $documents->whereHas('routeSheet', fn (Builder $routes) => $routes->where(fn (Builder $route) => $route->where('route_number', 'like', '%'.$value.'%')->orWhereHas('identifiers', fn (Builder $ids) => $ids->where('identifier', 'like', '%'.$value.'%')))))
            ->when($filters['reference'] ?? null, fn (Builder $documents, string $value) => $documents->where('reference', 'like', '%'.$value.'%'))
            ->when($filters['content'] ?? null, fn (Builder $documents, string $value) => $documents->where('content_html', 'like', '%'.$value.'%'))
            ->when($filters['person'] ?? null, function (Builder $documents, string $value): void {
                $documents->where(function (Builder $nested) use ($value): void {
                    $nested->where('recipient_name', 'like', '%'.$value.'%')
                        ->orWhereHas('creator', fn (Builder $users) => $users->where('name', 'like', '%'.$value.'%'))
                        ->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('sender_name', 'like', '%'.$value.'%')->orWhere('recipient_name', 'like', '%'.$value.'%'))
                        ->orWhereHas('externalCorrespondence', fn (Builder $external) => $external->where('sender_name', 'like', '%'.$value.'%')->orWhere('sender_organization', 'like', '%'.$value.'%'));
                });
            })
            ->when($filters['origin_office_id'] ?? null, function (Builder $documents, int|string $office): void {
                $documents->where(fn (Builder $nested) => $nested->where('office_id', $office)->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('source_office_id', $office)));
            })
            ->when($filters['target_office_id'] ?? null, function (Builder $documents, int|string $office): void {
                $documents->where(fn (Builder $nested) => $nested->whereHas('recipient', fn (Builder $users) => $users->where('office_id', $office))->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('target_office_id', $office)));
            })
            ->when($filters['document_type_id'] ?? null, fn (Builder $documents, int|string $type) => $documents->where('document_type_id', $type))
            ->when($filters['from'] ?? null, fn (Builder $documents, string $date) => $documents->whereDate('document_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $documents, string $date) => $documents->whereDate('document_date', '<=', $date))
            ->when($filters['status'] ?? null, function (Builder $documents, string $status) use ($archiveConstraint): void {
                if (in_array($status, self::DOCUMENT_STATUSES, true)) {
                    $documents->where('status', $status);
                } elseif ($status === 'archived') {
                    $documents->where(fn (Builder $nested) => $nested->whereHas('archives', $archiveConstraint)->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('status', 'archived')));
                } else {
                    $documents->whereHas('derivations', fn (Builder $derivations) => $derivations->where('status', $status));
                }
            })
            ->when($filters['q'] ?? null, function (Builder $documents, string $value): void {
                $documents->where(function (Builder $nested) use ($value): void {
                    $nested->where('cite', 'like', '%'.$value.'%')
                        ->orWhere('reference', 'like', '%'.$value.'%')
                        ->orWhere('recipient_name', 'like', '%'.$value.'%')
                        ->orWhere('content_html', 'like', '%'.$value.'%')
                        ->orWhereHas('routeSheet', fn (Builder $routes) => $routes->where(fn (Builder $route) => $route->where('route_number', 'like', '%'.$value.'%')->orWhereHas('identifiers', fn (Builder $ids) => $ids->where('identifier', 'like', '%'.$value.'%'))))
                        ->orWhereHas('creator', fn (Builder $users) => $users->where('name', 'like', '%'.$value.'%'))
                        ->orWhereHas('derivations', fn (Builder $derivations) => $derivations->where('sender_name', 'like', '%'.$value.'%')->orWhere('recipient_name', 'like', '%'.$value.'%')->orWhere('sender_office_name', 'like', '%'.$value.'%')->orWhere('recipient_office_name', 'like', '%'.$value.'%'))
                        ->orWhereHas('externalCorrespondence', fn (Builder $external) => $external->where('external_cite', 'like', '%'.$value.'%')->orWhere('sender_name', 'like', '%'.$value.'%')->orWhere('sender_organization', 'like', '%'.$value.'%')->orWhere('origin', 'like', '%'.$value.'%'));
                });
            });

        $metrics = [
            'accessible' => (clone $accessBase)->count(),
            'active' => (clone $accessBase)->whereDoesntHave('archives', $archiveConstraint)->count(),
            'archived' => (clone $accessBase)->whereHas('archives', $archiveConstraint)->count(),
            'with_route' => (clone $accessBase)->whereHas('routeSheet')->count(),
        ];
        $documents = $query->latest('document_date')->latest('id')->paginate(20)->withQueryString();
        $documents->through(function (Document $document): Document {
            $document->setAttribute('search_excerpt', Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $document->content_html)))), 240));
            return $document;
        });

        return view('correspondencia.search.index', [
            'documents' => $documents,
            'filters' => $filters,
            'metrics' => $metrics,
            'types' => DocumentType::query()->where('active', true)->orderBy('name')->get(),
            'offices' => Office::query()->orderBy('name')->get(),
            'documentStatuses' => ['draft' => 'Borrador', 'composed' => 'Elaborado', 'routed' => 'Derivado'],
            'derivationStatuses' => ['sent' => 'Enviado', 'pending' => 'Pendiente', 'in_progress' => 'En atención', 'responded' => 'Respondido', 'concluded' => 'Concluido', 'forwarded' => 'Derivado nuevamente', 'archived' => 'Archivado', 'cancelled' => 'Cancelado'],
        ]);
    }
}
