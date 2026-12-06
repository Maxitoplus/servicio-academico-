<?php

namespace App\Services;

use Illuminate\Support\Collection;

final class HorarioSemanal
{
    public static function construir(Collection $horarios, array $dias): array
    {
        $horarios = $horarios->sortBy([
            ['dia', 'asc'],
            ['inicio', 'asc'],
            ['fin', 'asc'],
        ])->values();

        $conflictos = self::tieneCruces($horarios);
        $filas = $conflictos
            ? self::filasConCruces($horarios, $dias)
            : self::filasPorIntervalo($horarios, $dias);

        return compact('filas', 'conflictos');
    }

    private static function tieneCruces(Collection $horarios): bool
    {
        foreach ($horarios->groupBy('dia') as $clases) {
            $finAnterior = '';
            foreach ($clases as $clase) {
                if (substr($clase->inicio, 0, 5) < $finAnterior) {
                    return true;
                }
                $finAnterior = max($finAnterior, substr($clase->fin, 0, 5));
            }
        }

        return false;
    }

    private static function filasConCruces(Collection $horarios, array $dias): array
    {
        // Mostrar todos los intervalos históricos, incluso si se superponen.
        $pares = $horarios->groupBy(
            fn ($clase) =>
            substr($clase->inicio, 0, 5).'|'.substr($clase->fin, 0, 5)
        )->sortKeys();
        $filas = [];

        foreach ($pares as $par => $clases) {
            [$inicio, $fin] = explode('|', $par);
            $celdas = [];

            foreach ($dias as $id => $dia) {
                $celdas[$id] = [
                    'span' => 1,
                    'clases' => $clases->where('dia', $id)->values(),
                ];
            }

            $filas[] = ['inicio' => $inicio, 'fin' => $fin, 'celdas' => $celdas];
        }

        return $filas;
    }

    private static function filasPorIntervalo(Collection $horarios, array $dias): array
    {
        // Los límites de todas las clases permiten representar duraciones distintas.
        $limites = $horarios->flatMap(fn ($clase) => [
            substr($clase->inicio, 0, 5),
            substr($clase->fin, 0, 5),
        ])->unique()->sort()->values()->all();
        $filas = [];

        for ($i = 0; $i < count($limites) - 1; $i++) {
            $celdas = [];
            foreach ($dias as $id => $dia) {
                $clase = $horarios->first(
                    fn ($clase) =>
                    (int) $clase->dia === $id
                    && substr($clase->inicio, 0, 5) <= $limites[$i]
                    && substr($clase->fin, 0, 5) > $limites[$i]
                );

                if ($clase && substr($clase->inicio, 0, 5) !== $limites[$i]) {
                    continue;
                }

                $span = $clase
                    ? array_search(substr($clase->fin, 0, 5), $limites, true) - $i
                    : 1;
                $celdas[$id] = [
                    'span' => $span,
                    'clases' => $clase ? collect([$clase]) : collect(),
                ];
            }

            $filas[] = ['inicio' => $limites[$i], 'fin' => $limites[$i + 1], 'celdas' => $celdas];
        }

        return $filas;
    }
}
