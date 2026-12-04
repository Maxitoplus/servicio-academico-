<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('horarios', function (Blueprint $t) {
        $t->id();
        $t->foreignId('grupo_materia_id')->constrained('grupo_materias')->cascadeOnDelete();
        $t->unsignedTinyInteger('dia_semana'); // 1=Lunes ... 6=Sábado
        $t->time('hora_inicio');
        $t->time('hora_fin');
        $t->string('aula', 30)->nullable();
        $t->unique(['grupo_materia_id', 'dia_semana', 'hora_inicio']);
        $t->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
 public function down(): void { Schema::dropIfExists('horarios'); }
};
