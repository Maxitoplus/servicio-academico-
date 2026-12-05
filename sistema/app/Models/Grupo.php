<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grupo extends Model
{
    protected $table = 'grupos';
    protected $guarded = [];

    public function ciclo() { return $this->belongsTo(CicloEscolar::class, 'ciclo_escolar_id'); }
    public function inscripciones() { return $this->hasMany(Inscripcion::class, 'grupo_id'); }
    public function grupoMaterias() { return $this->hasMany(GrupoMateria::class, 'grupo_id'); }

    public function docentes()
    {
        return $this->belongsToMany(Docente::class, 'grupo_docente', 'grupo_id', 'docente_id')
                    ->withPivot('tipo_asignacion')->withTimestamps();
    }

    public function getEtiquetaAttribute(): string
    {
        return "{$this->grado}° {$this->nombre_grupo}";
    }
}