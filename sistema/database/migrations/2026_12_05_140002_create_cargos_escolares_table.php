<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('cargos_escolares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones');
            $table->foreignId('concepto_pago_id')->constrained('conceptos_pago');
            $table->string('concepto', 50);
            $table->string('periodo', 20);
            $table->string('referencia', 30)->unique();
            $table->decimal('importe', 10, 2);
            $table->date('vence');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();
            $table->unique(['inscripcion_id','concepto_pago_id','periodo'], 'cargo_inscripcion_concepto_periodo_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('cargos_escolares'); }
};
