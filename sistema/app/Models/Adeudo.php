<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adeudo extends Model
{
    protected $table = 'adeudos';
    protected $guarded = [];
    protected $casts = ['importe' => 'decimal:2', 'fecha_vencimiento' => 'date'];

    public function inscripcion() { return $this->belongsTo(Inscripcion::class); }
    public function pagos() { return $this->hasMany(Pago::class); }
}