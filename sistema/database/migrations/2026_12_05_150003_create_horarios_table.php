<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_materia_id')->constrained('grupo_materias');
            $table->unsignedTinyInteger('dia');
            $table->time('inicio');
            $table->time('fin');
            $table->string('aula',50)->nullable();
            $table->timestamps();
            $table->unique(['grupo_materia_id','dia','inicio'],'horario_materia_dia_inicio_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('horarios'); }
};
