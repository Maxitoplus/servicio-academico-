<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Calificacion extends Model
{
    protected $table = 'calificaciones';

    protected $fillable = [
        'inscripcion_id',
        'grupo_materia_id',
        'periodo',
        'calificacion',
        'observaciones'
    ];

    protected $casts = [
        'calificacion' => 'decimal:2'
    ];

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function grupoMateria()
    {
        return $this->belongsTo(
            GrupoMateria::class,
            'grupo_materia_id'
        );
    }
}
