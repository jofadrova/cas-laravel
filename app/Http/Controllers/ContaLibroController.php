<?php

namespace App\Http\Controllers;

use App\Models\{ContaCuenta, ContaGestion, Socio};
use App\Services\LibrosContablesService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContaLibroController extends Controller
{
    public const REPORTES = ['diario' => 'Libro diario', 'mayor' => 'Libro mayor', 'auxiliares' => 'Auxiliares por asociado', 'balance' => 'Balance de comprobación'];

    public function index(Request $request, string $libro, LibrosContablesService $servicio)
    {
        abort_unless(isset(self::REPORTES[$libro]), 404);
        $datos = $request->validate([
            'gestion_id' => ['nullable', 'integer', 'exists:conta_gestiones,id'],
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'moneda' => ['nullable', Rule::in(['BS', 'B', 'U'])], 'cuenta_id' => ['nullable', 'integer', 'exists:conta_cuentas,id'],
            'socio_id' => ['nullable', 'integer', 'exists:socios,id'], 'sin_asociado' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $gestiones = ContaGestion::orderByDesc('inicio')->get();
        $gestion = isset($datos['gestion_id']) ? $gestiones->firstWhere('id', $datos['gestion_id']) : $gestiones->first();
        $cuentas = ContaCuenta::orderBy('codigo')->get(['id', 'codigo', 'nombre']);
        $f = array_replace(['gestion_id' => $gestion?->id, 'desde' => $gestion?->inicio->toDateString(), 'hasta' => $gestion?->fin->toDateString(), 'moneda' => 'BS', 'cuenta_id' => null, 'socio_id' => null, 'sin_asociado' => false], array_filter($datos, fn ($v) => $v !== null));
        if ($libro !== 'auxiliares') { $f['socio_id'] = null; $f['sin_asociado'] = false; }
        if ($gestion && ($f['desde'] < $gestion->inicio->toDateString() || $f['hasta'] > $gestion->fin->toDateString() || $f['desde'] > $f['hasta'])) {
            throw ValidationException::withMessages(['desde' => 'El rango debe estar ordenado y dentro de la gestión seleccionada.']);
        }
        if ($f['socio_id'] && $f['sin_asociado']) throw ValidationException::withMessages(['socio_id' => 'Seleccione un asociado o movimientos sin asociado, no ambos.']);
        $socio = $f['socio_id'] ? Socio::find($f['socio_id']) : null;
        $registros = $totales = null;
        $pendienteSeleccion = ($libro === 'mayor' && !$f['cuenta_id']) || ($libro === 'auxiliares' && (!$f['cuenta_id'] || (!$f['socio_id'] && !$f['sin_asociado'])));
        if ($gestion && !$pendienteSeleccion) {
            if ($libro === 'balance') {
                $q = $servicio->balance($f);
                $totales = (clone $q)->selectRaw('COALESCE(SUM(inicial),0) as inicial, COALESCE(SUM(debe),0) as debe, COALESCE(SUM(haber),0) as haber,
                    COALESCE(SUM(CASE WHEN inicial > 0 THEN inicial ELSE 0 END),0) as inicial_deudor,
                    COALESCE(SUM(CASE WHEN inicial < 0 THEN -inicial ELSE 0 END),0) as inicial_acreedor,
                    COALESCE(SUM(CASE WHEN saldo > 0 THEN saldo ELSE 0 END),0) as deudor,
                    COALESCE(SUM(CASE WHEN saldo < 0 THEN -saldo ELSE 0 END),0) as acreedor')->first();
                $registros = $q->orderBy('codigo')->paginate(30)->withQueryString();
            } else {
                $totales = $servicio->totales($servicio->consulta($f), $f['desde'], $f['hasta']);
                $registros = $servicio->libro($f)->paginate(30)->withQueryString();
            }
        }
        return view('contabilidad.libros.index', compact('libro', 'gestiones', 'gestion', 'cuentas', 'f', 'socio', 'registros', 'totales', 'pendienteSeleccion'));
    }
}
