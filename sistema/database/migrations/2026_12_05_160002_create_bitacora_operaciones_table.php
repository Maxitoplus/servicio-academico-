<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('bitacora_operaciones', function (Blueprint $t) {
            $t->id(); $t->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('rol',30); $t->string('accion',80); $t->string('entidad',50); $t->unsignedBigInteger('registro_id')->nullable();
            $t->json('detalle')->nullable(); $t->timestamp('created_at')->index(); $t->index(['entidad','registro_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('bitacora_operaciones'); }
};
