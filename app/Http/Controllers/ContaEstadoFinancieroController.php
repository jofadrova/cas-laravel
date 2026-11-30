<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstadoFinancieroRequest;
use App\Models\ContaGestion;
use App\Services\EstadosFinancierosService;

class ContaEstadoFinancieroController extends Controller
{
    public const REPORTES = ['balance-general' => 'Balance general', 'resultados' => 'Estado de resultados'];

    public function index(EstadoFinancieroRequest $request, string $estado, EstadosFinancierosService $servicio)
    {
        abort_unless(isset(self::REPORTES[$estado]), 404);
        $gestion = $request->gestion();
        $gestiones = ContaGestion::orderByDesc('inicio')->get();
        $f = $request->filtros();
        $reporte = $gestion ? $servicio->calcular($f + ['excluir_cierre' => $estado === 'resultados']) : null;
        return view('contabilidad.estados.index', compact('estado', 'gestion', 'gestiones', 'f', 'reporte'));
    }
}
