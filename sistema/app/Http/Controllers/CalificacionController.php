<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\Inscripcion;
use App\Models\GrupoMateria;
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
        ]);

        $query = Calificacion::query()
            ->join('inscripciones as i', 'i.id', '=', 'calificaciones.inscripcion_id')
            ->join('alumnos as a', 'a.id', '=', 'i.alumno_id')
            ->join('grupo_materias as gm', 'gm.id', '=', 'calificaciones.grupo_materia_id')
            ->join('materias as m', 'm.id', '=', 'gm.materia_id')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')
            ->join('ciclos_escolares as c', 'c.id', '=', 'g.ciclo_escolar_id')
            ->select(
                'calificaciones.*',
                'a.matricula',
                'a.nombres',
                'a.apellido_paterno',
                'a.apellido_materno',
                'm.nombre as materia',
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
                'g.grado',
                'g.nombre_grupo',
                'c.nombre as ciclo'
            )
            ->where('i.estatus','Activa')->where('a.estatus','Activo')->where('c.activo',true)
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
            ->where('m.activa',true)->where('c.activo',true)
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
            'periodos'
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
            DB::transaction(function() use($datos) {
                $i=DB::table('inscripciones')->where('id',$datos['inscripcion_id'])->lockForUpdate()->first();
                $gm=DB::table('grupo_materias')->where('id',$datos['grupo_materia_id'])->lockForUpdate()->first();
                if (!$i || !$gm || $i->estatus!=='Activa' || (int)$i->grupo_id!==(int)$gm->grupo_id || !DB::table('alumnos')->where('id',$i->alumno_id)->where('estatus','Activo')->exists() || !DB::table('materias')->where('id',$gm->materia_id)->where('activa',true)->exists() || !DB::table('grupos as g')->join('ciclos_escolares as c','c.id','=','g.ciclo_escolar_id')->where('g.id',$i->grupo_id)->where('c.activo',true)->exists()) {
                    throw ValidationException::withMessages(['inscripcion_id'=>'La inscripción, alumno, materia y ciclo deben estar activos y pertenecer al mismo grupo.']);
                }
                $nota=Calificacion::create($datos);
                \App\Services\Bitacora::registrar('calificacion.registrada','calificaciones',$nota->id,['inscripcion_id'=>$nota->inscripcion_id,'grupo_materia_id'=>$nota->grupo_materia_id,'periodo'=>$nota->periodo,'calificacion'=>$nota->calificacion]);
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
}
