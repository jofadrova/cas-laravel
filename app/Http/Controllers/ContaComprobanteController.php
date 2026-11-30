<?php
namespace App\Http\Controllers;
use App\Models\{ContaComprobante, ContaCuenta, ContaPeriodo};
use App\Http\Requests\ContaComprobanteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ContaComprobanteController extends Controller {
    public function index(Request $request) {
        $request->validate(['buscar' => ['nullable', 'string', 'max:255'], 'page' => ['nullable', 'integer', 'min:1']]);
        $comprobantes = ContaComprobante::query()->when($request->filled('buscar'), function ($q) use ($request) {
            $texto = '%'.trim($request->string('buscar')).'%';
            $q->where(fn($q)=>$q->where('glosa','like',$texto)->orWhere('respaldo','like',$texto)->orWhere('numero','like',$texto));
        })->orderByDesc('id')->paginate(20)->withQueryString();
        return view('contabilidad.comprobantes.index', compact('comprobantes'));
    }
    public function create() { return $this->formulario(new ContaComprobante); }
    public function apertura(\App\Models\ContaGestion $gestion) {
        return $this->formulario(new ContaComprobante([
            'tipo' => 'APERTURA', 'fecha' => $gestion->inicio,
            'glosa' => 'Saldos iniciales · '.$gestion->nombre, 'moneda' => 'B', 'tipo_cambio' => 1,
        ]));
    }
    public function show(ContaComprobante $comprobante) {
        $comprobante->load(['detalles.cuenta', 'original', 'reversion']);
        $eventos = DB::table('conta_comprobante_eventos as e')->join('users as u', 'u.id', '=', 'e.usuario_id')
            ->where('e.comprobante_id', $comprobante->id)->select('e.*', 'u.name')->orderBy('e.id')->get();
        return view('contabilidad.comprobantes.show', compact('comprobante', 'eventos'));
    }
    public function contabilizar(Request $request, ContaComprobante $comprobante, \App\Services\ContabilizacionService $servicio) {
        $servicio->contabilizar($comprobante->id, $request->user()->id);
        return back()->with('success', 'Comprobante contabilizado correctamente.');
    }
    public function revertir(Request $request, ContaComprobante $comprobante, \App\Services\ContabilizacionService $servicio) {
        $datos = $request->validate(['fecha' => ['required', 'date_format:Y-m-d'], 'motivo' => ['required', 'string', 'min:5', 'max:1000']]);
        $nuevo = $servicio->revertir($comprobante->id, $datos['fecha'], $datos['motivo'], $request->user()->id);
        return back()->with('success', 'Reversión contabilizada: '.$nuevo->numero);
    }
    public function edit(ContaComprobante $comprobante) {
        abort_unless($comprobante->estado === 'BORRADOR', 403);
        abort_if($comprobante->integracion_id, 403, 'Los comprobantes integrados se regeneran desde Operaciones pendientes.');
        return $this->formulario($comprobante->load('detalles'));
    }
    private function formulario($comprobante) {
        $cuentas = ContaCuenta::where('estado',true)->where('acepta_movimientos',true)->orderBy('codigo')->get();
        return view('contabilidad.comprobantes.form', compact('comprobante','cuentas'));
    }
    public function store(ContaComprobanteRequest $request) { return $this->guardar($request, new ContaComprobante); }
    public function update(ContaComprobanteRequest $request, ContaComprobante $comprobante) { return $this->guardar($request, $comprobante); }
    private function guardar($request, $comprobante) {
        $datos = $request->validated();
        DB::transaction(function () use ($datos, $request, $comprobante) {
            if ($comprobante->exists) {
                $comprobante = ContaComprobante::lockForUpdate()->findOrFail($comprobante->id);
                abort_unless($comprobante->estado === 'BORRADOR',403);
                abort_if($comprobante->integracion_id, 403, 'Los comprobantes integrados no admiten edición manual.');
                if (!ContaPeriodo::whereKey($comprobante->periodo_id)->lockForUpdate()->firstOrFail()->habilitado) {
                    throw ValidationException::withMessages(['fecha'=>'El período original está bloqueado.']);
                }
            }
            $periodo = ContaPeriodo::paraFecha($datos['fecha'])->lockForUpdate()->first();
            if (!$periodo) throw ValidationException::withMessages(['fecha'=>'La fecha debe pertenecer a un período habilitado.']);
            if (\App\Models\ContaGestion::whereKey($periodo->gestion_id)->lockForUpdate()->firstOrFail()->cerrada_at) throw ValidationException::withMessages(['fecha' => 'La gestión está cerrada.']);
            if ($datos['tipo'] === 'APERTURA') {
                app(\App\Services\AperturaContableService::class)->validar($periodo, $datos, $comprobante->id);
            }
            $debe = 0; $haber = 0;
            $cuentas = ContaCuenta::whereIn('id',array_column($datos['detalles'],'cuenta_id'))->lockForUpdate()->get()->keyBy('id');
            foreach ($datos['detalles'] as $fila) {
                $cuenta = $cuentas->get($fila['cuenta_id']);
                if (!$cuenta || !$cuenta->estado || !$cuenta->acepta_movimientos || !in_array($cuenta->moneda,[$datos['moneda'],'M'])
                    || ($cuenta->vigente_desde && $cuenta->vigente_desde->toDateString()>$datos['fecha'])
                    || ($cuenta->vigente_hasta && $cuenta->vigente_hasta->toDateString()<$datos['fecha'])) {
                    throw ValidationException::withMessages(['detalles'=>'Seleccione cuentas vigentes, activas, de movimiento y compatibles con la moneda.']);
                }
                $d = (int) round($fila['debe']*100); $h = (int) round($fila['haber']*100);
                if (($d>0) === ($h>0)) throw ValidationException::withMessages(['detalles'=>'Cada línea debe tener un importe positivo solo en Debe o en Haber.']);
                $debe += $d; $haber += $h;
            }
            if ($debe !== $haber) throw ValidationException::withMessages(['detalles'=>'El total Debe debe ser igual al total Haber.']);
            $cabecera = collect($datos)->except('detalles')->all();
            $cabecera['tipo_cambio'] = $datos['moneda']==='B' ? 1 : $datos['tipo_cambio'];
            $cabecera['periodo_id'] = $periodo->id;
            if (!$comprobante->exists) $cabecera['creado_por'] = $request->user()->id;
            $comprobante->fill($cabecera)->save();
            $comprobante->detalles()->delete();
            $comprobante->detalles()->createMany($datos['detalles']);
        });
        return redirect()->route('contabilidad.comprobantes.index')->with('success','Comprobante guardado en borrador. No afecta saldos contables.');
    }
}
