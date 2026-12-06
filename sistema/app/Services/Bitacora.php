<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Bitacora
{
    // Solo se pasan campos expresamente seleccionados; nunca contraseñas, archivos, tokens ni solicitudes completas.
    public static function registrar(string $accion, string $entidad, ?int $id, array $detalle = []): void
    {
        $u = auth()->user();
        DB::table('bitacora_operaciones')->insert(['usuario_id' => $u?->id,'rol' => $u?->rol ?? 'sistema','accion' => $accion,'entidad' => $entidad,'registro_id' => $id,'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),'created_at' => now()]);
    }
}
