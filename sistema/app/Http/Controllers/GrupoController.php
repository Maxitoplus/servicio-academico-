<?php

namespace App\Http\Controllers;

use App\Models\{Grupo, Docente, Materia, Horario};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrupoController extends Controller
{
    public function index()
    {
        $grupos = Grupo::with('ciclo')->withCount('inscripciones')
            ->orderByDesc('ciclo_escolar_id')->orderBy('grado')->orderBy('nombre_grupo')->get();

        return view('grupos', compact('grupos'));
    }

    public function show(Grupo $grupo)
    {
        $grupo->load(['ciclo', 'docentes', 'grupoMaterias.materia', 'grupoMaterias.docente']);

        $horarios = Horario::with('grupoMateria.materia', 'grupoMateria.docente')
            ->whereHas('grupoMateria', fn ($q) => $q->where('grupo_id', $grupo->id))
            ->orderBy('dia_semana')->orderBy('hora_inicio')->get();

        return view('grupos.show', [
            'grupo' => $grupo,
            'horarios' => $horarios,
            'docentes' => Docente::where('estatus', 'Activo')->orderBy('apellidos')->get(),
            'materias' => Materia::where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function asignarDocente(Request $request, Grupo $grupo)
    {
        $data = $request->validate([
            'docente_id' => ['required', 'exists:docentes,id',
                Rule::unique('grupo_docente', 'docente_id')->where('grupo_id', $grupo->id)],
            'tipo_asignacion' => ['required', 'in:Titular,Tutor,Auxiliar'],
        ], ['docente_id.unique' => 'Ese docente ya está asignado a este grupo.']);

        // Solo un Titular y un Tutor por grupo
        if (in_array($data['tipo_asignacion'], ['Titular', 'Tutor'])
            && $grupo->docentes()->wherePivot('tipo_asignacion', $data['tipo_asignacion'])->exists()) {
            throw ValidationException::withMessages([
                'tipo_asignacion' => "El grupo ya tiene un {$data['tipo_asignacion']}.",
            ]);
        }

        $grupo->docentes()->attach($data['docente_id'], ['tipo_asignacion' => $data['tipo_asignacion']]);

        return back()->with('exito', 'Docente asignado al grupo.');
    }

    public function quitarDocente(Grupo $grupo, Docente $docente)
    {
        $grupo->docentes()->detach($docente->id);

        return back()->with('exito', 'Docente retirado del grupo.');
    }

    public function asignarMateria(Request $request, Grupo $grupo)
    {
        $data = $request->validate([
            'materia_id' => ['required', 'exists:materias,id',
                Rule::unique('grupo_materias', 'materia_id')->where('grupo_id', $grupo->id)],
            'docente_id' => ['nullable', 'exists:docentes,id'],
        ], ['materia_id.unique' => 'Esa materia ya está asignada a este grupo.']);

        $grupo->grupoMaterias()->create($data);

        return back()->with('exito', 'Materia asignada.');
    }
}