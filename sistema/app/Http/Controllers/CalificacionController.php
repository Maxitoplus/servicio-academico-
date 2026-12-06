<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\Inscripcion;
use App\Models\GrupoMateria;
use App\Services\ReglasEscolares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class CalificacionController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:120',
            'periodo' => 'nullable|string|max:30',
            'grupo_id' => 'nullable|integer|exists:grupos,id',
            'ciclo_id' => 'nullable|integer|exists:ciclos_escolares,id',
            'materia_id' => 'nullable|integer|exists:materias,id',
            'docente_id' => 'nullable|integer|exists:docentes,id',
            'minima' => 'nullable|numeric|between:0,10',
            'maxima' => 'nullable|numeric|between:0,10',
        ]);

        if (isset($filtros['minima'], $filtros['maxima']) && $filtros['minima'] > $filtros['maxima']) {
            throw ValidationException::withMessages(['maxima' => 'La calificación máxima debe ser mayor o igual a la mínima.']);
        }
        $query = Calificacion::query()
            ->join('inscripciones as i', 'i.id', '=', 'calificaciones.inscripcion_id')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('grupo_materias as gm', 'gm.id', '=', 'calificaciones.grupo_materia_id')
            ->join('materias as m', 'm.id', '=', 'gm.materia_id')
            ->leftJoin('docentes as d', 'd.id', '=', 'gm.docente_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->whereColumn('gm.grupo_id', 'i.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->select(
                'calificaciones.*',
                'a.matricula',
                'a.nombres',
                'a.apellido_paterno',
                'a.apellido_materno',
                'm.nombre as materia',
                'd.nombres as docente_nombres',
                'd.apellidos as docente_apellidos',
                'g.grado',
                'g.nombre_grupo',
                'c.nombre as ciclo'
            );

        if (!empty($filtros['buscar'])) {
            $buscar = $filtros['buscar'];

            $query->where(function ($q) use ($buscar) {
                $q->where('a.matricula', 'like', "%{$buscar}%")
                  ->orWhere('a.nombres', 'like', "%{$buscar}%")
                  ->orWhere('a.apellido_paterno', 'like', "%{$buscar}%")
                  ->orWhere('a.apellido_materno', 'like', "%{$buscar}%")
                  ->orWhere('m.nombre', 'like', "%{$buscar}%");
            });
        }

        if (!empty($filtros['periodo'])) {
            $query->where(
                'calificaciones.periodo',
                $filtros['periodo']
            );
        }

        foreach (['grupo_id' => 'g.id','ciclo_id' => 'c.id','materia_id' => 'm.id','docente_id' => 'gm.docente_id'] as $campo => $columna) {
            if (isset($filtros[$campo])) {
                $query->where($columna, $filtros[$campo]);
            }
        }
        if (isset($filtros['minima'])) {
            $query->where('calificaciones.calificacion', '>=', $filtros['minima']);
        }
        if (isset($filtros['maxima'])) {
            $query->where('calificaciones.calificacion', '<=', $filtros['maxima']);
        }
        $opciones = [
            'grupo_id' => DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->select('g.id', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo')->orderByDesc('c.fecha_inicio')->orderBy('g.grado')->orderBy('g.nombre_grupo')->get()->mapWithKeys(fn ($g) => [$g->id => "$g->grado$g->nombre_grupo - $g->ciclo"]),
            'ciclo_id' => DB::table('ciclos_escolares')->orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
            'materia_id' => DB::table('materias')->orderBy('nombre')->pluck('nombre', 'id'),
            'docente_id' => DB::table('docentes')->orderBy('nombres')->get()->mapWithKeys(fn ($d) => [$d->id => "$d->nombres $d->apellidos"]),
        ];
        $calificaciones = $query
            ->orderByDesc('calificaciones.id')
            ->paginate(10)
            ->withQueryString();

        $inscripciones = DB::table('inscripciones as i')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->select(
                'i.id',
                'i.grupo_id',
                'a.matricula',
                'a.nombres',
                'a.apellido_paterno',
                'a.apellido_materno',
                'g.grado',
                'g.nombre_grupo',
                'c.nombre as ciclo'
            )
            ->where('i.estatus', 'Activa')->where('a.estatus', 'Activo')->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('c.fecha_inicio', '<=', ReglasEscolares::hoy())
            ->orderBy('a.matricula')
            ->get();

        $materias = DB::table('grupo_materias as gm')
            ->join('materias as m', 'm.id', '=', 'gm.materia_id')
            ->join('grupos as g', 'g.id', '=', 'gm.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->select(
                'gm.id',
                'gm.grupo_id',
                'm.nombre',
                'g.grado',
                'g.nombre_grupo',
                'c.nombre as ciclo'
            )
            ->where('m.activa', true)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('c.fecha_inicio', '<=', ReglasEscolares::hoy())
            ->orderBy('m.nombre')
            ->get();

        $periodos = Calificacion::query()
            ->select('periodo')
            ->distinct()
            ->orderBy('periodo')
            ->pluck('periodo');

        return view('calificaciones', compact(
            'calificaciones',
            'inscripciones',
            'materias',
            'periodos',
            'opciones'
        ));
    }

    public function store(Request $request)
    {
        $minima = config('calificaciones.minima');
        $maxima = config('calificaciones.maxima');

        $datos = $request->validate([
            'inscripcion_id' => 'required|integer|exists:inscripciones,id',
            'grupo_materia_id' => 'required|integer|exists:grupo_materias,id',
            'periodo' => ['required',\Illuminate\Validation\Rule::in(config('calificaciones.periodos'))],
            'calificacion' => [
                'required',
                'numeric',
                'decimal:0,2',
                "between:{$minima},{$maxima}"
            ],
            'observaciones' => 'nullable|string|max:500',
        ]);

        $inscripcion = Inscripcion::findOrFail(
            $datos['inscripcion_id']
        );

        $materia = GrupoMateria::findOrFail(
            $datos['grupo_materia_id']
        );

        if ((int) $inscripcion->grupo_id !== (int) $materia->grupo_id) {
            throw ValidationException::withMessages([
                'grupo_materia_id' =>
                    'La materia no pertenece al grupo del alumno.'
            ]);
        }

        $existe = Calificacion::where(
            'inscripcion_id',
            $datos['inscripcion_id']
        )->where(
            'grupo_materia_id',
            $datos['grupo_materia_id']
        )->where(
            'periodo',
            $datos['periodo']
        )->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'periodo' =>
                    'Ya existe una calificacion para esta materia y periodo.'
            ]);
        }

        try {
            DB::transaction(function () use ($datos) {
                $i = DB::table('inscripciones')->where('id', $datos['inscripcion_id'])->lockForUpdate()->first();
                $gm = DB::table('grupo_materias')->where('id', $datos['grupo_materia_id'])->lockForUpdate()->first();
                if (!$i || !$gm || $i->estatus !== 'Activa' || (int)$i->grupo_id !== (int)$gm->grupo_id || !DB::table('alumnos')->where('id', $i->alumno_id)->where('estatus', 'Activo')->exists() || !DB::table('materias')->where('id', $gm->materia_id)->where('activa', true)->exists() || !DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('g.id', $i->grupo_id)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('c.fecha_inicio', '<=', ReglasEscolares::hoy())->exists()) {
                    throw ValidationException::withMessages(['inscripcion_id' => 'La inscripción, alumno, materia y ciclo deben estar activos y pertenecer al mismo grupo.']);
                }
                $nota = Calificacion::create($datos);
                \App\Services\Bitacora::registrar('calificacion.registrada', 'calificaciones', $nota->id, ['inscripcion_id' => $nota->inscripcion_id,'grupo_materia_id' => $nota->grupo_materia_id,'periodo' => $nota->periodo,'calificacion' => $nota->calificacion]);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'periodo' => 'La calificacion ya se encuentra registrada.'
            ]);
        }

        return redirect()
            ->route('calificaciones')
            ->with('exito', 'Calificacion registrada correctamente.');
    }
    private function contextoCorreccion(int $id)
    {
        return DB::table('calificaciones as n')
            ->join('inscripciones as i', 'i.id', '=', 'n.inscripcion_id')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('grupo_materias as gm', 'gm.id', '=', 'n.grupo_materia_id')
            ->join('materias as m', 'm.id', '=', 'gm.materia_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->whereColumn('gm.grupo_id', 'i.grupo_id')->where('n.id', $id)
            ->select('n.*', 'a.matricula', 'a.nombres', 'a.apellido_paterno', 'a.apellido_materno', 'm.nombre as materia', 'g.grado', 'g.nombre_grupo', 'c.nombre as ciclo', 'c.activo as ciclo_activo', 'c.fecha_inicio as ciclo_inicio', 'c.fecha_fin as ciclo_fin', 'i.estatus as inscripcion_estado', 'a.estatus as alumno_estado', 'm.activa as materia_activa')->first();
    }

    public function edit(int $id)
    {
        $nota = $this->contextoCorreccion($id);
        abort_unless($nota, 404);
        $editable = $nota->ciclo_activo && $nota->ciclo_inicio <= ReglasEscolares::hoy() && $nota->ciclo_fin >= ReglasEscolares::hoy() && $nota->materia_activa && $nota->inscripcion_estado === 'Activa' && $nota->alumno_estado === 'Activo';
        return response()->view('calificaciones-editar', compact('nota', 'editable'))->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $id)
    {
        $min = config('calificaciones.minima');
        $max = config('calificaciones.maxima');
        $d = $request->validate([
            'calificacion' => ['required','numeric','decimal:0,2',"between:{$min},{$max}"],
            'observaciones' => 'nullable|string|max:500',
            'motivo' => 'required|string|min:5|max:250',
            'inscripcion_id' => 'prohibited','grupo_materia_id' => 'prohibited','periodo' => 'prohibited',
        ]);
        DB::transaction(function () use ($id, $d) {
            // Igual orden de bloqueos que el registro de notas: inscripción, materia y nota.
            $original = DB::table('calificaciones')->where('id', $id)->first();
            abort_unless($original, 404);
            $i = DB::table('inscripciones')->where('id', $original->inscripcion_id)->lockForUpdate()->first();
            $gm = DB::table('grupo_materias')->where('id', $original->grupo_materia_id)->lockForUpdate()->first();
            $nota = Calificacion::query()->lockForUpdate()->findOrFail($id);
            if (!$i || !$gm || (int)$i->grupo_id !== (int)$gm->grupo_id || $i->estatus !== 'Activa'
                || !DB::table('alumnos')->where('id', $i->alumno_id)->where('estatus', 'Activo')->exists()
                || !DB::table('materias')->where('id', $gm->materia_id)->where('activa', true)->exists()
                || !DB::table('grupos as g')->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')->where('g.id', $i->grupo_id)->where('c.activo', true)->where('c.fecha_fin', '>=', ReglasEscolares::hoy())->whereColumn('c.fecha_fin', '>', 'c.fecha_inicio')->where('c.fecha_inicio', '<=', ReglasEscolares::hoy())->exists()) {
                throw ValidationException::withMessages(['calificacion' => 'Solo se corrigen notas de inscripciones, alumnos, materias y ciclos activos.']);
            }
            $anterior = $nota->calificacion;
            $nota->fill(['calificacion' => $d['calificacion']]);
            if (array_key_exists('observaciones', $d)) {
                $nota->observaciones = $d['observaciones'];
            }
            $cambios = array_keys($nota->getDirty());
            if ($cambios) {
                $nota->save();
                \App\Services\Bitacora::registrar('calificacion.corregida','calificaciones',$id,['anterior' => $anterior,'nueva' => $nota->calificacion,'motivo' => $d['motivo'],'campos' => $cambios]);
            }
        }, 3);
        return redirect()->route('calificaciones')->with('exito','Calificación revisada correctamente.');
    }
}
