<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('configuracion_escolar', function (Blueprint $t) {
            $t->id(); $t->string('nombre',120); $t->string('telefono',10)->nullable(); $t->string('correo',150)->nullable(); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('configuracion_escolar'); }
};
