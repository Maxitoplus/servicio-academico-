<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReglasEscolares
{
    public const CAPACIDAD_MAXIMA = 45;

    public static function hoy(): string
    {
        return now('America/Monterrey')->toDateString();
    }

    public static function capacidad(?int $capacidad): int
    {
        return min(self::CAPACIDAD_MAXIMA, $capacidad ?? self::CAPACIDAD_MAXIMA);
    }

    public static function cicloDisponible(?object $ciclo): bool
    {
        return $ciclo && $ciclo->activo && $ciclo->fecha_fin > $ciclo->fecha_inicio && $ciclo->fecha_fin >= self::hoy();
    }

    public static function validarCiclo(array $datos, ?object $anterior = null): void
    {
        $hoy = self::hoy();
        foreach (['fecha_inicio', 'fecha_fin'] as $campo) {
            if ($datos[$campo] < $hoy && (!$anterior || $datos[$campo] !== $anterior->{$campo})) {
                throw ValidationException::withMessages([$campo => 'La fecha nueva no puede ser anterior a hoy.']);
            }
        }
        if ($datos['activo'] && $datos['fecha_fin'] < $hoy) {
            throw ValidationException::withMessages(['activo' => 'Un ciclo vencido no puede quedar activo. Desactívalo o corrige la fecha de fin.']);
        }
        // Al reactivar o cambiar fechas, evitar que horarios de ciclos antes separados entren en conflicto.
        if ($anterior && $datos['activo'] && (!$anterior->activo || $datos['fecha_inicio'] !== $anterior->fecha_inicio || $datos['fecha_fin'] !== $anterior->fecha_fin)) {
            $cruce = DB::table('horarios as h1')->join('grupo_materias as m1', 'm1.id', '=', 'h1.grupo_materia_id')
                ->join('grupos as g1', 'g1.id', '=', 'm1.grupo_id')
                ->join('horarios as h2', fn ($j) => $j->on('h1.dia', '=', 'h2.dia')->on('h1.inicio', '<', 'h2.fin')->on('h1.fin', '>', 'h2.inicio'))
                ->join('grupo_materias as m2', 'm2.id', '=', 'h2.grupo_materia_id')->join('grupos as g2', 'g2.id', '=', 'm2.grupo_id')
                ->join('ciclos_escolares as c2', 'c2.id', '=', 'g2.ciclo_escolar_id')
                ->where('g1.ciclo_escolar_id', $anterior->id)->where('g2.ciclo_escolar_id', '<>', $anterior->id)
                ->where('c2.activo', true)->where('c2.fecha_fin', '>=', $hoy)->where('c2.fecha_inicio', '<=', $datos['fecha_fin'])->where('c2.fecha_fin', '>=', $datos['fecha_inicio'])
                ->where(function ($q) {
                    $q->whereColumn('m1.docente_id', 'm2.docente_id')->orWhere(function ($r) {
                        $r->whereRaw("TRIM(COALESCE(h1.aula, '')) <> ''")->whereRaw('LOWER(TRIM(h1.aula)) = LOWER(TRIM(h2.aula))');
                    });
                })->exists();
            if ($cruce) {
                throw ValidationException::withMessages(['fecha_fin' => 'Las fechas o la reactivación generarían cruces de docentes o aulas con otro ciclo.']);
            }
        }
        // El comienzo de un ciclo con inscripciones forma parte del historial.
        if ($anterior && $datos['fecha_inicio'] !== $anterior->fecha_inicio && DB::table('inscripciones as i')
            ->join('grupos as g', 'g.id', '=', 'i.grupo_id')->where('g.ciclo_escolar_id', $anterior->id)->exists()) {
            throw ValidationException::withMessages(['fecha_inicio' => 'No se cambia el inicio de un ciclo que ya tiene inscripciones.']);
        }
        // Si se acorta, no dejar fuera cargos ya emitidos ni inscripciones registradas.
        if ($anterior && $datos['fecha_fin'] < $anterior->fecha_fin) {
            $inscripciones = DB::table('inscripciones as i')->join('grupos as g', 'g.id', '=', 'i.grupo_id')->where('g.ciclo_escolar_id', $anterior->id);
            if ((clone $inscripciones)->where('i.fecha_inscripcion', '>', $datos['fecha_fin'])->exists()
                || (clone $inscripciones)->join('cargos_escolares as c', 'c.inscripcion_id', '=', 'i.id')->where('c.periodo', '>', substr($datos['fecha_fin'], 0, 7))->exists()) {
                throw ValidationException::withMessages(['fecha_fin' => 'La fecha dejaría fuera inscripciones o cargos existentes.']);
            }
        }
    }
}
