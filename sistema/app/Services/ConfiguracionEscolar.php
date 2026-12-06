<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ConfiguracionEscolar
{
    private ?object $datos = null;
    public function datos(): object
    {
        return $this->datos ??= DB::table('configuracion_escolar')->where('id', 1)->first() ?? (object)['nombre' => 'Servicio Académico','telefono' => null,'correo' => null];
    }
}
