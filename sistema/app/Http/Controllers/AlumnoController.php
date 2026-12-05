<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Grupo;
use App\Models\CicloEscolar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AlumnoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:220',
            'matricula' => 'nullable|string|max:20',
            'nombre' => 'nullable|string|max:220',
            'estatus' => 'nullable|in:Activo,Baja,Egresado',
            'grado' => 'nullable|integer|min:1|max:6',
            'estado_financiero' => 'nullable|in:con_pagos,sin_pagos_exitosos,sin_movimientos,con_adeudo,al_corriente,sin_cargos',
            'grupo' => 'nullable|string|max:10',
            'ciclo_escolar_id' => 'nullable|integer|exists:ciclos_escolares,id',
        ]);

        $query = Alumno::query();

        // Buscador general
        if (!empty($filtros['buscar'])) {

            $termino = trim($filtros['buscar']);

            $query->where(function ($q) use ($termino) {

                $q->where(
                    'matricula',
                    'like',
                    "%{$termino}%"
                )->orWhere(function ($nombre) use ($termino) {

                    $this->buscarNombre($nombre, $termino);

                });
            });
        }

        // Filtro independiente por matricula
        if (!empty($filtros['matricula'])) {

            $matricula = trim($filtros['matricula']);

            $query->where(
                'matricula',
                'like',
                "%{$matricula}%"
            );
        }

        // Filtro por nombre completo y apellidos
        if (!empty($filtros['nombre'])) {

            $this->buscarNombre(
                $query,
                $filtros['nombre']
            );
        }

        // Filtro por estatus
        if (!empty($filtros['estatus'])) {

            $query->where(
                'estatus',
                $filtros['estatus']
            );
        }

                // Filtros academicos relacionales
        if (
            !empty($filtros['grado']) ||
            !empty($filtros['grupo']) ||
            !empty($filtros['ciclo_escolar_id'])
        ) {
            $query->whereHas('inscripciones.grupo', function ($grupo) use ($filtros) {

                if (!empty($filtros['grado'])) {
                    $grupo->where('grado', $filtros['grado']);
                }

                if (!empty($filtros['grupo'])) {
                    $grupo->where('nombre_grupo', $filtros['grupo']);
                }

                if (!empty($filtros['ciclo_escolar_id'])) {
                    $grupo->where(
                        'ciclo_escolar_id',
                        $filtros['ciclo_escolar_id']
                    );
                }
            });
        }

        $grupos = Grupo::query()
            ->select('nombre_grupo')
            ->distinct()
            ->orderBy('nombre_grupo')
            ->pluck('nombre_grupo');

        $ciclos = CicloEscolar::query()
            ->orderByDesc('fecha_inicio')
            ->get();

                // Filtro por historial financiero
        $estadoFinanciero = $filtros['estado_financiero'] ?? null;

        if ($estadoFinanciero === 'con_pagos') {
            $query->whereHas('inscripciones.pagos', function ($pago) {
                $pago->where('estatus', 'Pagado');
            });
        }

        if ($estadoFinanciero === 'sin_pagos_exitosos') {
            $query->whereHas('inscripciones.pagos')
                ->whereDoesntHave('inscripciones.pagos', function ($pago) {
                    $pago->where('estatus', 'Pagado');
                });
        }

        if ($estadoFinanciero === 'sin_movimientos') {
            $query->whereDoesntHave('inscripciones.pagos');
        }

        // Saldos reales: únicamente cargos expresamente asignados.
        $cargoConSaldo = function ($inscripcion) {
            $inscripcion->whereExists(function ($cargo) {
                $cargo->selectRaw('1')->from('cargos_escolares as ce')
                    ->whereColumn('ce.inscripcion_id','inscripciones.id')
                    ->whereRaw("ce.importe > (SELECT COALESCE(SUM(p.importe),0) FROM pagos p WHERE p.cargo_id=ce.id AND p.estatus=?)", ['Pagado']);
            });
        };
        $tieneCargos = function ($inscripcion) {
            $inscripcion->whereExists(function ($cargo) {
                $cargo->selectRaw('1')->from('cargos_escolares as ce')->whereColumn('ce.inscripcion_id','inscripciones.id');
            });
        };
        if ($estadoFinanciero === 'con_adeudo') $query->whereHas('inscripciones',$cargoConSaldo);
        if ($estadoFinanciero === 'al_corriente') $query->whereHas('inscripciones',$tieneCargos)->whereDoesntHave('inscripciones',$cargoConSaldo);
        if ($estadoFinanciero === 'sin_cargos') $query->whereDoesntHave('inscripciones',$tieneCargos);

        // Paginacion real de 10 registros
        $alumnos = $query->with([
            'inscripciones' => fn($q) => $q->where('estatus','Activa')->whereHas('grupo',fn($g)=>$g->whereIn('ciclo_escolar_id',CicloEscolar::query()->where('activo',true)->select('id')))->orderByDesc('fecha_inscripcion')->orderByDesc('id')->with('grupo'),
            'tutores' => fn($q) => $q->where('alumno_tutor.es_principal',true),
        ])
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Indicadores
        $totalAlumnos = Alumno::count();

        $alumnosActivos = Alumno::where(
            'estatus',
            'Activo'
        )->count();

        $alumnosBaja = Alumno::where(
            'estatus',
            'Baja'
        )->count();

        return view('alumnos', compact(
            'alumnos',
            'totalAlumnos',
            'grupos',
            'ciclos',
            'alumnosActivos',
            'alumnosBaja'
        ));
    }

    public function create()
    {
        return view('alumnos-create');
    }

    public function show(Alumno $alumno)
    {
        $alumno->load(['tutores']);
        $inscripciones = \Illuminate\Support\Facades\DB::table('inscripciones as i')
            ->join('grupos as g','g.id','=','i.grupo_id')
            ->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')
            ->where('i.alumno_id',$alumno->id)->select('i.id','i.estatus','i.fecha_inscripcion','g.grado','g.nombre_grupo','c.nombre as ciclo')
            ->orderByDesc('c.fecha_inicio')->orderByDesc('i.id')->get();
        return response()->view('alumnos-show',compact('alumno','inscripciones'))->header('Cache-Control','private, no-store');
    }

    // Buscar todas las palabras del nombre completo
    private function buscarNombre($query, string $texto): void
    {
        $palabras = preg_split(
            '/\s+/u',
            trim($texto),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        foreach ($palabras as $palabra) {

            $query->where(function ($q) use ($palabra) {

                $q->where(
                    'nombres',
                    'like',
                    "%{$palabra}%"
                )->orWhere(
                    'apellido_paterno',
                    'like',
                    "%{$palabra}%"
                )->orWhere(
                    'apellido_materno',
                    'like',
                    "%{$palabra}%"
                );
            });
        }
    }

    // Registrar alumno
    public function store(Request $request)
    {
        $request->validate([
            'matricula' => 'required|string|max:20|unique:alumnos,matricula',
            'nombres' => 'required|string|max:100',
            'apellido_paterno' => 'required|string|max:60',
            'apellido_materno' => 'nullable|string|max:60',
            'fecha_nacimiento' => ['nullable','date_format:Y-m-d','before_or_equal:'.now('America/Monterrey')->toDateString()],
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'documento' => 'nullable|mimes:pdf|max:5120',
        ]);

        $datos = $request->only([
            'matricula',
            'nombres',
            'apellido_paterno',
            'apellido_materno',
            'fecha_nacimiento'
        ]);

        $datos['estatus'] = 'Activo';

        if ($request->hasFile('foto')) {

            $datos['foto_path'] = $request
                ->file('foto')
                ->store('alumnos/fotos', 'public');
        }

        if ($request->hasFile('documento')) {

            $datos['documento_path'] = $request
                ->file('documento')
                ->store('alumnos/documentos', 'public');
        }

        Alumno::create($datos);

        return redirect()
            ->route('alumnos')
            ->with(
                'exito',
                'Alumno registrado correctamente.'
            );
    }

    // Formulario de edicion
    public function edit(Alumno $alumno)
    {
        return view(
            'alumnos-edit',
            compact('alumno')
        );
    }

    // Actualizar alumno
    public function update(
        Request $request,
        Alumno $alumno
    ) {

        $request->validate([
            'matricula' => 'required|string|max:20|unique:alumnos,matricula,' . $alumno->id,
            'nombres' => 'required|string|max:100',
            'apellido_paterno' => 'required|string|max:60',
            'apellido_materno' => 'nullable|string|max:60',
            'fecha_nacimiento' => ['nullable','date_format:Y-m-d','before_or_equal:'.now('America/Monterrey')->toDateString()],
            'estatus' => 'required|in:Activo,Baja,Egresado',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'documento' => 'nullable|mimes:pdf|max:5120',
        ]);

        $datos = $request->only([
            'matricula',
            'nombres',
            'apellido_paterno',
            'apellido_materno',
            'fecha_nacimiento',
            'estatus'
        ]);

        if ($request->hasFile('foto')) {

            if ($alumno->foto_path) {

                Storage::disk('public')
                    ->delete($alumno->foto_path);
            }

            $datos['foto_path'] = $request
                ->file('foto')
                ->store('alumnos/fotos', 'public');
        }

        if ($request->hasFile('documento')) {

            if ($alumno->documento_path) {

                Storage::disk('public')
                    ->delete($alumno->documento_path);
            }

            $datos['documento_path'] = $request
                ->file('documento')
                ->store('alumnos/documentos', 'public');
        }

        $alumno->update($datos);

        return redirect()
            ->route('alumnos')
            ->with(
                'exito',
                'Expediente actualizado correctamente.'
            );
    }

    // Baja logica
    public function bajaLogica(Alumno $alumno)
    {
        $alumno->update([
            'estatus' => 'Baja'
        ]);

        return redirect()
            ->route('alumnos')
            ->with(
                'exito',
                'El alumno fue dado de baja lógica.'
            );
    }
}
