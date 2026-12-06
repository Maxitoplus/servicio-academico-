<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tutor extends Model
{
    protected $table = 'tutores';

    protected $fillable = [
        'user_id',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'telefono',
        'email'
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function alumnos()
    {
        return $this->belongsToMany(
            Alumno::class,
            'alumno_tutor',
            'tutor_id',
            'alumno_id'
        )->withPivot('parentesco', 'es_principal')
         ->withTimestamps();
    }
}
