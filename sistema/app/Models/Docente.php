<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Docente extends Model
{
    protected $table = 'docentes';
    protected $guarded = [];

    public function grupoMaterias() { return $this->hasMany(GrupoMateria::class, 'docente_id'); }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->nombres} {$this->apellidos}";
    }
    public function grupos()
{
    return $this->belongsToMany(Grupo::class, 'grupo_docente', 'docente_id', 'grupo_id')
                ->withPivot('tipo_asignacion');
}
}