<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $table = 'horarios';
    protected $guarded = [];

    public function grupoMateria() { return $this->belongsTo(GrupoMateria::class); }

    // Traslape: inicio < fin_existente AND fin > inicio_existente (formato H:i:s)
    public function scopeTraslapa($q, int $dia, string $ini, string $fin)
    {
        return $q->where('dia_semana', $dia)
                 ->where('hora_inicio', '<', $fin)
                 ->where('hora_fin', '>', $ini);
    }
}