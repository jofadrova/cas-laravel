<?php

namespace App\Http\Controllers;

use App\Models\ContaGestion;
use App\Models\ContaPeriodo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContaGestionController extends Controller
{
    public function index()
    {
        return view('contabilidad.gestiones.index', [
            'gestiones' => ContaGestion::withCount('periodos')->orderByDesc('inicio')->paginate(15),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:conta_gestiones,nombre'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
        ]);
        $inicio = Carbon::parse($datos['inicio']);
        $fin = Carbon::parse($datos['fin']);
        if ($fin->gt($inicio->copy()->addYear()->subDay())) {
            throw ValidationException::withMessages(['fin' => 'La gestión no puede superar un año.']);
        }
        $gestion = DB::transaction(function () use ($datos, $inicio, $fin, $request) {
            // Serializa las aperturas incluso cuando aún no existen gestiones.
            User::orderBy('id')->lockForUpdate()->firstOrFail();
            if (ContaGestion::where('inicio', '<=', $datos['fin'])->where('fin', '>=', $datos['inicio'])->exists()) {
                throw ValidationException::withMessages(['inicio' => 'Las fechas se superponen con una gestión existente.']);
            }
            $gestion = ContaGestion::create($datos + ['creado_por' => $request->user()->id]);
            for ($fecha = $inicio->copy(); $fecha->lte($fin); $fecha = $hasta->copy()->addDay()) {
                $hasta = $fecha->copy()->endOfMonth()->startOfDay()->min($fin);
                $gestion->periodos()->create(['inicio' => $fecha->toDateString(), 'fin' => $hasta->toDateString()]);
            }
            return $gestion;
        });
        return redirect()->route('contabilidad.gestiones.show', $gestion)->with('success', 'Gestión creada. Habilite los períodos que correspondan.');
    }

    public function show(ContaGestion $gestion)
    {
        $gestion->load('periodos');
        $aperturas = \App\Models\ContaComprobante::whereIn('periodo_id', $gestion->periodos->pluck('id'))
            ->where('tipo', 'APERTURA')->withSum('detalles', 'debe')->withSum('detalles', 'haber')
            ->withSum('detalles', 'debe_bs')->orderByDesc('id')->get();
        $cambios = DB::table('conta_periodo_cambios as c')
            ->join('conta_periodos as p', 'p.id', '=', 'c.periodo_id')
            ->join('users as u', 'u.id', '=', 'c.usuario_id')
            ->where('p.gestion_id', $gestion->id)
            ->select('c.*', 'p.inicio', 'u.name')->orderByDesc('c.id')->paginate(15);
        return view('contabilidad.gestiones.show', compact('gestion', 'cambios', 'aperturas'));
    }

    public function estado(Request $request, ContaGestion $gestion, ContaPeriodo $periodo)
    {
        abort_unless($periodo->gestion_id == $gestion->id, 404);
        $datos = $request->validate(['habilitado' => ['required', 'boolean'], 'motivo' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($periodo, $datos, $request) {
            $periodo = ContaPeriodo::lockForUpdate()->findOrFail($periodo->id);
            if (ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail()->cerrada_at) {
                throw ValidationException::withMessages(['habilitado' => 'La gestión está cerrada. No se pueden reabrir sus períodos.']);
            }
            if ($periodo->habilitado === (bool) $datos['habilitado']) {
                throw ValidationException::withMessages(['habilitado' => 'El período ya tiene ese estado. Actualice la página.']);
            }
            $periodo->update($datos + ['actualizado_por' => $request->user()->id]);
            DB::table('conta_periodo_cambios')->insert([
                'periodo_id' => $periodo->id, 'habilitado' => $periodo->habilitado,
                'motivo' => $datos['motivo'], 'usuario_id' => $request->user()->id, 'created_at' => now(),
            ]);
        });
        return back()->with('success', 'Estado del período actualizado correctamente.');
    }
}
