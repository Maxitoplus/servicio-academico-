<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrupoMateria extends Model
{
    protected $table = 'grupo_materias';
    protected $guarded = [];

    public function grupo() { return $this->belongsTo(Grupo::class); }
    public function materia() { return $this->belongsTo(Materia::class); }
    public function docente() { return $this->belongsTo(Docente::class); }
    public function horarios() { return $this->hasMany(Horario::class); }
}
