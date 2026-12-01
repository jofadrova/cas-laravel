<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\Document;
use App\Correspondencia\Models\DocumentArchive;
use App\Correspondencia\Models\DocumentDerivation;
use App\Correspondencia\Models\DocumentFolder;
use App\Correspondencia\Models\DocumentRelationship;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'folder' => ['nullable', 'string', 'max:30'],
        ]);
        $userId = $request->user()->id;
        $folderFilter = $filters['folder'] ?? null;

        if ($folderFilter && $folderFilter !== 'unfiled') {
            abort_unless(ctype_digit($folderFilter), 404);
            DocumentFolder::query()->where('user_id', $userId)->findOrFail((int) $folderFilter);
        }

        $base = DocumentArchive::query()->where('user_id', $userId)->whereNull('unarchived_at');
        $counts = [
            'total' => (clone $base)->count(),
            'unfiled' => (clone $base)->whereNull('document_folder_id')->count(),
            'folders' => DocumentFolder::query()->where('user_id', $userId)->count(),
            'grouped' => DocumentRelationship::query()->where('user_id', $userId)->count(),
        ];

        $archives = $base
            ->with(['folder', 'derivation', 'document.type', 'document.routeSheet', 'document.creator.office'])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('document', fn (Builder $documents) => $documents
                    ->where('cite', 'like', '%'.$search.'%')
                    ->orWhere('reference', 'like', '%'.$search.'%')
                    ->orWhere('recipient_name', 'like', '%'.$search.'%'));
            })
            ->when($folderFilter === 'unfiled', fn (Builder $query) => $query->whereNull('document_folder_id'))
            ->when($folderFilter && $folderFilter !== 'unfiled', fn (Builder $query) => $query->where('document_folder_id', (int) $folderFilter))
            ->latest('archived_at')
            ->paginate(15)
            ->withQueryString();

        $folders = DocumentFolder::query()->where('user_id', $userId)
            ->withCount(['archives as active_archives_count' => fn (Builder $query) => $query->whereNull('unarchived_at')])
            ->orderBy('name')->get();
        $archivedDocuments = Document::query()
            ->whereHas('archives', fn (Builder $query) => $query->where('user_id', $userId)->whereNull('unarchived_at'))
            ->orderBy('cite')->get(['id', 'cite', 'reference']);
        $relationships = DocumentRelationship::query()->where('user_id', $userId)->with(['parent:id,cite', 'child:id,cite'])->get();

        return view('correspondencia.archive.index', [
            'archives' => $archives,
            'folders' => $folders,
            'archivedDocuments' => $archivedDocuments,
            'relationByChild' => $relationships->keyBy('child_document_id'),
            'childrenByParent' => $relationships->groupBy('parent_document_id'),
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request, Document $document): RedirectResponse
    {
        $validated = $request->validate([
            'folder_id' => ['nullable', 'integer'],
            'derivation_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $folder = $this->ownedFolder($user->id, $validated['folder_id'] ?? null);
        $requestedDerivation = isset($validated['derivation_id'])
            ? DocumentDerivation::query()->where('document_id', $document->id)->findOrFail($validated['derivation_id'])
            : null;
        $derivation = $requestedDerivation ?: $document->derivations()
            ->where('derived_to', $user->id)->where('status', 'concluded')->latest()->first();

        abort_unless($user->is_admin || $document->created_by === $user->id || ($derivation && $derivation->derived_to === $user->id), 403);
        if ($requestedDerivation && ($requestedDerivation->derived_to !== $user->id || $requestedDerivation->status !== 'concluded')) {
            throw ValidationException::withMessages(['archive' => 'Solo puede archivar una derivación concluida y asignada a su cuenta.']);
        }

        DB::connection('correspondencia')->transaction(function () use ($user, $document, $folder, $derivation): void {
            $existing = DocumentArchive::query()->where('user_id', $user->id)->where('document_id', $document->id)->lockForUpdate()->first();
            if ($existing && $existing->unarchived_at === null) {
                throw ValidationException::withMessages(['archive' => 'El documento ya se encuentra en su archivo.']);
            }

            if ($derivation) {
                $lockedDerivation = DocumentDerivation::query()->whereKey($derivation->id)->lockForUpdate()->firstOrFail();
                if ($lockedDerivation->derived_to !== $user->id || $lockedDerivation->status !== 'concluded') {
                    throw ValidationException::withMessages(['archive' => 'La derivación debe estar concluida antes de archivarse.']);
                }
                $lockedDerivation->update(['status' => 'archived']);
            }

            DocumentArchive::query()->updateOrCreate(
                ['user_id' => $user->id, 'document_id' => $document->id],
                ['document_folder_id' => $folder?->id, 'document_derivation_id' => $derivation?->id, 'previous_derivation_status' => $derivation?->status, 'archived_at' => now(), 'unarchived_at' => null],
            );
        }, 3);

        $this->audit($request, $document, 'document_archived', ['folder' => $folder?->name, 'derivation_id' => $derivation?->id]);

        return redirect()->route('correspondencia.archive')->with('success', $derivation
            ? 'Documento concluido archivado correctamente.'
            : 'Documento archivado correctamente.');
    }

    public function restore(Request $request, DocumentArchive $archive): RedirectResponse
    {
        $this->authorizeArchive($request, $archive);

        DB::connection('correspondencia')->transaction(function () use ($archive, $request): void {
            $locked = DocumentArchive::query()->whereKey($archive->id)->lockForUpdate()->firstOrFail();
            if ($locked->unarchived_at !== null) {
                throw ValidationException::withMessages(['archive' => 'El documento ya fue desarchivado.']);
            }
            if ($locked->document_derivation_id) {
                DocumentDerivation::query()->whereKey($locked->document_derivation_id)->where('status', 'archived')->update(['status' => $locked->previous_derivation_status ?: 'concluded']);
            }
            DocumentRelationship::query()->where('user_id', $request->user()->id)
                ->where(fn (Builder $query) => $query->where('parent_document_id', $locked->document_id)->orWhere('child_document_id', $locked->document_id))
                ->delete();
            $locked->update(['unarchived_at' => now()]);
        }, 3);

        $this->audit($request, $archive->document, 'document_restored', ['archive_id' => $archive->id]);

        return redirect()->route('correspondencia.archive')->with('success', 'Documento desarchivado. Si provenía de una derivación, volvió al estado Concluido.');
    }

    public function move(Request $request, DocumentArchive $archive): RedirectResponse
    {
        $this->authorizeArchive($request, $archive);
        abort_if($archive->unarchived_at !== null, 404);
        $validated = $request->validate(['folder_id' => ['nullable', 'integer']]);
        $folder = $this->ownedFolder($request->user()->id, $validated['folder_id'] ?? null);
        $archive->update(['document_folder_id' => $folder?->id]);

        return back()->with('success', 'Documento movido correctamente.');
    }

    public function storeFolder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('correspondencia.document_folders')->where('user_id', $request->user()->id)],
        ]);
        $request->user()->documentFolders()->create($validated);

        return back()->with('success', 'Carpeta creada correctamente.');
    }

    public function updateFolder(Request $request, DocumentFolder $folder): RedirectResponse
    {
        $this->authorizeFolder($request, $folder);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('correspondencia.document_folders')->where('user_id', $request->user()->id)->ignore($folder->id)],
        ]);
        $folder->update($validated);

        return back()->with('success', 'Carpeta actualizada correctamente.');
    }

    public function destroyFolder(Request $request, DocumentFolder $folder): RedirectResponse
    {
        $this->authorizeFolder($request, $folder);
        $folder->delete();

        return redirect()->route('correspondencia.archive')->with('success', 'Carpeta eliminada. Sus documentos quedaron sin carpeta.');
    }

    public function relate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_document_id' => ['required', 'integer', 'different:child_document_id'],
            'child_document_id' => ['required', 'integer'],
        ]);
        $userId = $request->user()->id;
        $documentIds = [(int) $validated['parent_document_id'], (int) $validated['child_document_id']];
        $activeCount = DocumentArchive::query()->where('user_id', $userId)->whereNull('unarchived_at')->whereIn('document_id', $documentIds)->distinct()->count('document_id');
        abort_unless($activeCount === 2, 403, 'Solo puede agrupar documentos de su archivo activo.');
        $this->ensureNoCycle($userId, $documentIds[0], $documentIds[1]);

        DocumentRelationship::query()->updateOrCreate(
            ['user_id' => $userId, 'child_document_id' => $documentIds[1]],
            ['parent_document_id' => $documentIds[0]],
        );

        return back()->with('success', 'Documento incorporado al expediente principal.');
    }

    public function unrelate(Request $request, DocumentRelationship $relationship): RedirectResponse
    {
        abort_unless($relationship->user_id === $request->user()->id, 403);
        $relationship->delete();

        return back()->with('success', 'Documento separado del expediente.');
    }

    private function ownedFolder(int $userId, int|string|null $folderId): ?DocumentFolder
    {
        return $folderId ? DocumentFolder::query()->where('user_id', $userId)->findOrFail((int) $folderId) : null;
    }

    private function authorizeArchive(Request $request, DocumentArchive $archive): void
    {
        abort_unless($archive->user_id === $request->user()->id, 403);
    }

    private function authorizeFolder(Request $request, DocumentFolder $folder): void
    {
        abort_unless($folder->user_id === $request->user()->id, 403);
    }

    private function ensureNoCycle(int $userId, int $parentId, int $childId): void
    {
        $cursor = $parentId;
        $visited = [];
        while ($cursor) {
            if ($cursor === $childId) {
                throw ValidationException::withMessages(['relationship' => 'La relación crearía un ciclo dentro del expediente.']);
            }
            if (isset($visited[$cursor])) {
                throw ValidationException::withMessages(['relationship' => 'El expediente actual contiene una relación circular que debe corregirse.']);
            }
            $visited[$cursor] = true;
            $cursor = (int) (DocumentRelationship::query()->where('user_id', $userId)->where('child_document_id', $cursor)->value('parent_document_id') ?: 0);
        }
    }

    private function audit(Request $request, Document $document, string $action, array $changes = []): void
    {
        DB::connection('correspondencia')->table('audit_logs')->insert(['actor_id' => $request->user()->id, 'document_id' => $document->id, 'action' => $action, 'changes' => $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null, 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
