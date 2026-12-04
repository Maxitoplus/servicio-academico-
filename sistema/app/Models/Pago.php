<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pago extends Model
{
    public const PAGADO = 'Pagado';
    public const CANCELADO = 'Cancelado';

    protected $table = 'pagos';
    protected $fillable = [
        'inscripcion_id', 'adeudo_id', 'folio', 'concepto', 'periodo',
        'importe', 'fecha_pago', 'metodo_pago', 'estatus', 'registrado_por',
        'motivo_cancelacion', 'cancelado_por', 'cancelado_at',
    ];
    protected $casts = ['importe' => 'decimal:2', 'fecha_pago' => 'datetime', 'cancelado_at' => 'datetime'];

    public function inscripcion() { return $this->belongsTo(Inscripcion::class, 'inscripcion_id'); }
    public function adeudo() { return $this->belongsTo(Adeudo::class); }
    public function cajero() { return $this->belongsTo(User::class, 'registrado_por'); }
    public function canceladoPor() { return $this->belongsTo(User::class, 'cancelado_por'); }

    public function cancelar(string $motivo, User $usuario): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') throw new \InvalidArgumentException('El motivo de cancelación es obligatorio.');
        if ($this->estatus === self::CANCELADO) throw new \DomainException('El pago ya está cancelado.');

        DB::transaction(function () use ($motivo, $usuario) {
            $this->update([
                'estatus' => self::CANCELADO,
                'motivo_cancelacion' => $motivo,
                'cancelado_por' => $usuario->id,
                'cancelado_at' => now(),
            ]);
            $this->adeudo?->update(['estatus' => 'Pendiente']); // el adeudo vuelve a cobrarse
        });
    }
}