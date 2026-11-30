<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Grado;
use App\Models\Fuerza;
use App\Models\Arma;
use App\Models\Escalafon;
use App\Models\Diplomado;
use App\Models\Dominio;
use App\Models\ResolucionesJuridica;
use App\Http\Requests\StoreSocioRequest;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use App\Models\Socio;
use App\Models\Residencia;
use App\Models\SocioInstitucion;
use App\Models\ContaSubcuenta;
use App\Models\SocioDependiente;
use App\Models\Prestamo;
use App\Models\HistorialGarante;
use App\Http\Requests\UpdateSocioRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SocioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Socio::with([
            'institucion.grado'
        ]);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('valor')) {

            switch ($request->buscar_por) {

                case 'papeleta':
                    $query->whereHas('institucion', function ($q) use ($request) {
                        $q->where('papeleta', 'like', '%' . $request->valor . '%');
                    });
                    break;

                case 'ci':
                    $query->where('nro_doc', 'like', '%' . $request->valor . '%');
                    break;

                case 'apellido':
                    $query->where(function ($q) use ($request) {
                        $q->where('paterno', 'like', '%' . $request->valor . '%')
                        ->orWhere('materno', 'like', '%' . $request->valor . '%');
                    });
                    break;

                case 'nombre':
                    $query->where('nombres', 'like', '%' . $request->valor . '%');
                    break;
            }
        }

        $sort = $request->input('sort');
        $direction = $request->input('direction', 'asc');

        switch ($sort) {

            case 'papeleta':

                $query->join('socio_institucion', 'socios.id', '=', 'socio_institucion.id_socio')
                    ->orderBy('socio_institucion.papeleta', $direction)
                    ->select('socios.*');

                break;

            case 'grado':

                $query->join('socio_institucion', 'socios.id', '=', 'socio_institucion.id_socio')
                    ->join('grados', 'socio_institucion.id_grado', '=', 'grados.id_grado')
                    ->orderBy('grados.grado', $direction)
                    ->select('socios.*');

                break;

            case 'paterno':
            case 'nro_doc':
            case 'estado':

                $query->orderBy($sort, $direction);

                break;

            default:

                // Primera carga: mostrar los más recientes
                $query->orderByDesc('socios.id');

                break;
        }

        $perPage = $request->per_page ?? 10;

        $socios = $query
            ->paginate($perPage)
            ->withQueryString();

        return view('socios.index', compact('socios'));
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('socios.create', [
            'grados' => Grado::orderBy('grado')->get(),
            'fuerzas' => Fuerza::orderBy('fuerza')->get(),
            'armas' => Arma::orderBy('descripcion_arma')->get(),
            'escalafones' => Escalafon::orderBy('descripcion')->get(),
            'diplomados' => Diplomado::orderBy('descripcion')->get(),

            'departamentos' => Dominio::where('dominio','DEPARTAMENTOS')->orderBy('Descripcion')->get(),
            'sexos' => Dominio::where('dominio','SEXO')->orderBy('Descripcion')->get(),
            'estadosCiviles' => Dominio::where('dominio','ECIVIL')->orderBy('Descripcion')->get(),
            'meses' => Dominio::where('dominio','MESES')->orderBy('id')->get(),
            'juridicas' => Dominio::where('dominio','JURIDICA')->orderBy('Descripcion')->get(),
            'resoluciones' => ResolucionesJuridica::where('tipo', 59) ->where('estado', 'AC')->orderByDesc('gestion')->orderByDesc('num')->get(),
            'parentescos' => Dominio::where('dominio', 'PARENTESCO')->orderBy('Descripcion')->get(),
        ]);
    }

    /** Comprueba si un CI ya pertenece a otro socio. */
    public function validarCi(Request $request)
    {
        $datos = $request->validate([
            'nro_doc' => ['nullable', 'string', 'max:15'],
            'socio_id' => ['nullable', 'integer'],
        ]);

        $existe = Socio::where('nro_doc', $datos['nro_doc'] ?? '')
            ->when($datos['socio_id'] ?? null, fn ($query, $socioId) => $query->where('id', '!=', $socioId))
            ->exists();

        return response()->json(['disponible' => ! $existe]);
    }

    /** Comprueba si una papeleta ya pertenece a otro socio. */
    public function validarPapeleta(Request $request)
    {
        $datos = $request->validate([
            'papeleta' => ['nullable', 'string', 'max:8'],
            'socio_id' => ['nullable', 'integer'],
        ]);

        $existe = SocioInstitucion::where('papeleta', $datos['papeleta'] ?? '')
            ->when($datos['socio_id'] ?? null, fn ($query, $socioId) => $query->where('id_socio', '!=', $socioId))
            ->exists();

        return response()->json(['disponible' => ! $existe]);
    }

        /**
     * Store a newly created resource in storage.
     */
   public function store(StoreSocioRequest $request)
    {
        DB::transaction(function () use ($request) {

            $foto = null;

            if ($request->hasFile('foto')) {

                $foto = time() . '_' .
                        $request->file('foto')->getClientOriginalName();

                $request->file('foto')->storeAs('socios',$foto,'public');
            }

            $socio = Socio::create([

                'nombres' => strtoupper($request->nombres),
                'paterno' => strtoupper($request->paterno),
                'materno' => strtoupper($request->materno),

                'nro_doc' => $request->nro_doc,
                'expedido' => $request->expedido,

                'sexo' => $request->sexo,
                'fecha_nac' => $request->fecha_nac,
                'estado_civil' => $request->estado_civil,

                'foto' => $foto,
                'estado' => 'SO',
                'num_correlativo' => 0,
                'estado_kardex' => 'AC',
                'mindef' => 'NO',
                'es_revinculacion' => 0,
                'cantidad_revinculaciones' => 0,
                'vinculacion_actual' => 1,
            ]);

            // Registrar beneficiarios
            foreach ($request->dependientes ?? [] as $dependiente) {
                $socio->dependientes()->create([
                'nombres' => strtoupper($dependiente['nombres']),
                'paterno' => strtoupper($dependiente['paterno'] ?? ''),
                'materno' => strtoupper($dependiente['materno'] ?? ''),
                'ci' => $dependiente['ci'],
                'exp' => $dependiente['exp'],
                'parentesco' => $dependiente['parentesco'],
                'porcentaje' => $dependiente['porcentaje'],
                'estado' => 'AC',
            ]);
            }

            Residencia::create([

                'id_socio' => $socio->id,
                'departamento' => $request->departamento,
                'ciudad' => $request->ciudad,
                'radicatoria' => $request->radicatoria,
                'zona' => $request->zona,
                'calle' => $request->calle,
                'nro' => $request->nro,
                'telefono' => $request->telefono,
                'correo' => $request->correo,
                'formularioSolicitud' => $request->solicitud,
                'afiliacionAfcoop' =>
                    $request->boolean('afiliacion_afcoop')
                        ? 'CA'
                        : 'NO',

                'fotocopiaCarnet' =>
                    $request->boolean('fotocopia_ci')
                        ? 'FC'
                        : 'NO',
                'resolucion' => $request->filled('resolucion')
                    ? $request->input('resolucion')
                    : 0,
                'estado' => 'AC',
            ]);

            SocioInstitucion::create([

                'id_socio' => $socio->id,

                'papeleta' => $request->papeleta,
                'carnet_mil' => $request->carnet_mil,
                'cossmil' => $request->cossmil,

                'afil_mes' => $request->afil_mes,
                'afil_anio' => $request->afil_anio,

                'anio_prom' => $request->anio_prom,

                'id_escalafon' => $request->id_escalafon,
                'id_fuerza' => $request->id_fuerza,
                'id_arma' => $request->id_arma,
                'id_grado' => $request->id_grado,
                'id_diplomado' => $request->id_diplomado,

                'salario' => $request->salario,

                'estado' => 'AC',

                'devolAportes' => '',
                'devolCapitalizacion' => '',
            ]);

            ContaSubcuenta::create([

                'codigo' => $request->papeleta,

                'descripcion' =>
                    trim(
                        $request->paterno . ' ' .
                        $request->materno . ' ' .
                        $request->nombres
                    ),

                'cod_tipo' => 'SOCIO',

                'estado' => 'AC',

                'id_socio' => $socio->id,

            ]);

        });

        return redirect()
            ->route('socios.index')
            ->with('success','Socio registrado correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $socio = Socio::with(['institucion.grado','residencia'])->findOrFail($id);

        $prestamosPropios = Prestamo::query()
            ->with([
                'tipo',
                'garante1',
                'garante2',
                'historialGarantes.garante1Old',
                'historialGarantes.garante2Old',
                'historialGarantes.garante1New',
                'historialGarantes.garante2New',
            ])
            ->withCount([
                'cuotas as cuotas_pagadas_count' => fn ($query) => $query->where('estado', 'AC'),
                'cuotas as cuotas_pendientes_count' => fn ($query) => $query->where('estado', 'PE'),
            ])
            ->where('ide_per', $socio->id)
            ->orderByDesc('fecha_deposito')
            ->orderByDesc('id_solicitud')
            ->get();

        $idsGarantiasHistoricas = HistorialGarante::query()
            ->where(function ($query) use ($socio) {
                $query->where('garante1_old', $socio->id)
                    ->orWhere('garante2_old', $socio->id)
                    ->orWhere('garante1_new', $socio->id)
                    ->orWhere('garante2_new', $socio->id);
            })
            ->pluck('id_solicitud');

        $prestamosComoGarante = Prestamo::query()
            ->with([
                'socio.institucion',
                'tipo',
                'historialGarantes',
            ])
            ->where(function ($query) use ($socio, $idsGarantiasHistoricas) {
                $query->where('id_garante1', $socio->id)
                    ->orWhere('id_garante2', $socio->id)
                    ->when(
                        $idsGarantiasHistoricas->isNotEmpty(),
                        fn ($query) => $query->orWhereIn('id_solicitud', $idsGarantiasHistoricas)
                    );
            })
            ->orderByDesc('fecha_deposito')
            ->orderByDesc('id_solicitud')
            ->get()
            ->each(function (Prestamo $prestamo) use ($socio) {
                $roles = collect();

                if ((int) $prestamo->id_garante1 === (int) $socio->id) {
                    $roles->push('Garante 1 actual');
                }

                if ((int) $prestamo->id_garante2 === (int) $socio->id) {
                    $roles->push('Garante 2 actual');
                }

                $fueGarante = $prestamo->historialGarantes->contains(
                    fn ($historial) => in_array(
                        (int) $socio->id,
                        array_map('intval', [
                            $historial->garante1_old,
                            $historial->garante2_old,
                            $historial->garante1_new,
                            $historial->garante2_new,
                        ]),
                        true
                    )
                );

                if ($fueGarante && $roles->isEmpty()) {
                    $roles->push('Garante histórico');
                }

                $prestamo->setAttribute('roles_garantia', $roles->implode(' / '));
            });

        $resumenPorTipo = $prestamosPropios
            ->groupBy(fn ($prestamo) => implode('|', [
                $prestamo->tipo?->descripcion_tasa ?? 'Tipo no registrado',
                $prestamo->tipo?->tipo_moneda ?? 'SB',
            ]))
            ->map(fn ($prestamos) => [
                'tipo' => $prestamos->first()->tipo?->descripcion_tasa ?? 'Tipo no registrado',
                'simbolo_moneda' => $prestamos->first()->tipo?->tipo_moneda === 'SU'
                    ? '$us'
                    : 'Bs',
                'total' => $prestamos->count(),
                'activos' => $prestamos->where('estado', 'AC')->count(),
                'cancelados' => $prestamos->where('estado', 'PA')->count(),
                'refinanciados' => $prestamos->where('estado', 'CE')->count(),
                'monto' => round((float) $prestamos->sum('monto'), 2),
                'saldo' => round((float) $prestamos->sum('saldo_actual'), 2),
            ])
            ->values();

        $vista = view('socios.show', compact(
            'socio',
            'prestamosPropios',
            'prestamosComoGarante',
            'resumenPorTipo'
        ));

        return request()->ajax()
            ? $vista->fragment('informacion-socio')
            : $vista;
    }

    /**
     * Show the form for editing the specified resource.
     */
   public function edit($id)
    {
        $socio = Socio::with(['institucion','residencia'])->findOrFail($id);

        $departamentos = Dominio::where('dominio', 'DEPARTAMENTOS')->get();
        $sexos = Dominio::where('dominio', 'SEXO')->get();
        $estadosCiviles = Dominio::where('dominio', 'ECIVIL')->get();
        $meses = Dominio::where('dominio', 'MESES')->orderBy('id')->get();

        $grados = Grado::orderBy('grado')->get();
        $fuerzas = Fuerza::orderBy('fuerza')->get();
        $armas = Arma::orderBy('descripcion_arma')->get();
        $escalafones = Escalafon::orderBy('descripcion')->get();
        $diplomados = Diplomado::orderBy('descripcion')->get();
        $parentescos = Dominio::where('dominio', 'PARENTESCO')->orderBy('Descripcion')->get();

        $resoluciones = ResolucionesJuridica::where('estado', 'AC')->get();

        return view('socios.edit', compact(
            'socio',
            'departamentos',
            'sexos',
            'estadosCiviles',
            'meses',
            'grados',
            'fuerzas',
            'armas',
            'escalafones',
            'diplomados',
            'resoluciones',
            'parentescos'

        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSocioRequest $request, Socio $socio)
    {
        DB::transaction(function () use ($request, $socio) {

            $foto = $socio->foto;

            if ($request->hasFile('foto')) {
                if ($socio->foto && Storage::disk('public')->exists('socios/' . $socio->foto)) {
                    Storage::disk('public')->delete('socios/' . $socio->foto);
                }
                $foto = time() . '_' . $request->file('foto')->getClientOriginalName();
                $request->file('foto')->storeAs('socios', $foto, 'public');

                $socio->foto = $foto;
            }
            $socio->save();

            $socio->update([

                'nombres' => strtoupper($request->nombres),
                'paterno' => strtoupper($request->paterno),
                'materno' => strtoupper($request->materno),

                'nro_doc' => $request->nro_doc,
                'expedido' => $request->expedido,

                'sexo' => $request->sexo,
                'fecha_nac' => $request->fecha_nac,
                'estado_civil' => $request->estado_civil,

                'foto' => $foto,
            ]);

            $socio->residencia()->update([

                'id_socio' => $socio->id,
                'departamento' => $request->departamento,
                'ciudad' => $request->ciudad,
                'zona' => $request->zona,
                'calle' => $request->calle,
                'nro' => $request->nro,
                'telefono' => $request->telefono,
                'correo' => $request->correo,
                'formularioSolicitud' => $request->solicitud,
                'afiliacionAfcoop' =>
                    $request->boolean('afiliacion_afcoop')
                        ? 'CA'
                        : 'NO',
                'fotocopiaCarnet' =>
                    $request->boolean('fotocopia_ci')
                        ? 'FC'
                        : 'NO',
                'resolucion' => $request->resolucion,
            ]);

            $socio->institucion()->update([

                 'id_socio' => $socio->id,

                'papeleta' => $request->papeleta,
                'carnet_mil' => $request->carnet_mil,
                'cossmil' => $request->cossmil,

                'afil_mes' => $request->afil_mes,
                'afil_anio' => $request->afil_anio,

                'anio_prom' => $request->anio_prom,

                'id_escalafon' => $request->id_escalafon,
                'id_fuerza' => $request->id_fuerza,
                'id_arma' => $request->id_arma,
                'id_grado' => $request->id_grado,
                'id_diplomado' => $request->id_diplomado,

                'salario' => $request->salario,

                'estado' => 'AC',

                'devolAportes' => '',
                'devolCapitalizacion' => '',
            ]);

            // Actualizar beneficiarios
            SocioDependiente::where('id_socio', $socio->id)->delete();

            foreach ($request->dependientes ?? [] as $dependiente) {

                SocioDependiente::create([

                    'id_socio'    => $socio->id,

                    'nombres'     => strtoupper($dependiente['nombres']),
                    'paterno'     => strtoupper($dependiente['paterno']),
                    'materno'     => strtoupper($dependiente['materno']),

                    'ci'          => $dependiente['ci'],
                    'exp'         => $dependiente['exp'],

                    'parentesco'  => $dependiente['parentesco'],

                    'porcentaje'  => $dependiente['porcentaje'],

                    'estado'      => 'AC',

                ]);

            }

            $subcuenta = ContaSubcuenta::where('id_socio', $socio->id)->first();
            if ($subcuenta) {
                $subcuenta->descripcion = trim(
                    $request->paterno . ' ' .
                    $request->materno . ' ' .
                    $request->nombres
                );
                $subcuenta->codigo = $request->papeleta;
                $subcuenta->save();
            }
        });
        return redirect()
            ->route('socios.index')
            ->with('success', 'Socio actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $socio = Socio::findOrFail($id);

        $socio->estado = 'BA';

        $socio->save();

        return redirect()
            ->route('socios.index')
            ->with('success', 'Socio dado de baja correctamente.');
    }

    public function reactivar($id)
    {
        $socio = Socio::findOrFail($id);

        $socio->estado = 'AC';

        $socio->save();

        return back()
            ->with('success', 'Socio reactivado correctamente.');
    }

    public function cambiarEstado(Request $request, Socio $socio)
    {
        $request->validate(['estado' => ['required', 'in:AC,BA']]);
        $socio->estado = $request->estado;

        $socio->save();

        return redirect()
            ->route('socios.index')
            ->with(
                'success',
                $request->estado == 'BA'
                    ? 'Asociado dado de baja correctamente.'
                    : 'Asociado reactivado correctamente.'
            );
    }

    public function kardex(Socio $socio)
    {
        $socio->load([
            'institucion.grado',
            'institucion.escalafon',
            'institucion.fuerza',
            'institucion.arma',
            'institucion.diplomado',
            'residencia',
            'dependientes.parentescoDominio'
        ]);

         $contenidoQR = "SCAS
        ID: {$socio->id}
        PAPELETA: {$socio->institucion->papeleta}
        CI: {$socio->nro_doc}
        NOMBRE: {$socio->paterno} {$socio->materno} {$socio->nombres}
        ESTADO: {$socio->estado}
        ";
        $qr = base64_encode(QrCode::format('svg')->size(200)->generate($contenidoQR));

        $pdf = Pdf::loadView(
            'socios.kardex',
            compact('socio', 'qr')
        );

        $pdf->setPaper('letter');
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(480,760,"Página {PAGE_NUM} de {PAGE_COUNT}",null,8);
        return $pdf->stream(
            'KARDEX_'.$socio->nro_doc.'.pdf'
        );
    }

    public function revincular(Socio $socio)
    {
        return back()->with('info', 'funcionalidad en desarrollo');
    }

    public function buscar(Request $request)
    {
        // Restaurar un socio por su ID (old())
        if ($request->filled('id')) {

            $item = SocioInstitucion::with('socio')
                ->where('estado', 'AC')
                ->where('id_socio', $request->id)
                ->first();

            if (!$item) {
                return response()->json(null);
            }

            return response()->json([
                'id' => $item->id_socio,
                'papeleta' => $item->papeleta,
                'nombre' => trim(
                    $item->socio->paterno . ' ' .
                    $item->socio->materno . ' ' .
                    $item->socio->nombres
                ),
                'estado' => $item->estado,
            ]);
        }
        $buscar = trim($request->q);
        if (strlen($buscar) < 2) {
            return response()->json([]);
        }

        $socios = SocioInstitucion::with('socio')
            ->where('estado', 'AC')
            ->where(function ($q) use ($buscar) {
                $q->where('papeleta', 'like', "%{$buscar}%")
                ->orWhereHas('socio', function ($s) use ($buscar) {
                        $s->where('nombres', 'like', "%{$buscar}%")
                        ->orWhere('paterno', 'like', "%{$buscar}%")
                        ->orWhere('materno', 'like', "%{$buscar}%");
                });
            })
            ->orderBy('papeleta')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id_socio,
                    'papeleta' => $item->papeleta,
                    'nombre' => trim(
                        $item->socio->paterno.' '.
                        $item->socio->materno.' '.
                        $item->socio->nombres
                    ),
                    'estado' => $item->estado
                ];
            });
        return response()->json($socios);
    }
}
