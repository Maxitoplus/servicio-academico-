<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Grupo;
use App\Models\CicloEscolar;
use App\Services\ReglasEscolares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Services\Bitacora;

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
            'titular_id' => 'nullable|integer|exists:docentes,id',
            'auxiliar_id' => 'nullable|integer|exists:docentes,id',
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
            !empty($filtros['ciclo_escolar_id']) || !empty($filtros['titular_id']) || !empty($filtros['auxiliar_id'])
        ) {
            $query->whereHas('inscripciones.grupo', function ($grupo) use ($filtros) {

                foreach (['titular_id' => 'Titular','auxiliar_id' => 'Auxiliar'] as $campo => $tipo) {
                    if (!empty($filtros[$campo])) {
                        $grupo->whereExists(function ($q) use ($filtros, $campo, $tipo) {
                            $q->selectRaw('1')->from('grupo_docente as gd')->whereColumn('gd.grupo_id', 'grupos.id')->where('gd.docente_id', $filtros[$campo])->where('gd.tipo_asignacion', $tipo);
                        });
                    }
                }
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
                    ->whereColumn('ce.inscripcion_id', 'inscripciones.id')
                    ->whereRaw("ce.importe > (SELECT COALESCE(SUM(p.importe),0) FROM pagos p WHERE p.cargo_id=ce.id AND p.estatus=?)", ['Pagado']);
            });
        };
        $tieneCargos = function ($inscripcion) {
            $inscripcion->whereExists(function ($cargo) {
                $cargo->selectRaw('1')->from('cargos_escolares as ce')->whereColumn('ce.inscripcion_id', 'inscripciones.id');
            });
        };
        if ($estadoFinanciero === 'con_adeudo') {
            $query->whereHas('inscripciones', $cargoConSaldo);
        }
        if ($estadoFinanciero === 'al_corriente') {
            $query->whereHas('inscripciones', $tieneCargos)->whereDoesntHave('inscripciones', $cargoConSaldo);
        }
        if ($estadoFinanciero === 'sin_cargos') {
            $query->whereDoesntHave('inscripciones', $tieneCargos);
        }

        // Paginacion real de 10 registros
        $alumnos = $query->with([
            'inscripciones' => fn ($q) => $q->where('estatus', 'Activa')->whereHas('grupo', fn ($g) => $g->whereIn('ciclo_escolar_id', CicloEscolar::query()->where('activo', true)->where('fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('fecha_fin', '>', 'fecha_inicio')->select('id')))->orderByDesc('fecha_inscripcion')->orderByDesc('id')->with('grupo'),
            'tutores' => fn ($q) => $q->where('alumno_tutor.es_principal', true),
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

        $docentes = DB::table('docentes')->orderBy('nombres')->get();
        return view('alumnos', compact(
            'alumnos',
            'totalAlumnos',
            'grupos',
            'ciclos',
            'alumnosActivos',
            'alumnosBaja',
            'docentes'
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
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->where('i.alumno_id', $alumno->id)->select('i.id', 'i.estatus', 'i.fecha_inscripcion', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo')
            ->orderByDesc('c.fecha_inicio')->orderByDesc('i.id')->get();
        return response()->view('alumnos-show', compact('alumno', 'inscripciones'))->header('Cache-Control', 'private, no-store');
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

    private function datosAlumno(Request $request, ?Alumno $alumno = null): array
    {
        if ($request->filled('curp') && is_string($request->input('curp'))) {
            $request->merge(['curp' => strtoupper(trim($request->input('curp')))]);
        }
        $matricula = Rule::unique('alumnos', 'matricula');
        $curp = Rule::unique('alumnos', 'curp');
        if ($alumno) {
            $matricula->ignore($alumno->id);
            $curp->ignore($alumno->id);
        }
        return $request->validate([
            'matricula' => ['required','string','max:20',$matricula],
            'curp' => [(!$alumno || $alumno->curp) ? 'required' : 'nullable','string','size:18','regex:/^[A-Z]{4}[0-9]{6}[HMX][A-Z]{5}[A-Z0-9][0-9]$/D',$curp],
            'nombres' => 'required|string|max:100',
            'apellido_paterno' => 'required|string|max:60',
            'apellido_materno' => 'nullable|string|max:60',
            'fecha_nacimiento' => [(!$alumno || $alumno->fecha_nacimiento) ? 'required' : 'nullable','date_format:Y-m-d','before_or_equal:'.now('America/Monterrey')->toDateString()],
            'estatus' => $alumno ? 'required|in:Activo,Baja,Egresado' : 'prohibited',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'documento' => 'nullable|file|mimes:pdf|max:5120',
        ], ['curp.regex' => 'La CURP debe tener una estructura válida de 18 caracteres.', 'curp.unique' => 'La CURP ya está registrada.']);
    }

    private function guardarAlumno(Request $request, ?Alumno $alumno = null): Alumno
    {
        $datos = $this->datosAlumno($request, $alumno);
        unset($datos['foto'],$datos['documento']);
        if (!$alumno) {
            $datos['estatus'] = 'Activo';
        }
        $nuevos = [];
        $anteriores = [];
        try {
            foreach (['foto' => 'fotos','documento' => 'documentos'] as $campo => $carpeta) {
                if ($request->hasFile($campo)) {
                    $path = $request->file($campo)->store('alumnos/'.$carpeta, 'local');
                    if (!$path) {
                        throw ValidationException::withMessages([$campo => 'No fue posible guardar el archivo.']);
                    }
                    $nuevos[$campo.'_path'] = $path;
                }
            }
            $resultado = DB::transaction(function () use ($alumno, $datos, $nuevos, &$anteriores) {
                $actual = $alumno ? Alumno::query()->lockForUpdate()->findOrFail($alumno->id) : new Alumno();
                if ($alumno && ($datos['estatus'] ?? 'Activo') !== 'Activo' && $actual->inscripciones()->where('estatus', 'Activa')->exists()) {
                    throw ValidationException::withMessages(['estatus' => 'Cierra las inscripciones activas antes de dar de baja o egresar al alumno.']);
                }
                if ($alumno && $actual->curp && empty($datos['curp'])) {
                    throw ValidationException::withMessages(['curp' => 'No se puede retirar una CURP registrada.']);
                }
                foreach ($nuevos as $campo => $path) {
                    if ($actual->{$campo}) {
                        $anteriores[$campo] = $actual->{$campo};
                    }
                }
                $actual->fill($datos + $nuevos);
                $campos = array_keys($actual->getDirty());
                $actual->save();
                Bitacora::registrar($alumno ? 'alumno.actualizado' : 'alumno.creado', 'alumnos', $actual->id, ['campos' => $campos]);
                return $actual;
            }, 3);
        } catch (\Throwable $e) {
            foreach ($nuevos as $path) {
                Storage::disk('local')->delete($path);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['registro' => 'La matrícula o CURP ya pertenece a otro alumno.']);
            }
            throw $e;
        }
        foreach ($anteriores as $campo => $path) {
            // Retirar únicamente archivos propios, sin borrar un archivo aún referenciado.
            if (str_starts_with($path, 'alumnos/') && !Alumno::where('foto_path', $path)->orWhere('documento_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
        }
        return $resultado;
    }

    public function store(Request $request)
    {
        $this->guardarAlumno($request);
        return redirect()->route('alumnos')->with('exito', 'Alumno registrado correctamente.');
    }

    public function edit(Alumno $alumno)
    {
        return response()->view('alumnos-edit', compact('alumno'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Alumno $alumno)
    {
        $this->guardarAlumno($request, $alumno);
        return redirect()->route('alumnos.show', $alumno)->with('exito', 'Expediente actualizado correctamente.');
    }

    public function bajaLogica(Alumno $alumno)
    {
        DB::transaction(function () use ($alumno) {
            $actual = Alumno::query()->lockForUpdate()->findOrFail($alumno->id);
            if ($actual->inscripciones()->where('estatus', 'Activa')->exists()) {
                throw ValidationException::withMessages(['estatus' => 'Cierra las inscripciones activas antes de dar de baja al alumno.']);
            }
            if ($actual->estatus !== 'Baja') {
                $actual->update(['estatus' => 'Baja']);
                Bitacora::registrar('alumno.baja', 'alumnos', $actual->id);
            }
        }, 3);
        return redirect()->route('alumnos')->with('exito', 'El alumno fue dado de baja lógica.');
    }

    public function archivo(Alumno $alumno, string $tipo)
    {
        $campo = match($tipo) {
            'foto' => 'foto_path','documento' => 'documento_path',default => abort(404)
        };
        $path = $alumno->{$campo};
        $patron = $tipo === 'foto' ? '~^alumnos/fotos/[A-Za-z0-9_-]+\.(jpg|jpeg|png)$~iD' : '~^alumnos/documentos/[A-Za-z0-9_-]+\.pdf$~iD';
        abort_unless(is_string($path) && preg_match($patron, $path) && Storage::disk('local')->exists($path), 404);
        $mime = $tipo === 'documento' ? 'application/pdf' : (str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg');
        return Storage::disk('local')->download($path, $tipo.'-'.$alumno->id.'.'.pathinfo($path,PATHINFO_EXTENSION), [
            'Content-Type' => $mime,'Cache-Control' => 'private, no-store','X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
