<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FolioPago
{
    /** Llamar SIEMPRE dentro de DB::transaction. */
    public static function siguiente(): string
    {
        $anio = (int) now()->year;
        $fila = DB::table('folio_secuencias')->where('anio', $anio)->lockForUpdate()->first();

        if (!$fila) {
            DB::table('folio_secuencias')->insert(['anio' => $anio, 'ultimo' => 1]);
            $n = 1;
        } else {
            $n = $fila->ultimo + 1;
            DB::table('folio_secuencias')->where('anio', $anio)->update(['ultimo' => $n]);
        }

        return sprintf('FP-%d-%06d', $anio, $n); // FP-2026-000001
    }
}