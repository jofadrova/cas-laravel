<?php

use App\Correspondencia\Http\Controllers\Admin\DocumentTypeController;
use App\Correspondencia\Http\Controllers\Admin\InstitutionController;
use App\Correspondencia\Http\Controllers\Admin\OfficeController;
use App\Correspondencia\Http\Controllers\Admin\AuditController;
use App\Correspondencia\Http\Controllers\Admin\SystemSettingController;
use App\Correspondencia\Http\Controllers\DashboardController;
use App\Correspondencia\Http\Controllers\DocumentController;
use App\Correspondencia\Http\Controllers\DocumentArchiveController;
use App\Correspondencia\Http\Controllers\DocumentDerivationController;
use App\Correspondencia\Http\Controllers\ExternalCorrespondenceController;
use App\Correspondencia\Http\Controllers\ReportController;
use App\Correspondencia\Http\Controllers\AdvancedSearchController;
use App\Correspondencia\Http\Controllers\RouteSheetController;
use App\Correspondencia\Http\Controllers\AlertController;
use App\Correspondencia\Http\Controllers\DigitalFileController;
use App\Correspondencia\Http\Controllers\ProfileController;
use App\Correspondencia\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/verificar/hoja-ruta/{document}', [RouteSheetController::class, 'verify'])->middleware('signed')->name('route-sheets.verify');


Route::middleware(['auth', \App\Correspondencia\Http\Middleware\ResolveCorrespondenciaUser::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/buscar', AdvancedSearchController::class)->name('search');
    Route::get('/seguimiento', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/seguimiento/{document}', [TrackingController::class, 'show'])->name('tracking.show');
    Route::post('/seguimiento/{document}/identificadores', [TrackingController::class, 'storeIdentifier'])->name('tracking.identifiers.store');
    Route::delete('/seguimiento/{document}/identificadores/{identifier}', [TrackingController::class, 'destroyIdentifier'])->name('tracking.identifiers.destroy');
    Route::get('/archivos-digitales', [DigitalFileController::class, 'index'])->name('digital-files.index');
    Route::get('/alertas', AlertController::class)->name('alerts.index');
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/perfil/destinatarios', [ProfileController::class, 'addRecipient'])->name('profile.recipients.store');
    Route::delete('/perfil/destinatarios/{recipient}', [ProfileController::class, 'removeRecipient'])->name('profile.recipients.destroy');

    Route::get('/bandeja/entrada', [DocumentDerivationController::class, 'inbox'])->name('inbox');
    Route::get('/bandeja/pendientes', [DocumentDerivationController::class, 'pending'])->name('pending');
    Route::get('/bandeja/enviados', [DocumentDerivationController::class, 'sent'])->name('sent');
    Route::get('/archivo', [DocumentArchiveController::class, 'index'])->name('archive');
    Route::post('/archivo/documentos/{document}', [DocumentArchiveController::class, 'store'])->name('archive.store');
    Route::patch('/archivo/{archive}/desarchivar', [DocumentArchiveController::class, 'restore'])->name('archive.restore');
    Route::patch('/archivo/{archive}/carpeta', [DocumentArchiveController::class, 'move'])->name('archive.move');
    Route::post('/archivo/carpetas', [DocumentArchiveController::class, 'storeFolder'])->name('archive.folders.store');
    Route::patch('/archivo/carpetas/{folder}', [DocumentArchiveController::class, 'updateFolder'])->name('archive.folders.update');
    Route::delete('/archivo/carpetas/{folder}', [DocumentArchiveController::class, 'destroyFolder'])->name('archive.folders.destroy');
    Route::post('/archivo/relaciones', [DocumentArchiveController::class, 'relate'])->name('archive.relationships.store');
    Route::delete('/archivo/relaciones/{relationship}', [DocumentArchiveController::class, 'unrelate'])->name('archive.relationships.destroy');
    Route::get('/documentos/nuevo', [DocumentController::class, 'create'])->name('documents.create');
    Route::get('/documentos', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documentos', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documentos/{document}/elaborar', [DocumentController::class, 'compose'])->name('documents.compose');
    Route::put('/documentos/{document}/elaborar', [DocumentController::class, 'saveComposition'])->name('documents.compose.update');
    Route::get('/documentos/{document}/datos/editar', [DocumentController::class, 'editMetadata'])->name('documents.metadata.edit');
    Route::put('/documentos/{document}/datos', [DocumentController::class, 'updateMetadata'])->name('documents.metadata.update');
    Route::get('/documentos/{document}/word', [DocumentController::class, 'word'])->name('documents.word');
    Route::get('/documentos/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('/documentos/{document}/hoja-ruta/imprimir', [RouteSheetController::class, 'print'])->name('documents.route-sheet.print');
    Route::post('/documentos/{document}/archivos', [DocumentController::class, 'upload'])->name('documents.files.store');
    Route::get('/documentos/{document}/archivos/{file}', [DocumentController::class, 'download'])->whereNumber('file')->name('documents.files.download');
    Route::post('/documentos/{document}/derivaciones', [DocumentDerivationController::class, 'store'])->name('documents.derivations.store');
    Route::post('/documentos/{document}/derivaciones/{derivation}/recibir', [DocumentDerivationController::class, 'receive'])->name('documents.derivations.receive');
    Route::post('/documentos/{document}/derivaciones/{derivation}/atender', [DocumentDerivationController::class, 'attend'])->name('documents.derivations.attend');
    Route::patch('/documentos/{document}/derivaciones/{derivation}/respuesta', [DocumentDerivationController::class, 'respond'])->name('documents.derivations.respond');
    Route::post('/documentos/{document}/derivaciones/{derivation}/concluir', [DocumentDerivationController::class, 'conclude'])->name('documents.derivations.conclude');
    Route::delete('/documentos/{document}/derivaciones/{derivation}', [DocumentDerivationController::class, 'cancel'])->name('documents.derivations.cancel');

    Route::middleware('can:correspondencia.manage-external-correspondence')->prefix('ventanilla')->name('external.')->group(function (): void {
        Route::get('/', [ExternalCorrespondenceController::class, 'index'])->name('index');
        Route::get('/recepcionar', [ExternalCorrespondenceController::class, 'create'])->name('create');
        Route::post('/recepcionar', [ExternalCorrespondenceController::class, 'store'])->name('store');
        Route::get('/pendientes', [ExternalCorrespondenceController::class, 'pending'])->name('pending');
        Route::get('/recibidos', [ExternalCorrespondenceController::class, 'received'])->name('received');
        Route::get('/enviados', [ExternalCorrespondenceController::class, 'sent'])->name('sent');
        Route::get('/{external}', [ExternalCorrespondenceController::class, 'show'])->name('show');
        Route::get('/{external}/editar', [ExternalCorrespondenceController::class, 'edit'])->name('edit');
        Route::put('/{external}', [ExternalCorrespondenceController::class, 'update'])->name('update');
        Route::post('/{external}/despachar', [ExternalCorrespondenceController::class, 'dispatch'])->name('dispatch');
    });

    Route::middleware('can:correspondencia.view-reports')->prefix('reportes')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/documentos', [ReportController::class, 'documents'])->name('documents');
        Route::get('/recibidos', [ReportController::class, 'received'])->name('received');
        Route::get('/enviados', [ReportController::class, 'sent'])->name('sent');
        Route::get('/pendientes-usuarios', [ReportController::class, 'pendingUsers'])->name('pending-users');
        Route::get('/pendientes-oficinas', [ReportController::class, 'pendingOffices'])->name('pending-offices');
        Route::get('/movimientos', [ReportController::class, 'movements'])->name('movements');
        Route::get('/hojas-ruta', [ReportController::class, 'routeSheets'])->name('route-sheets');
        Route::get('/general', [ReportController::class, 'general'])->name('general');
        Route::get('/personalizado', [ReportController::class, 'custom'])->name('custom');
        Route::get('/bitacora', [ReportController::class, 'audit'])->name('audit');
        Route::get('/{report}/exportar', [ReportController::class, 'export'])->name('export');
        Route::get('/{report}/imprimir', [ReportController::class, 'print'])->name('print');
    });

    Route::middleware('can:correspondencia.access-admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', fn () => redirect()->route('dashboard'))->name('index');
        Route::get('usuarios', fn () => redirect()->route('usuarios.index'))->name('users.index');
        Route::resource('instituciones', InstitutionController::class)->parameters(['instituciones' => 'institution'])->names('institutions')->middleware('can:correspondencia.manage-institutions');
        Route::resource('tipos-documento', DocumentTypeController::class)->parameters(['tipos-documento' => 'document_type'])->names('document-types')->middleware('can:correspondencia.manage-document-types');
        Route::get('/organizacion', [OfficeController::class, 'organization'])->middleware('can:correspondencia.manage-offices')->name('organization');
        Route::get('instituciones/{institution}/organigrama', [OfficeController::class, 'organizationChart'])->middleware('can:correspondencia.manage-offices')->name('offices.chart');
        Route::resource('instituciones.oficinas', OfficeController::class)
            ->parameters(['instituciones' => 'institution', 'oficinas' => 'office'])
            ->scoped()
            ->middleware('can:correspondencia.manage-offices')
            ->names('offices');
        Route::get('/auditoria', [AuditController::class, 'index'])->name('audit');
        Route::get('/auditoria/exportar', [AuditController::class, 'export'])->name('audit.export');
        Route::get('/configuracion', [SystemSettingController::class, 'edit'])->name('settings');
        Route::put('/configuracion', [SystemSettingController::class, 'update'])->name('settings.update');
    });

});
