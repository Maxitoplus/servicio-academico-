<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  public function up(): void
{
    Schema::table('inscripciones', function (Blueprint $t) {
        $t->unsignedBigInteger('ciclo_escolar_id')->nullable()->after('grupo_id');
    });

    // Rellena con el ciclo del grupo de cada inscripción existente
    DB::statement('UPDATE inscripciones SET ciclo_escolar_id =
        (SELECT ciclo_escolar_id FROM grupos WHERE grupos.id = inscripciones.grupo_id)');

    Schema::table('inscripciones', function (Blueprint $t) {
        $t->unique(['alumno_id', 'ciclo_escolar_id'], 'inscripciones_alumno_ciclo_unique');
    });
}
    /**
     * Reverse the migrations.
     */
public function down(): void
{
    Schema::table('inscripciones', function (Blueprint $t) {
        $t->dropUnique('inscripciones_alumno_ciclo_unique');
        $t->dropColumn('ciclo_escolar_id');
    });
}
};
