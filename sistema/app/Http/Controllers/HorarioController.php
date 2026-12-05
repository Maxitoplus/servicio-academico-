<?php

namespace App\Http\Controllers;

use App\Models\{Grupo, Docente, GrupoMateria, Horario};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HorarioController extends Controller
{
    public function store(Request $request, Grupo $grupo)
    {
        $data = $request->validate([
            'grupo_materia_id' => ['required', Rule::exists('grupo_materias', 'id')->where('grupo_id', $grupo->id)],
            'dia_semana' => ['required', 'integer', 'between:1,6'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'aula' => ['nullable', 'string', 'max:30'],
        ]);

        // Normaliza a H:i:s para comparar texto correctamente
        $ini = $data['hora_inicio'] . ':00';
        $fin = $data['hora_fin'] . ':00';
        $gm = GrupoMateria::findOrFail($data['grupo_materia_id']);

        $grupoOcupado = Horario::traslapa($data['dia_semana'], $ini, $fin)
            ->whereHas('grupoMateria', fn ($q) => $q->where('grupo_id', $grupo->id))->exists();
        if ($grupoOcupado) {
            throw ValidationException::withMessages(['hora_inicio' => 'El grupo ya tiene clase en ese horario.']);
        }

        if ($gm->docente_id) {
            $docenteOcupado = Horario::traslapa($data['dia_semana'], $ini, $fin)
                ->whereHas('grupoMateria', fn ($q) => $q->where('docente_id', $gm->docente_id))->exists();
            if ($docenteOcupado) {
                throw ValidationException::withMessages(['hora_inicio' => 'El docente ya tiene clase en ese horario.']);
            }
        }

        Horario::create([...$data, 'hora_inicio' => $ini, 'hora_fin' => $fin]);

        return back()->with('exito', 'Horario registrado.');
    }

    public function destroy(Horario $horario)
    {
        $horario->delete();

        return back()->with('exito', 'Horario eliminado.');
    }

    public function docente(Docente $docente)
    {
        $horarios = Horario::with('grupoMateria.materia', 'grupoMateria.grupo')
            ->whereHas('grupoMateria', fn ($q) => $q->where('docente_id', $docente->id))
            ->orderBy('dia_semana')->orderBy('hora_inicio')->get();

        return view('docentes.horario', compact('docente', 'horarios'));
    }
}