<?php

namespace App\Correspondencia\Http\Controllers;

use App\Correspondencia\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class RouteSheetController extends Controller
{
    public function print(Request $request, Document $document): View
    {
        $this->authorizeAccess($request, $document);
        $document->load(['type', 'office.institution', 'creator', 'routeSheet.identifiers', 'derivations.target.office', 'derivations.creator', 'externalCorrespondence']);
        abort_unless($document->routeSheet && $document->derivations->isNotEmpty(), 404, 'La hoja de ruta todavía no tiene derivaciones para imprimir.');

        $fingerprint = $this->fingerprint($document);
        $verificationUrl = URL::signedRoute('correspondencia.route-sheets.verify', ['document' => $document, 'fingerprint' => $fingerprint]);
        $qrSvg = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(180)->margin(1)->errorCorrection('H')->generate($verificationUrl);

        return view('correspondencia.documents.route-sheet-print', compact('document', 'qrSvg', 'verificationUrl', 'fingerprint'));
    }

    public function verify(Request $request, Document $document): View
    {
        $document->load(['type', 'office.institution', 'routeSheet.identifiers']);
        $isAuthentic = $document->routeSheet
            && hash_equals($this->fingerprint($document), (string) $request->query('fingerprint'));

        return view('correspondencia.documents.route-sheet-verify', compact('document', 'isAuthentic'));
    }

    private function fingerprint(Document $document): string
    {
        $payload = implode('|', [$document->id, $document->cite, $document->routeSheet?->route_number, $document->created_at?->toIso8601String()]);

        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    private function authorizeAccess(Request $request, Document $document): void
    {
        $user = $request->user();
        abort_unless($user->is_admin || $document->created_by === $user->id || $document->derivations()->where('derived_to', $user->id)->exists(), 403);
    }
}
