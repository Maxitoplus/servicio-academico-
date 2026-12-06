<?php
namespace App\Services;

use Illuminate\Support\Collection;

final class HorarioSemanal
{
    public static function construir(Collection $horarios, array $dias): array
    {
        $horarios = $horarios->sortBy([['dia','asc'],['inicio','asc'],['fin','asc']])->values();
        // Intervalos reales; una clase larga ocupa varias filas si otra jornada divide ese intervalo.
        $limites=$horarios->flatMap(fn($h)=>[substr($h->inicio,0,5),substr($h->fin,0,5)])->unique()->sort()->values()->all();
        $filas=[]; $conflictos=false;
        foreach ($horarios->groupBy('dia') as $clases) {
            $finAnterior='';
            foreach ($clases as $h) {
                if (substr($h->inicio,0,5)<$finAnterior) $conflictos=true;
                $finAnterior=max($finAnterior,substr($h->fin,0,5));
            }
        }
        if ($conflictos) {
            // No ocultar datos antiguos inconsistentes: mostrar cada intervalo exacto y todas sus clases.
            $pares=$horarios->groupBy(fn($h)=>substr($h->inicio,0,5).'|'.substr($h->fin,0,5))->sortKeys();
            foreach ($pares as $par=>$clases) {
                [$inicio,$fin]=explode('|',$par);
                $celdas=[];
                foreach ($dias as $id=>$dia) $celdas[$id]=['span'=>1,'clases'=>$clases->where('dia',$id)->values()];
                $filas[]=['inicio'=>$inicio,'fin'=>$fin,'celdas'=>$celdas];
            }
        } else {
            for ($i=0;$i<count($limites)-1;$i++) {
                $celdas=[];
                foreach ($dias as $id=>$dia) {
                    $h=$horarios->first(fn($h)=>(int)$h->dia===$id && substr($h->inicio,0,5)<=$limites[$i] && substr($h->fin,0,5)>$limites[$i]);
                    if ($h && substr($h->inicio,0,5)!==$limites[$i]) continue;
                    $span=$h ? array_search(substr($h->fin,0,5),$limites,true)-$i : 1;
                    $celdas[$id]=['span'=>$span,'clases'=>$h?collect([$h]):collect()];
                }
                $filas[]=['inicio'=>$limites[$i],'fin'=>$limites[$i+1],'celdas'=>$celdas];
            }
        }
        return compact('filas','conflictos');
    }
}
