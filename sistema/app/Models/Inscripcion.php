<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = [
        'alumno_id',
        'grupo_id',
        'ciclo_escolar_id',
        'fecha_inscripcion',
        'estatus',
    ];

    protected static function booted(): void
    {
        static::creating(function (Inscripcion $inscripcion) {
            $inscripcion->ciclo_escolar_id ??= Grupo::find($inscripcion->grupo_id)?->ciclo_escolar_id;
        });
    }

    public function alumno() { return $this->belongsTo(Alumno::class, 'alumno_id'); }
    public function grupo() { return $this->belongsTo(Grupo::class, 'grupo_id'); }
    public function ciclo() { return $this->belongsTo(CicloEscolar::class, 'ciclo_escolar_id'); }
    public function pagos() { return $this->hasMany(Pago::class, 'inscripcion_id'); }
    public function adeudos() { return $this->hasMany(Adeudo::class, 'inscripcion_id'); }
}