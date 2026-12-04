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
    Schema::create('adeudos', function (Blueprint $t) {
        $t->id();
        $t->foreignId('inscripcion_id')->constrained('inscripciones');
        $t->string('concepto', 50);
        $t->string('periodo', 20)->nullable();
        $t->decimal('importe', 10, 2);
        $t->date('fecha_vencimiento')->nullable();
        $t->string('estatus', 20)->default('Pendiente'); // Pendiente/Pagado/Cancelado
        $t->unique(['inscripcion_id', 'concepto', 'periodo']);
        $t->timestamps();
    });

    Schema::create('folio_secuencias', function (Blueprint $t) {
        $t->unsignedSmallInteger('anio')->primary();
        $t->unsignedInteger('ultimo')->default(0);
    });

    Schema::table('pagos', function (Blueprint $t) {
        $t->foreignId('adeudo_id')->nullable()->after('inscripcion_id')->constrained('adeudos');
        $t->foreignId('cancelado_por')->nullable()->constrained('users');
        $t->timestamp('cancelado_at')->nullable();
    });

    // importe > 0 a nivel base de datos
    $driver = DB::getDriverName();
    if (in_array($driver, ['mysql', 'mariadb', 'pgsql'])) {
        DB::statement('ALTER TABLE pagos ADD CONSTRAINT chk_pagos_importe_positivo CHECK (importe > 0)');
    } elseif ($driver === 'sqlite') { // SQLite no permite ADD CONSTRAINT: se usan triggers
        DB::unprepared("CREATE TRIGGER pagos_importe_ins BEFORE INSERT ON pagos
            WHEN NEW.importe <= 0 BEGIN SELECT RAISE(ABORT, 'importe debe ser mayor a cero'); END;");
        DB::unprepared("CREATE TRIGGER pagos_importe_upd BEFORE UPDATE OF importe ON pagos
            WHEN NEW.importe <= 0 BEGIN SELECT RAISE(ABORT, 'importe debe ser mayor a cero'); END;");
    }
}

    /**
     * Reverse the migrations.
     */
public function down(): void
{
    $driver = DB::getDriverName();
    if (in_array($driver, ['mysql', 'mariadb'])) {
        DB::statement('ALTER TABLE pagos DROP CHECK chk_pagos_importe_positivo');
    } elseif ($driver === 'pgsql') {
        DB::statement('ALTER TABLE pagos DROP CONSTRAINT chk_pagos_importe_positivo');
    } else {
        DB::unprepared('DROP TRIGGER IF EXISTS pagos_importe_ins');
        DB::unprepared('DROP TRIGGER IF EXISTS pagos_importe_upd');
    }
    Schema::table('pagos', function (Blueprint $t) {
        $t->dropConstrainedForeignId('cancelado_por');
        $t->dropColumn('cancelado_at');
        $t->dropConstrainedForeignId('adeudo_id');
    });
    Schema::dropIfExists('folio_secuencias');
    Schema::dropIfExists('adeudos');
}
};
