<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('cargo_id')->nullable()->constrained('cargos_escolares');
            $table->foreignId('cancelado_por')->nullable()->constrained('users');
            $table->dateTime('cancelado_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['cargo_id']);
            $table->dropForeign(['cancelado_por']);
            $table->dropColumn(['cargo_id','cancelado_por','cancelado_at']);
        });
    }
};
