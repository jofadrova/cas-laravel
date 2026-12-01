<?php

use App\Http\Controllers\AmortizacionCapitalController;
use App\Http\Controllers\CertificadoAporteArchivoController;
use App\Http\Controllers\CertificadoAporteSeparacionController;
use App\Http\Controllers\ContaCuentaController;
use App\Http\Controllers\EnvioMensualController;
use App\Http\Controllers\CertificadoAporteOtroArchivoController;
use App\Http\Controllers\FvsArchivoController;
use App\Http\Controllers\FvsComparacionController;
use App\Http\Controllers\FvsOtroArchivoController;
use App\Http\Controllers\LoteArchivoController;
use App\Http\Controllers\LoteMensualController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PrestamoArchivoController;
use App\Http\Controllers\PrestamoConciliacionController;
use App\Http\Controllers\PrestamoController;
use App\Http\Controllers\PrestamoOtroArchivoController;
use App\Http\Controllers\PrestamoReporteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProyeccionPrestamoController;
use App\Http\Controllers\RefinanciamientoController;
use App\Http\Controllers\ReprogramacionPrestamoController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SocioController;
use App\Http\Controllers\SocioInformacionController;
use App\Http\Controllers\SocioReporteController;
use App\Http\Controllers\TipoPrestamoController;
use App\Http\Controllers\UsuarioController;
use App\Services\ExchangeRateService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/dashboard');
    }

    return redirect('/login');
});
/*
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');
*/
Route::get('/dashboard', function (ExchangeRateService $exchangeRateService) {

    return view('dashboard', [
        'exchangeRate' => $exchangeRateService->getLatest(),
        'monthlyAverage' => $exchangeRateService->getMonthlyAverages(),
        'history' => $exchangeRateService->getHistory(),

    ]);

})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // ///////////// recien agregados
    // Route::resource('usuarios', UsuarioController::class);
    Route::resource('usuarios', UsuarioController::class)->middleware('permission:usuarios.ver');
    Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');
    Route::patch('/usuarios/{usuario}/password', [UsuarioController::class, 'resetPassword'])->name('usuarios.password');
    // Route::resource('roles',RoleController::class);
    Route::resource('roles', RoleController::class)->middleware('permission:roles.ver');
    Route::get('/roles/{role}/usuarios', [RoleController::class, 'usuarios'])->name('roles.usuarios');
    Route::post('/roles/{role}/usuarios', [RoleController::class, 'guardarUsuarios'])->name('roles.guardarUsuarios');
    Route::get('/roles/{role}/permisos', [RoleController::class, 'permisos'])->name('roles.permisos');
    Route::post('/roles/{role}/permisos', [RoleController::class, 'guardarPermisos'])->name('roles.guardarPermisos');
    Route::resource('permisos', PermissionController::class)->middleware('permission:permisos.ver');
    /*
    |--------------------------------------------------------------------------
    | SOCIOS
    |--------------------------------------------------------------------------
    */
    Route::get('/socios/buscar', [SocioController::class, 'buscar'])->name('socios.buscar');
    Route::get('/socios/validar-ci', [SocioController::class, 'validarCi'])->name('socios.validar-ci')->middleware('permission:socios.ver');
    Route::get('/socios/validar-papeleta', [SocioController::class, 'validarPapeleta'])->name('socios.validar-papeleta')->middleware('permission:socios.ver');
    Route::resource('socios', SocioController::class)->middleware('permission:socios.ver');
    Route::get('/socios-informacion', [SocioInformacionController::class, 'index'])->name('socios.informacion')->middleware('permission:socios.informacion');
    Route::get('/socios-reportes', [SocioReporteController::class, 'index'])->name('socios.reportes')->middleware('permission:socios.reportes');
    Route::patch('/socios/{socio}/estado', [SocioController::class, 'cambiarEstado'])->name('socios.estado');
    Route::get('/socios/{socio}/kardex', [SocioController::class, 'kardex'])->name('socios.kardex');
    Route::get('/socios/{socio}/revincular', [SocioController::class, 'revincular'])->name('socios.revincular');

    Route::prefix('contabilidad')->name('contabilidad.')->group(function () {
        Route::get('gestiones/{gestion}/cierre', [\App\Http\Controllers\ContaCierreController::class, 'show'])->middleware('permission:contabilidad.cierres.ver')->name('cierres.show');
        Route::post('gestiones/{gestion}/cierre', [\App\Http\Controllers\ContaCierreController::class, 'store'])->middleware(['permission:contabilidad.cierres.ver', 'permission:contabilidad.cierres.ejecutar'])->name('cierres.store');
        foreach (['balance-general', 'resultados'] as $estado) {
            Route::get('estados/'.$estado, [\App\Http\Controllers\ContaEstadoFinancieroController::class, 'index'])
                ->defaults('estado', $estado)->middleware('permission:contabilidad.estados.'.$estado)->name('estados.'.$estado);
        }
        foreach (['diario', 'mayor', 'auxiliares', 'balance'] as $libro) {
            Route::get('libros/'.$libro, [\App\Http\Controllers\ContaLibroController::class, 'index'])
                ->defaults('libro', $libro)->middleware('permission:contabilidad.libros.'.$libro)->name('libros.'.$libro);
        }
        Route::get('integracion', [\App\Http\Controllers\ContaIntegracionController::class, 'index'])->middleware('permission:contabilidad.integracion.ver')->name('integracion.index');
        Route::get('integracion/configuracion', [\App\Http\Controllers\ContaIntegracionController::class, 'configuracion'])->middleware('permission:contabilidad.integracion.configurar')->name('integracion.configuracion');
        Route::put('integracion/configuracion', [\App\Http\Controllers\ContaIntegracionController::class, 'guardarConfiguracion'])->middleware('permission:contabilidad.integracion.configurar')->name('integracion.guardar');
        Route::post('integracion/generar', [\App\Http\Controllers\ContaIntegracionController::class, 'generar'])->middleware(['permission:contabilidad.integracion.generar', 'permission:contabilidad.comprobantes.ver'])->name('integracion.generar');
        Route::get('gestiones/{gestion}/apertura', [\App\Http\Controllers\ContaComprobanteController::class, 'apertura'])->middleware('permission:contabilidad.comprobantes.editar')->name('gestiones.apertura');
        Route::get('comprobantes', [\App\Http\Controllers\ContaComprobanteController::class, 'index'])->middleware('permission:contabilidad.comprobantes.ver')->name('comprobantes.index');
        Route::get('comprobantes/create', [\App\Http\Controllers\ContaComprobanteController::class, 'create'])->middleware('permission:contabilidad.comprobantes.editar')->name('comprobantes.create');
        Route::post('comprobantes', [\App\Http\Controllers\ContaComprobanteController::class, 'store'])->middleware('permission:contabilidad.comprobantes.editar')->name('comprobantes.store');
        Route::get('comprobantes/{comprobante}/edit', [\App\Http\Controllers\ContaComprobanteController::class, 'edit'])->middleware('permission:contabilidad.comprobantes.editar')->name('comprobantes.edit');
        Route::put('comprobantes/{comprobante}', [\App\Http\Controllers\ContaComprobanteController::class, 'update'])->middleware('permission:contabilidad.comprobantes.editar')->name('comprobantes.update');
        Route::get('comprobantes/{comprobante}', [\App\Http\Controllers\ContaComprobanteController::class, 'show'])->middleware('permission:contabilidad.comprobantes.ver')->name('comprobantes.show');
        Route::post('comprobantes/{comprobante}/contabilizar', [\App\Http\Controllers\ContaComprobanteController::class, 'contabilizar'])->middleware('permission:contabilidad.comprobantes.contabilizar')->name('comprobantes.contabilizar');
        Route::post('comprobantes/{comprobante}/revertir', [\App\Http\Controllers\ContaComprobanteController::class, 'revertir'])->middleware('permission:contabilidad.comprobantes.revertir')->name('comprobantes.revertir');
        Route::get('gestiones', [\App\Http\Controllers\ContaGestionController::class, 'index'])->name('gestiones.index');
        Route::post('gestiones', [\App\Http\Controllers\ContaGestionController::class, 'store'])->name('gestiones.store');
        Route::get('gestiones/{gestion}', [\App\Http\Controllers\ContaGestionController::class, 'show'])->name('gestiones.show');
        Route::patch('gestiones/{gestion}/periodos/{periodo}', [\App\Http\Controllers\ContaGestionController::class, 'estado'])->name('gestiones.periodos.estado');
        Route::get('cuentas', [ContaCuentaController::class, 'index'])->name('cuentas.index');
        Route::get('cuentas/create', [ContaCuentaController::class, 'create'])->name('cuentas.create');
        Route::post('cuentas', [ContaCuentaController::class, 'store'])->name('cuentas.store');
        Route::get('cuentas/{cuenta}/edit', [ContaCuentaController::class, 'edit'])->name('cuentas.edit');
        Route::put('cuentas/{cuenta}', [ContaCuentaController::class, 'update'])->name('cuentas.update');
        Route::patch('cuentas/{cuenta}/estado', [ContaCuentaController::class, 'estado'])->name('cuentas.estado');
    });

    /*
    |--------------------------------------------------------------------------
    | PRESTAMOS
    |--------------------------------------------------------------------------
    */
    /*
|--------------------------------------------------------------------------
| PRESTAMOS
|--------------------------------------------------------------------------
*/
    Route::prefix('prestamos')->name('prestamos.')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Catálogos
        |--------------------------------------------------------------------------
        */
        Route::get('/tipos', [TipoPrestamoController::class, 'index'])->name('tipos.index');
        Route::get('/tipos/create', [TipoPrestamoController::class, 'create'])->name('tipos.create');
        Route::post('/tipos', [TipoPrestamoController::class, 'store'])->name('tipos.store');
        Route::get('/tipos/{tasa}/edit', [TipoPrestamoController::class, 'edit'])->name('tipos.edit');
        Route::put('/tipos/{tasa}', [TipoPrestamoController::class, 'update'])->name('tipos.update');
        Route::patch('/tipos/{tasa}/estado', [TipoPrestamoController::class, 'estado'])->name('tipos.estado');

        /*
        |--------------------------------------------------------------------------
        | Reportes
        |--------------------------------------------------------------------------
        */
        Route::prefix('reportes')->name('reportes.')->group(function () {
            Route::get('/', [PrestamoReporteController::class, 'index'])->name('index');
            Route::get('/tipos-prestamo', [PrestamoReporteController::class, 'tiposPrestamo'])->name('tipos-prestamo');
        });

        /*
        |--------------------------------------------------------------------------
        | Consultas y procesos
        |--------------------------------------------------------------------------
        */

        Route::post('/validar-solicitud', [PrestamoController::class, 'validarSolicitud'])
            ->name('validarSolicitud');

        Route::post('/simular', [PrestamoController::class, 'simular'])
            ->name('simular');

        Route::get('/proyeccion', [ProyeccionPrestamoController::class, 'index'])
            ->name('proyeccion');
        Route::post('/proyeccion/calcular', [ProyeccionPrestamoController::class, 'calcular'])
            ->name('proyeccion.calcular');
        Route::post('/proyeccion/reporte', [ProyeccionPrestamoController::class, 'reporte'])
            ->name('proyeccion.reporte');

        Route::get('/depositos', [PrestamoController::class, 'depositos'])
            ->name('depositos');

        Route::get('tipo-cambio/{fecha}', [PrestamoController::class, 'buscarTipoCambio'])->name('tipo-cambio');

        /*
        |--------------------------------------------------------------------------
        | CRUD de Préstamos
        |--------------------------------------------------------------------------
        */
        Route::get('/', [PrestamoController::class, 'index'])->name('index');
        Route::get('/create', [PrestamoController::class, 'create'])->name('create');
        Route::post('/', [PrestamoController::class, 'store'])->name('store');

        /*
        |--------------------------------------------------------------------------
        | Rutas con parámetros (SIEMPRE AL FINAL)
        |--------------------------------------------------------------------------
        */

        Route::get('/{prestamo}/edit', [PrestamoController::class, 'edit'])->name('edit');

        Route::put('/{prestamo}', [PrestamoController::class, 'update'])->name('update');
        Route::get('/{prestamo}/reporte', [PrestamoController::class, 'reporte'])->name('reporte');

        Route::get('/{prestamo}/detalle', [PrestamoController::class, 'detalle'])->name('detalle');
        Route::get('/{prestamo}/detalle/pdf', [PrestamoController::class, 'detallePdf'])->name('detalle.pdf');
        Route::patch('/{prestamo}/bloquear-edicion', [PrestamoController::class, 'bloquearEdicion'])->name('bloquear-edicion');
        Route::patch('/{prestamo}/habilitar-edicion', [PrestamoController::class, 'habilitarEdicion'])->name('habilitar-edicion');
        Route::get('/{prestamo}/garantes', [PrestamoController::class, 'garantes'])->name('garantes');
        Route::patch('/{prestamo}/garantes', [PrestamoController::class, 'actualizarGarantes'])->name('garantes.update');
        Route::get('garantes/{historial}/pdf', [PrestamoController::class, 'pdfCambioGarantes'])->name('garantes.pdf');

        Route::get('/{prestamo}', [PrestamoController::class, 'show'])->name('show');

        Route::get('{prestamo}/pagos', [PagoController::class, 'index'])->name('pagos');
        Route::post('{prestamo}/pagos', [PagoController::class, 'store'])->name('pagos.store');
        Route::post('{prestamo}/pagos/total', [PagoController::class, 'storeTotal'])->name('pagos.total.store');
        Route::get('{prestamo}/pagos/reporte', [PagoController::class, 'reporte'])->name('pagos.reporte');
        Route::get('{prestamo}/pagos/reporte/pdf', [PagoController::class, 'reportePdf'])->name('pagos.reporte.pdf');
        Route::get('{prestamo}/amortizacion-capital', [AmortizacionCapitalController::class, 'create'])->name('amortizacion-capital');
        Route::post('{prestamo}/amortizacion-capital', [AmortizacionCapitalController::class, 'store'])->name('amortizacion-capital.store');
        Route::get('{prestamo}/refinanciamiento', [RefinanciamientoController::class, 'create'])->name('refinanciamiento');
        Route::post('{prestamo}/refinanciamiento', [RefinanciamientoController::class, 'store'])->name('refinanciamiento.store');
        Route::get('{prestamo}/reprogramacion', [ReprogramacionPrestamoController::class, 'create'])->name('reprogramacion');
        Route::post('{prestamo}/reprogramacion', [ReprogramacionPrestamoController::class, 'store'])->name('reprogramacion.store');

    });

    /*
    |--------------------------------------------------------------------------
    | PROCESAMIENTO MENSUAL
    |--------------------------------------------------------------------------
    */
    Route::prefix('procesamiento-mensual')
        ->name('procesamiento-mensual.')
        ->group(function () {
            Route::get(
                'envios-mensuales',
                [EnvioMensualController::class, 'index']
            )->name('envios-mensuales.index');

            Route::get('envios-mensuales/crear', [EnvioMensualController::class, 'create'])
                ->name('envios-mensuales.create');
            Route::post('envios-mensuales', [EnvioMensualController::class, 'store'])
                ->name('envios-mensuales.store');
            Route::post(
                'envios-mensuales/{envioMensual}/prestamos/generar',
                [EnvioMensualController::class, 'generarPrestamos']
            )->name('envios-mensuales.prestamos.generar');
            Route::get(
                'envios-mensuales/{envioMensual}/prestamos/descargar',
                [EnvioMensualController::class, 'descargarPrestamos']
            )->name('envios-mensuales.prestamos.descargar');
            Route::get(
                'envios-mensuales/{envioMensual}/garantes/descargar',
                [EnvioMensualController::class, 'descargarGarantes']
            )->name('envios-mensuales.garantes.descargar');
            Route::get('envios-mensuales/{envioMensual}', [EnvioMensualController::class, 'show'])
                ->name('envios-mensuales.show');
            Route::post(
                'envios-mensuales/{envioMensual}/marcar-enviado',
                [EnvioMensualController::class, 'marcarEnviado']
            )->name('envios-mensuales.marcar-enviado');

            Route::get(
                'lotes/{lote}/archivos',
                [LoteArchivoController::class, 'index']
            )->name('lotes.archivos.index');

            Route::post(
                'lotes/{lote}/archivos/prestamos',
                [PrestamoArchivoController::class, 'store']
            )->name('lotes.archivos.prestamos.store');

            Route::delete(
                'lotes/{lote}/archivos/prestamos',
                [PrestamoArchivoController::class, 'limpiar']
            )->name('lotes.archivos.prestamos.limpiar');

            Route::get(
                'lotes/{lote}/archivos/prestamos/conciliacion',
                [PrestamoConciliacionController::class, 'index']
            )->name('lotes.archivos.prestamos.conciliacion.index');

            Route::post(
                'lotes/{lote}/archivos/prestamos/conciliacion',
                [PrestamoConciliacionController::class, 'comparar']
            )->name('lotes.archivos.prestamos.conciliacion.comparar');

            Route::post(
                'lotes/{lote}/archivos/prestamos/conciliacion/pagar',
                [PrestamoConciliacionController::class, 'pagar']
            )->name('lotes.archivos.prestamos.conciliacion.pagar');

            Route::get(
                'lotes/{lote}/archivos/prestamos/conciliacion/resumen-pago',
                [PrestamoConciliacionController::class, 'resumen']
            )->name('lotes.archivos.prestamos.conciliacion.resumen');

            Route::post(
                'lotes/{lote}/archivos/prestamos/otros/previsualizar',
                [PrestamoOtroArchivoController::class, 'previsualizar']
            )->name('lotes.archivos.prestamos.otros.preview');

            Route::post(
                'lotes/{lote}/archivos/prestamos/otros',
                [PrestamoOtroArchivoController::class, 'store']
            )->name('lotes.archivos.prestamos.otros.store');

            Route::delete(
                'lotes/{lote}/archivos/prestamos/otros',
                [PrestamoOtroArchivoController::class, 'limpiar']
            )->name('lotes.archivos.prestamos.otros.limpiar');

            Route::get(
                'lotes/{lote}/fvs',
                [FvsArchivoController::class, 'index']
            )->name('lotes.fvs.index');

            Route::post(
                'lotes/{lote}/fvs',
                [FvsArchivoController::class, 'store']
            )->name('lotes.fvs.store');

            Route::delete(
                'lotes/{lote}/fvs',
                [FvsArchivoController::class, 'limpiar']
            )->name('lotes.fvs.limpiar');

            Route::get(
                'lotes/{lote}/fvs/comparacion',
                [FvsComparacionController::class, 'index']
            )->name('lotes.fvs.comparacion.index');

            Route::post(
                'lotes/{lote}/fvs/comparacion',
                [FvsComparacionController::class, 'comparar']
            )->name('lotes.fvs.comparacion.comparar');

            Route::post(
                'lotes/{lote}/fvs/comparacion/finalizar',
                [FvsComparacionController::class, 'finalizar']
            )->name('lotes.fvs.comparacion.finalizar');

            Route::post(
                'lotes/{lote}/fvs/otros/previsualizar',
                [FvsOtroArchivoController::class, 'previsualizar']
            )->name('lotes.fvs.otros.preview');

            Route::post(
                'lotes/{lote}/fvs/otros',
                [FvsOtroArchivoController::class, 'store']
            )->name('lotes.fvs.otros.store');

            Route::delete(
                'lotes/{lote}/fvs/otros',
                [FvsOtroArchivoController::class, 'limpiar']
            )->name('lotes.fvs.otros.limpiar');

            Route::get(
                'lotes/{lote}/certificados',
                [CertificadoAporteArchivoController::class, 'index']
            )->name('lotes.certificados.index');

            Route::post(
                'lotes/{lote}/certificados',
                [CertificadoAporteArchivoController::class, 'store']
            )->name('lotes.certificados.store');

            Route::delete(
                'lotes/{lote}/certificados',
                [CertificadoAporteArchivoController::class, 'limpiar']
            )->name('lotes.certificados.limpiar');

            Route::get(
                'lotes/{lote}/certificados/separacion',
                [CertificadoAporteSeparacionController::class, 'index']
            )->name('lotes.certificados.separacion.index');

            Route::post(
                'lotes/{lote}/certificados/separacion',
                [CertificadoAporteSeparacionController::class, 'separar']
            )->name('lotes.certificados.separacion.separar');

            Route::post(
                'lotes/{lote}/certificados/separacion/consolidar',
                [CertificadoAporteSeparacionController::class, 'consolidar']
            )->name('lotes.certificados.separacion.consolidar');

            Route::post(
                'lotes/{lote}/certificados/otros/previsualizar',
                [CertificadoAporteOtroArchivoController::class, 'previsualizar']
            )->name('lotes.certificados.otros.preview');

            Route::post(
                'lotes/{lote}/certificados/otros',
                [CertificadoAporteOtroArchivoController::class, 'store']
            )->name('lotes.certificados.otros.store');

            Route::delete(
                'lotes/{lote}/certificados/otros',
                [CertificadoAporteOtroArchivoController::class, 'limpiar']
            )->name('lotes.certificados.otros.limpiar');

            Route::resource('lotes', LoteMensualController::class)
                ->parameters(['lotes' => 'lote'])
                ->except(['destroy']);
        });
});

require __DIR__.'/auth.php';

Route::prefix('correspondencia')->name('correspondencia.')->group(base_path('routes/correspondencia.php'));

Route::middleware(['auth', 'permission:usuarios.ver', 'permission:correspondencia.administrar|correspondencia.users.manage'])->group(function () {
    Route::get('usuarios/{usuario}/correspondencia', [\App\Http\Controllers\UsuarioCorrespondenciaController::class, 'edit'])->name('usuarios.correspondencia.edit');
    Route::put('usuarios/{usuario}/correspondencia', [\App\Http\Controllers\UsuarioCorrespondenciaController::class, 'update'])->name('usuarios.correspondencia.update');
});
