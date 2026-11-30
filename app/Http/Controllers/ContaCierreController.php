<?php
namespace App\Http\Controllers;

use App\Http\Requests\CierreContableRequest;
use App\Models\{ContaComprobante, ContaCuenta, ContaGestion};
use App\Services\CierreContableService;
use Illuminate\Support\Facades\DB;

class ContaCierreController extends Controller
{
    public function show(ContaGestion $gestion, CierreContableService $servicio)
    {
        $cierre = DB::table('conta_cierres as c')->join('users as u', 'u.id', '=', 'c.usuario_id')
            ->join('conta_gestiones as g', 'g.id', '=', 'c.gestion_siguiente_id')->where('c.gestion_id', $gestion->id)
            ->select('c.*', 'u.name', 'g.nombre as destino')->first();
        $comprobantes = $cierre ? ContaComprobante::where('cierre_id', $cierre->id)->orderBy('id')->get() : collect();
        $cuentas = ContaCuenta::where('tipo', 'PATRIMONIO')->where('estado', true)->where('acepta_movimientos', true)->orderBy('codigo')->get();
        $siguientes = ContaGestion::whereDate('inicio', $gestion->fin->copy()->addDay())->whereNull('cerrada_at')->get();
        $borradores = ContaComprobante::whereIn('periodo_id', $gestion->periodos()->select('id'))->where('estado', 'BORRADOR')->count();
        $saldos = $servicio->saldos($gestion->id);
        return view('contabilidad.cierres.show', compact('gestion', 'cierre', 'comprobantes', 'cuentas', 'siguientes', 'borradores', 'saldos'));
    }

    public function store(CierreContableRequest $request, ContaGestion $gestion, CierreContableService $servicio)
    {
        $servicio->ejecutar($gestion->id, $request->validated(), $request->user()->id);
        return redirect()->route('contabilidad.cierres.show', $gestion)->with('success', 'Gestión cerrada y apertura siguiente contabilizada. Los períodos de destino permanecen bloqueados hasta su habilitación.');
    }
}
